<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;


class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth()->user();
        $query = Prescription::with(['patient', 'doctor.user', 'appointment'])->latest();
        //Doctor only see prescriptions they issued
        if ($user->hasRole(User::ROLE_DOCTOR)) {
            $doctorId = $user->doctorProfile?->id ?? 0;
            $query->where('doctor_id', $doctorId);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('prescriptions.prescription_number','like',"%{$search}%")
                ->orwhereHas('patient',fn($pq)=>$pq->where('name','like',"%{$search}%"));
            });
        }
        $prescriptions=$query->paginate(12)->withQueryString();
        return view('prescriptions.create',compact('prescriptions'));
    }
    public function create(Appointment $appointment)
    {
        $this->authorizeAppointmentDoctor($appointment);
        if ($appointment->prescription) {
            return redirect()->route('prescriptions.show', $appointment->prescription)->with('info', 'A prescription has already been issued for this appointment');
        }
        $appointment->load(['patient', 'doctor.user']);
        return view('prescriptions.create',compact('appointment'));
    }
    public function store(Request $request,Appointment $appointment){
        $this->authorizeAppointmentDoctor($appointment);
        if ($appointment->prescription) {
            return redirect()->route('prescriptions.show', $appointment->prescription);
        }
        $validated=$request->validate([
            'diagnosis'=>['required','string','max:2000'],
            'advice'=>['nullable','string','max:2000'],
            'follow_up_date'=>['nullable','date','after:today'],
            'items'=>['required','array','min:1'],
            'items.*.medicine_name'=>['required','string','max:255'],
            'items.*.dosage'=>['required','string','max:100'],
            'items.*.frequency'=>['required','string','max:100'],
            'items.*.duration'=>['required','string','max:100'],
            'items.*.instructions'=>['nullable','string','max:255'],
        ]);
        $prescription=DB::transaction(function() use ($validated,$appointment){
            $prescription=Prescription::create([
                'appointment_id'=>$appointment->id,
                'patient_id'=>$appointment->patient_id,
                'doctor_id'=>$appointment->doctor_id,
                'diagnosis'=>$validated['diagnosis'],
                'advice'=>$validated['advice']??null,
            ]);
            foreach($validated['items'] as $item){
                $prescription->items()->create($item);
            }
            //Automatically marking appointment as completed once prescribe
            $appointment->update([
                'status'=>Appointment::STATUS_COMPLETED,
            ]);
            return $prescription;
            });
        return redirect()->route('prescriptions.show', $prescription)->with('success', 'prescription issued and appointment marked as completed');
    }
    public function show(Prescription $prescription){
        $user = Auth()->user();
        if($user->hasRole(User::ROLE_DOCTOR)&&($user->doctorProfile?->id??0)!=$prescription->doctor_id ){
            abort(403,'unauthorize access to another doctors prescription.');
        }
        $prescription->load(['patient', 'doctor.user','appointment','items']);
        return view('prescriptions.show',compact('prescription'));


    }
    public function downloadPdf(Prescription $prescription){
        $user = Auth()->user();
        if($user->hasRole(User::ROLE_DOCTOR)&&($user->doctorProfile?->id??0)!=$prescription->doctor_id ){
            abort(403,'unauthorize access to another doctors prescription.');
        }
        $prescription->load(['patient', 'doctor.user','appointment','items','tenant']);
        $pdf=Pdf::loadView('prescriptions.pdf',compact('prescription'))->setPaper('a4','portrait');
         return $pdf->download($prescription->prescription_number.'.pdf');

    }
    public function authorizeAppointmentDoctor(Appointment $appointment){
        $user = auth()->user();
        abort_unless($user->hasRole(User::ROLE_DOCTOR),403);
        abort_if(($user->doctorProfile?->id ?? 0)!==$appointment->doctor_id,403,'you can only prescribe for your own appointments');

    }
}
