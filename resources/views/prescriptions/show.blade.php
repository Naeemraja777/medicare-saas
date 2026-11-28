@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Top Action Bar (Hidden when printing) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 print:hidden">
            <div>
                <a href="{{ route('prescriptions.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to Prescriptions</a>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Prescription Slip</h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('appointments.show', $prescription->appointment_id) }}"
                   class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition">
                    View Appointment
                </a>
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                    Print Prescription
                </button>
                <a href="{{ route('prescriptions.pdf', $prescription) }}"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                    Download PDF
                </a>
            </div>
        </div>

        {{-- Printable Prescription Card --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-8 space-y-6 print:border-0 print:shadow-none print:p-0">
            {{-- Clinic & Rx Header --}}
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between border-b-2 border-slate-900 pb-5 gap-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ auth()->user()->tenant->name ?? 'MediCare Clinic' }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Official Digital Medical Prescription</p>
                </div>
                <div class="sm:text-right">
                    <span class="inline-block px-3 py-1 bg-blue-50 text-blue-700 text-xs font-bold rounded-md">
                        {{ $prescription->prescription_number }}
                    </span>
                    <p class="text-xs text-slate-500 mt-1.5">
                        Issued: {{ $prescription->created_at->format('M d, Y h:i A') }}
                    </p>
                </div>
            </div>

            {{-- Patient & Doctor Details --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 bg-slate-50 p-4 rounded-lg border border-slate-200">
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400">Patient Information</span>
                    <p class="text-base font-bold text-slate-900 mt-0.5">{{ $prescription->patient->name ?? 'N/A' }}</p>
                    <p class="text-xs text-slate-600">ID: {{ $prescription->patient->patient_number ?? 'N/A' }}</p>
                    @if(!empty($prescription->patient->phone))
                        <p class="text-xs text-slate-600">Phone: {{ $prescription->patient->phone }}</p>
                    @endif
                </div>
                <div class="sm:text-right">
                    <span class="text-xs uppercase font-semibold text-slate-400">Prescribing Physician</span>
                    <p class="text-base font-bold text-slate-900 mt-0.5">
                        Dr. {{ preg_replace('/^Dr\.?\s+/i', '', $prescription->doctor->user->name ?? 'Assigned Doctor') }}
                    </p>
                    @if(!empty($prescription->doctor->specialization))
                        <p class="text-xs text-slate-600">{{ $prescription->doctor->specialization }}</p>
                    @endif
                </div>
            </div>

            {{-- Clinical Diagnosis --}}
            <div>
                <h3 class="text-xs uppercase font-bold text-slate-500 tracking-wider mb-1.5">Diagnosis</h3>
                <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-200 text-sm text-slate-800 whitespace-pre-line">
                    {{ $prescription->diagnosis }}
                </div>
            </div>

            {{-- Rx Medications Table --}}
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-lg font-serif font-bold text-blue-600">Rx</span>
                    <h3 class="text-xs uppercase font-bold text-slate-500 tracking-wider">Prescribed Medications</h3>
                </div>

                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-900 text-white text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">#</th>
                            <th class="px-4 py-2.5 text-left">Medicine</th>
                            <th class="px-4 py-2.5 text-left">Dosage</th>
                            <th class="px-4 py-2.5 text-left">Frequency</th>
                            <th class="px-4 py-2.5 text-left">Duration</th>
                            <th class="px-4 py-2.5 text-left">Instructions</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach($prescription->items as $index => $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-500 font-medium">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ $item->medicine_name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->dosage }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->frequency }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->duration }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->instructions ?: '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Advice & Follow-up --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                <div class="sm:col-span-2">
                    <h3 class="text-xs uppercase font-bold text-slate-500 tracking-wider mb-1">Clinical Advice</h3>
                    <p class="text-sm text-slate-700 whitespace-pre-line">
                        {{ $prescription->advice ?: 'Take medications as directed.' }}
                    </p>
                </div>
                <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-3.5">
                    <span class="text-xs uppercase font-bold text-emerald-800 block">Next Follow-Up</span>
                    <span class="text-sm font-semibold text-emerald-900 mt-1 block">
                        {{ $prescription->follow_up_date?->format('M d, Y') ?? 'As needed' }}
                    </span>
                </div>
            </div>

            {{-- Signature Footer --}}
            <div class="pt-10 flex justify-end">
                <div class="text-center border-t border-slate-400 pt-2 w-56">
                    <p class="text-sm font-bold text-slate-900">
                        Dr. {{ preg_replace('/^Dr\.?\s+/i', '', $prescription->doctor->user->name ?? '') }}
                    </p>
                    <p class="text-xs text-slate-500">Authorized Signature</p>
                </div>
            </div>
        </div>
    </div>
@endsection
