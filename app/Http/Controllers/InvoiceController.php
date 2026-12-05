<?php

namespace App\Http\Controllers;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query=Invoice::with(['patient','appointment']);
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number','like',"%{$search}%")
                    ->orwhereHas('patient',fn($pq)=>$pq->where('name','like',"%{$search}%"));
            });
        }
        $invoices=$query->paginate(12)->withQueryString();
        return view('',compact('invoices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $patients=Patient::orderBy('name')->get();
        $appointment=null;
        if($request->filled('appointment_id')){
            $appointment=Appointment::with(['patient','doctor.user'])
            ->findOrFail($request->appointment_id);
               // Redirect if an invoice already exist for this appointment
            if($appointment->invoice){
                return redirect()->route('invoices.show', $appointment->invoice)->with('info', 'An invoices already exists with this appointment');

            }
        }
        return view('invoices.create',compact('patients','appointment'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated=$request->validate([
            'patient_id'=>['required','exists:patients,id'],
            'appointment_id'=>['nullable','exists:appointments,id'],
            'discount'=>['nullable','numeric','min:0'],
            'paid_amount'=>['nullable','numeric','min:0'],
            'payment_method'=>['nullable','in:cash,card,bank_transfer'],
            'notes'=>['nullable','string','max:1000'],
            'items'=>['required','array','min:1'],
            'items.*.description'=>['required','string','max:255'],
            'items.*.quantity'=>['required','integer','min:1'],
            'items.*.unit_price'=>['required','numeric','min:1'],
        ]);
        $invoice=DB::transaction(function() use ($validated){
            $subtotal=0;
            $preparedItems=[];
            foreach($validated['items'] as $item){
                  $lineTotal=round($item['quantity']*$item['unit_price'],2);
                $subtotal+=$lineTotal;
                $preparedItems[]=[
                   'description'=>$item['description'],
                    'quantity'=>$item['quantity'],
                    'unit_price'=>$item['unit_price'],
                    'line_total'=>$lineTotal,
                ];
            }
            $discount=min((float)($validated['discount'])??0,$subtotal);
            $totalAmount=round($subtotal-$discount,2);
            $paidAmount=min((float)($validated['paid_amount'])??0,$totalAmount);
            $status=match(true){
                $paidAmount>=$totalAmount && $totalAmount>0 =>Invoice::STATUS_PAID,
                $paidAmount>0=>Invoice::STATUS_PARTIAL,
                default=>Invoice::STATUS_UNPAID,

            };
            $invoice=Invoice::create([
                    'patient_id'=>$validated['patient_id'],
                   'appointment_id'=>$validated['appointment_id']??null,
                    'subtotal'=>$subtotal,
                    'discount'=>$discount,
                    'total_amount'=>$totalAmount,
                    'paid_amount'=>$paidAmount,
                     'status'=>$status,
                     'payment_method'=>$paidAmount>0?($validated['payment_method']??'cash'):null,
                   'paid_at'=>$status===Invoice::STATUS_PAID?now():null,
                   'notes'=>$validated['notes']??null,
            ]);
            foreach($preparedItems as $preparedItem){
                $invoice->items()->create($preparedItem);
            }
            return $invoice;
        });
        return redirect()->route('invoices.show', $invoice)->with('info', 'invoice generated successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice)
    {
        $invoice->load(['patient','appointment.doctor.user','items','tenant']);
        return view('invoices.show',compact('invoice'));
    }
    public function recordPayment(Request $request,Invoice $invoice){
        $validated=$request->validate([
            'amount'=>['required','numeric','min:0.01','max:'.$invoice->balance_due],
            'payment_method'=>['required','in:cash,card,bank_transfer'],

        ]);
        $newPaid=round((float)$invoice->paid_amount+(float)$validated['amount'],2);
        $isFullyPaid=$newPaid>=(float)$invoice->total_amount;
        $invoice->update([
            'paid_amount'=>$newPaid,
            'status'=>$isFullyPaid?Invoice::STATUS_PAID:Invoice::STATUS_PARTIAL,
            'payment_method'=>$validated['payment_method'],
            'paid_at'=>$isFullyPaid?now():$invoice->paid_at,

        ]);
        return back()->with('success','Payment record successfull');
    }
    public function downloadPdf(Invoice $invoice){
        $invoice->load(['patient','appointment.doctor.user','items','tenant']);
        $pdf=Pdf::loadView('invoices.pdf',compact('invoice'))->setPaper('a4','portrait');
        return $pdf->download($invoice->invoice_number.'.pdf');

    }
}
