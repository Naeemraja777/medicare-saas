@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Billing & Invoices</h1>
                <p class="text-sm text-slate-500">Manage clinic bills, track pending balances, and print payment receipts.</p>
            </div>

            <a href="{{ route('invoices.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                + Create Invoice
            </a>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('invoices.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Search Invoice or Patient</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="INV-2026-... or patient name"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Payment Status</label>
                <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                    <option value="">All Statuses</option>
                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                    <option value="partial" @selected(request('status') === 'partial')>Partial</option>
                    <option value="unpaid" @selected(request('status') === 'unpaid')>Unpaid</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm font-medium rounded-lg hover:bg-slate-800">
                    Filter
                </button>
                <a href="{{ route('invoices.index') }}" class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-200">
                    Reset
                </a>
            </div>
        </form>

        {{-- Invoices Table --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-6 py-3 text-left">Invoice #</th>
                        <th class="px-6 py-3 text-left">Patient</th>
                        <th class="px-6 py-3 text-right">Total</th>
                        <th class="px-6 py-3 text-right">Paid</th>
                        <th class="px-6 py-3 text-left">Status</th>
                        <th class="px-6 py-3 text-left">Date</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                    @forelse($invoices as $invoice)
                        @php
                            $badge = match($invoice->status) {
                                'paid'    => 'bg-emerald-100 text-emerald-800',
                                'partial' => 'bg-amber-100 text-amber-800',
                                default   => 'bg-rose-100 text-rose-800',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-900">
                                {{ $invoice->invoice_number }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900">{{ $invoice->patient->name ?? 'N/A' }}</div>
                                <div class="text-xs text-slate-500">{{ $invoice->patient->patient_number ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-semibold text-slate-900">
                                {{ number_format($invoice->total_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-emerald-700 font-medium">
                                {{ number_format($invoice->paid_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badge }}">
                                    {{ $invoice->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                {{ $invoice->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <a href="{{ route('invoices.show', $invoice) }}" class="text-blue-600 hover:text-blue-800 font-medium">
                                        View
                                    </a>
                                    <a href="{{ route('invoices.pdf', $invoice) }}" class="text-emerald-600 hover:text-emerald-800 font-medium">
                                        PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-slate-500">
                                No invoices found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $invoices->links() }}
            </div>
        </div>
    </div>
@endsection

