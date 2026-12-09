@extends('layouts.app')

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <a href="{{ route('super-admin.tenants.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Back to All Clinics</a>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $tenant->name }}</h1>
                <p class="text-xs text-slate-500">Slug: {{ $tenant->slug }} &bull; Created {{ $tenant->created_at->format('M d, Y') }}</p>
            </div>

            <form method="POST" action="{{ route('super-admin.tenants.toggle-status', $tenant) }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-sm font-semibold text-white transition {{ $tenant->is_active ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                    {{ $tenant->is_active ? 'Suspend Clinic Access' : 'Activate Clinic Access' }}
                </button>
            </form>
        </div>

        {{-- Clinic Metrics --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <span class="text-xs text-slate-500 uppercase font-semibold">Doctors</span>
                <p class="text-xl font-bold text-slate-900 mt-1">{{ $tenant->doctors_count }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <span class="text-xs text-slate-500 uppercase font-semibold">Patients</span>
                <p class="text-xl font-bold text-slate-900 mt-1">{{ $tenant->patients_count }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <span class="text-xs text-slate-500 uppercase font-semibold">Appointments</span>
                <p class="text-xl font-bold text-slate-900 mt-1">{{ $tenant->appointments_count }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <span class="text-xs text-slate-500 uppercase font-semibold">Collected Revenue</span>
                <p class="text-xl font-bold text-emerald-600 mt-1">{{ number_format($collectedRevenue, 2) }}</p>
            </div>
        </div>

        {{-- Clinic Staff Roster --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900">Clinic Staff Accounts</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-6 py-3 text-left">Name</th>
                    <th class="px-6 py-3 text-left">Email</th>
                    <th class="px-6 py-3 text-left">Role</th>
                    <th class="px-6 py-3 text-left">Joined</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                @forelse($staff as $member)
                    <tr>
                        <td class="px-6 py-3 font-medium text-slate-900">{{ $member->name }}</td>
                        <td class="px-6 py-3 text-slate-600">{{ $member->email }}</td>
                        <td class="px-6 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800">
                                {{ ucfirst(str_replace('_', ' ', $member->role)) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-slate-500">{{ $member->created_at->format('M d, Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-6 text-center text-slate-500">No staff accounts found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

