@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 mb-1">
                Platform Owner Console
            </span>
                <h1 class="text-2xl font-bold text-slate-900">Registered Clinics & Tenants</h1>
                <p class="text-sm text-slate-500">Monitor cross-tenant usage, platform revenue, and clinic access status.</p>
            </div>
        </div>

        {{-- Platform-Wide KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase text-slate-400">Total Clinics</span>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $platformStats['total_tenants'] ?? 0 }}</p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase text-emerald-600">Active Clinics</span>
                <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $platformStats['active_tenants'] ?? 0 }}</p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase text-slate-400">Total Doctors</span>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $platformStats['total_doctors'] ?? 0 }}</p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold uppercase text-slate-400">Total Patients</span>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $platformStats['total_patients'] ?? 0 }}</p>
            </div>

            <div class="bg-slate-900 text-white p-5 rounded-xl shadow-sm">
                <span class="text-xs font-semibold uppercase text-slate-400">Platform Revenue</span>
                <p class="text-2xl font-bold text-emerald-400 mt-1">
                    {{ number_format($platformStats['total_revenue'] ?? 0, 2) }}
                </p>
            </div>
        </div>

        {{-- Search & Status Filter --}}
        <form method="GET" action="{{ route('super-admin.tenants.index') }}"
              class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Search Clinic</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Clinic name or slug..."
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Clinic Status</label>
                <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">All Clinics</option>
                    <option value="active" @selected(request('status') === 'active')>Active Only</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Suspended Only</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm font-medium rounded-lg hover:bg-slate-800">
                    Filter
                </button>
                <a href="{{ route('super-admin.tenants.index') }}" class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-200">
                    Reset
                </a>
            </div>
        </form>

        {{-- Tenants Directory Table --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-6 py-3 text-left">Clinic / Tenant</th>
                        <th class="px-6 py-3 text-center">Staff</th>
                        <th class="px-6 py-3 text-center">Doctors</th>
                        <th class="px-6 py-3 text-center">Patients</th>

                        <th class="px-6 py-3 text-center">Appointments</th>
                        <th class="px-6 py-3 text-left">Plan</th>
                        <th class="px-6 py-3 text-left">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                    @forelse($tenants as $tenant)

                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">{{ $tenant->name }}</div>
                                <div class="text-xs text-slate-500">Slug: {{ $tenant->slug }} &bull; Joined {{ $tenant->created_at->format('M d, Y') }}</div>
                            </td>
                            <td class="px-6 py-4 text-center font-medium text-slate-700">{{ $tenant->users_count }}</td>
                            <td class="px-6 py-4 text-center font-medium text-slate-700">{{ $tenant->doctors_count }}</td>
                            <td class="px-6 py-4 text-center font-medium text-slate-700">{{ $tenant->patients_count }}</td>
                            <td class="px-6 py-4 text-center font-medium text-slate-700">{{ $tenant->appointments_count }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <form method="POST" action="{{ route('super-admin.tenants.update-plan', $tenant) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="plan" onchange="this.form.submit()"
                                            class="rounded-lg border-slate-300 text-xs font-semibold text-slate-800 py-1.5 pl-2.5 pr-7 focus:border-indigo-600 focus:ring-indigo-600">
                                        <option value="starter" @selected($tenant->plan === 'starter')>Starter (2 Dr / 100 Pt)</option>
                                        <option value="growth" @selected($tenant->plan === 'growth')>Growth (10 Dr / 1,000 Pt)</option>
                                        <option value="enterprise" @selected($tenant->plan === 'enterprise')>Enterprise (Unlimited)</option>
                                    </select>
                                </form>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($tenant->is_active)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                        Active
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">
                                        Suspended
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <a href="{{ route('super-admin.tenants.show', $tenant) }}"
                                       class="text-indigo-600 hover:text-indigo-800 font-medium">
                                        Inspect
                                    </a>

                                    <form method="POST" action="{{ route('super-admin.tenants.toggle-status', $tenant) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                onclick="return confirm('Change access status for {{ $tenant->name }}?')"
                                                class="px-3 py-1 rounded-lg text-xs font-semibold transition {{ $tenant->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $tenant->is_active ? 'Suspend' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-slate-500">
                                No clinics found matching your filter.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $tenants->links() }}
            </div>
        </div>
    </div>
@endsection


