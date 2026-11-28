@extends('layouts.app')

@section('title', 'Doctor Appointments')
@section('header', 'Patient Consultation Queue')
@section('subheader', 'Welcome Back Dr. ' . preg_replace('/^Dr\.?\s+/i', '', auth()->user()->name))

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-bold text-slate-900">Scheduled Consultations</h2>
                <span class="text-xs font-medium text-slate-500">{{ $appointments->count() }} total</span>
            </div>

            <a href="{{ route('prescriptions.index') }}"
               class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                My Prescriptions &rarr;
            </a>
        </div>

        @if($appointments->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-medium text-slate-700">No appointments assigned yet</p>
                <p class="text-xs text-slate-500 mt-1">Appointments scheduled by reception will be available here.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3">Date & Time</th>
                        <th class="px-6 py-3">Patient</th>
                        <th class="px-6 py-3">Symptoms</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                    @foreach($appointments as $appointment)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-medium text-slate-900">
                                {{ $appointment->appointment_date->format('M d, Y h:i A') }}
                            </td>
                            <td class="px-6 py-4 text-slate-800">
                                {{ \Illuminate\Support\Str::title($appointment->patient->name ?? 'N/A') }}
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                {{ $appointment->symptoms_descriptions ?: 'General Checkup' }}
                            </td>
                            <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">
                                        {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                                    </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="{{ route('appointments.show', $appointment) }}"
                                       class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition">
                                        Details
                                    </a>

                                    @if($appointment->prescription)
                                        <a href="{{ route('prescriptions.show', $appointment->prescription) }}"
                                           class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition">
                                            View Rx
                                        </a>
                                    @elseif(!in_array($appointment->status, ['cancelled', 'no_show']))
                                        <a href="{{ route('prescriptions.create', $appointment) }}"
                                           class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition">
                                            + Issue Rx
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

