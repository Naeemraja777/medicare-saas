@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Top Action Bar (Hidden when printing) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 print:hidden">
            <div>
                <a href="{{ route('invoices.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to Invoices</a>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Invoice & Receipt</h1>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if($invoice->appointment_id)
                    <a href="{{ route('appointments.show', $invoice->appointment_id) }}"
                       class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition">
                        View Appointment
                    </a>
                @endif
                <a href="{{ route('invoices.pdf', $invoice) }}"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                    Download PDF
                </a>
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                    Print Receipt
                </button>
            </div>
        </div>

        {{-- Record Balance Payment Box (Only visible when balance_due > 0, hidden when printing) --}}
        @if($invoice->balance_due > 0)
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 mb-6 print:hidden">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-amber-900">Pending Balance: {{ number_format($invoice->balance_due, 2) }}</h2>
                        <p class="text-xs text-amber-700 mt-0.5">Record a partial or full payment to settle this invoice.</p>
                    </div>

                    <form method="POST" action="{{ route('invoices.pay', $invoice) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-xs font-medium text-amber-900 mb-1">Amount *</label>
                            <input type="number" step="0.01" min="0.01" max="{{ $invoice->balance_due }}"
                                   name="amount" value="{{ number_format($invoice->balance_due, 2, '.', '') }}" required
                                   class="w-32 rounded-lg border-amber-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-amber-900 mb-1">Method *</label>
                            <select name="payment_method" required
                                    class="rounded-lg border-amber-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>

                        <button type="submit"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg transition">
                            Record Payment
                        </button>
                    </form>
                </div>
                @error('amount') <p class="text-xs text-rose-600 mt-2">{{ $message }}</p> @enderror
            </div>
        @endif

        {{-- Printable Invoice Document --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-8 space-y-6 print:border-0 print:shadow-none print:p-0">
            {{-- Clinic & Invoice Header --}}
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between border-b-2 border-slate-900 pb-5 gap-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $invoice->tenant->name ?? auth()->user()->tenant->name ?? 'MediCare Clinic' }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Official Billing Statement & Payment Receipt</p>
                </div>

                <div class="sm:text-right">
                <span class="inline-block px-3 py-1 bg-slate-900 text-white text-xs font-bold rounded-md">
                    {{ $invoice->invoice_number }}
                </span>

                    @php
                        $badgeClasses = match($invoice->status) {
                            'paid'    => 'bg-emerald-100 text-emerald-800',
                            'partial' => 'bg-amber-100 text-amber-800',
                            default   => 'bg-rose-100 text-rose-800',
                        };
                    @endphp
                    <span class="ml-1.5 inline-block px-2.5 py-1 rounded-md text-xs font-bold uppercase {{ $badgeClasses }}">
                    {{ $invoice->status }}
                </span>

                    <p class="text-xs text-slate-500 mt-1.5">
                        Date: {{ $invoice->created_at->format('M d, Y h:i A') }}
                    </p>
                </div>
            </div>

            {{-- Billed To & Payment Info --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-slate-50 p-4 rounded-lg border border-slate-200">
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400">Billed To</span>
                    <p class="text-base font-bold text-slate-900 mt-0.5">{{ $invoice->patient->name ?? 'N/A' }}</p>
                    <p class="text-xs text-slate-600">Patient ID: {{ $invoice->patient->patient_number ?? 'N/A' }}</p>
                    @if(!empty($invoice->patient->phone))
                        <p class="text-xs text-slate-600">Phone: {{ $invoice->patient->phone }}</p>
                    @endif
                </div>

                <div class="sm:text-right">
                    <span class="text-xs uppercase font-semibold text-slate-400">Payment Summary</span>
                    <p class="text-sm font-medium text-slate-800 mt-0.5">
                        Method: <span class="font-semibold">{{ $invoice->payment_method ? ucfirst(str_replace('_', ' ', $invoice->payment_method)) : 'Pending' }}</span>
                    </p>
                    @if($invoice->paid_at)
                        <p class="text-xs text-emerald-700 mt-0.5">Paid on {{ $invoice->paid_at->format('M d, Y h:i A') }}</p>
                    @endif
                    @if($invoice->appointment?->doctor?->user)
                        <p class="text-xs text-slate-500 mt-0.5">
                            Doctor: Dr. {{ preg_replace('/^Dr\.?\s+/i', '', $invoice->appointment->doctor->user->name) }}
                        </p>
                    @endif
                </div>
            </div>

            {{-- Line Items Table --}}
            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-900 text-white text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">#</th>
                        <th class="px-4 py-2.5 text-left">Description</th>
                        <th class="px-4 py-2.5 text-right">Qty</th>
                        <th class="px-4 py-2.5 text-right">Unit Price</th>
                        <th class="px-4 py-2.5 text-right">Line Total</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                    @foreach($invoice->items as $index => $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->description }}</td>
                            <td class="px-4 py-3 text-right text-slate-700">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 text-right text-slate-700">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ number_format($item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Financial Totals --}}
            <div class="flex flex-col sm:flex-row sm:justify-between gap-6 pt-2">
                <div class="sm:w-1/2">
                    @if($invoice->notes)
                        <h3 class="text-xs uppercase font-bold text-slate-500 mb-1">Billing Notes</h3>
                        <p class="text-xs text-slate-600 bg-slate-50 p-3 rounded-lg border border-slate-200">{{ $invoice->notes }}</p>
                    @endif
                </div>

                <div class="sm:w-72 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal:</span>
                        <span class="font-medium text-slate-900">{{ number_format($invoice->subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Discount:</span>
                        <span class="font-medium text-rose-600">- {{ number_format($invoice->discount, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-base text-slate-900">
                        <span>Net Total:</span>
                        <span>{{ number_format($invoice->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-700 font-semibold">
                        <span>Amount Paid:</span>
                        <span>{{ number_format($invoice->paid_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-300 pt-2 font-bold {{ $invoice->balance_due > 0 ? 'text-rose-600' : 'text-slate-700' }}">
                        <span>Balance Due:</span>
                        <span>{{ number_format($invoice->balance_due, 2) }}</span>
                    </div>
                </div>
            </div>

            {{-- Footer Note --}}
            <div class="border-t border-slate-200 pt-4 text-center text-xs text-slate-400">
                Thank you for choosing {{ $invoice->tenant->name ?? 'MediCare Clinic' }}. This is a computer-generated receipt.
            </div>
        </div>
    </div>
@endsection

