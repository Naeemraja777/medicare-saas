@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Prescriptions</h1>
                <p class="text-sm text-slate-500">Digital medical prescriptions issued across your clinic.</p>
            </div>
        </div>

        {{-- Search Bar --}}
        <form method="GET" action="{{ route('prescriptions.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6 flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Search by Rx number (RX-2026-...) or patient name..."
                   class="flex-1 rounded-lg  text-sm focus:border-blue-600 focus:ring-blue-600">
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm font-medium rounded-lg hover:bg-slate-800">
                    Search
                </button>
                <a href="{{ route('prescriptions.index') }}" class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-200">
                    Reset
                </a>
            </div>
        </form>

        {{-- Prescriptions Table --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-6 py-3 text-left">Rx Number</th>
                        <th class="px-6 py-3 text-left">Patient</th>
                        <th class="px-6 py-3 text-left">Doctor</th>
                        <th class="px-6 py-3 text-left">Diagnosis</th>
                        <th class="px-6 py-3 text-left">Issued Date</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                    @forelse($prescriptions as $prescription)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-blue-600">
                                {{ $prescription->prescription_number }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $prescription->patient->name ?? 'N/A' }}</div>
                                <div class="text-xs text-slate-500">{{ $prescription->patient->patient_number ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                Dr. {{ preg_replace('/^Dr\.?\s+/i', '', $prescription->doctor->user->name ?? 'Assigned Doctor') }}
                            </td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate">
                                {{ $prescription->diagnosis }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                {{ $prescription->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <a href="{{ route('prescriptions.show', $prescription) }}"
                                   class="text-blue-600 hover:text-blue-800 font-medium">
                                    View Slip
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-slate-500">
                                No prescriptions found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $prescriptions->links() }}
            </div>
        </div>
    </div>
@endsection

