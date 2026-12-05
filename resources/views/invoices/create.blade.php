@extends('layouts.app')

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <a href="{{ route('invoices.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to Invoices</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Generate Clinic Invoice</h1>
            <p class="text-sm text-slate-500">Bill consultation fees, lab procedures, and record patient payments.</p>
        </div>

        <form method="POST" action="{{ route('invoices.store') }}" class="space-y-6">
            @csrf

            @if($appointment)
                <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
            @endif

            {{-- Patient & Visit Selection --}}
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Patient *</label>
                    @if($appointment)
                        <input type="hidden" name="patient_id" value="{{ $appointment->patient_id }}">
                        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold text-slate-900">
                            {{ $appointment->patient->patient_number }} — {{ $appointment->patient->name }}
                        </div>
                    @else
                        <select name="patient_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id') == $patient->id)>
                                    {{ $patient->patient_number }} — {{ $patient->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    @error('patient_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Linked Consultation</label>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-700">
                        @if($appointment)
                            {{ $appointment->appointment_date->format('M d, Y h:i A') }}
                            (Dr. {{ preg_replace('/^Dr\.?\s+/i', '', $appointment->doctor->user->name ?? 'N/A') }})
                        @else
                            Direct Walk-In / Standalone Invoice
                        @endif
                    </div>
                </div>
            </div>

            {{-- Billed Services / Line Items --}}
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Billed Services & Charges *</h2>
                        <p class="text-xs text-slate-500">Add consultation fees, diagnostics, or procedure items.</p>
                    </div>
                    <button type="button" id="add-item-btn"
                            class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold rounded-lg transition">
                        + Add Line Item
                    </button>
                </div>

                @error('items') <p class="text-xs text-rose-600 mb-3">{{ $message }}</p> @enderror

                <div id="invoice-items-container" class="space-y-3">
                    {{-- Initial Row (Index 0) --}}
                    <div class="invoice-item-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200">
                        <div class="md:col-span-6">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Service Description *</label>
                            <input type="text" name="items[0][description]" required value="Doctor Consultation Fee"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Qty *</label>
                            <input type="number" name="items[0][quantity]" min="1" value="1" required
                                   oninput="recalculateTotals()"
                                   class="item-qty w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Unit Price *</label>
                            <input type="number" step="0.01" min="0" name="items[0][unit_price]" required placeholder="0.00"
                                   oninput="recalculateTotals()"
                                   class="item-price w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-1 flex items-end justify-end">
                            <button type="button" onclick="removeItemRow(this)"
                                    class="px-2.5 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 rounded-lg">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Totals & Payment Details --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
                    <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-2">Payment & Notes</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Amount Paid Now</label>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="paid-amount-input"
                                   value="{{ old('paid_amount', 0) }}"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Payment Method</label>
                            <select name="payment_method" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Billing Notes (Optional)</label>
                        <textarea name="notes" rows="2" placeholder="Insurance reference, discount reason, or remarks..."
                                  class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">{{ old('notes') }}</textarea>
                    </div>
                </div>

                {{-- Summary Card --}}
                {{-- Summary Card --}}
                <div class="bg-slate-900 text-white p-6 rounded-xl shadow-sm space-y-3 flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex justify-between text-sm text-slate-300">
                            <span>Subtotal</span>
                            <span id="summary-subtotal" class="font-semibold text-white">0.00</span>
                        </div>

                        <div class="flex items-center justify-between text-sm text-slate-300">
                            <span>Discount</span>
                            <input type="number" step="0.01" min="0" name="discount" id="discount-input"
                                   value="{{ old('discount', 0) }}"
                                   class="w-28 rounded-lg bg-slate-800 border-slate-700 text-right text-sm text-white focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div class="border-t border-slate-700 pt-3 flex justify-between text-lg font-bold">
                            <span>Net Total</span>
                            <span id="summary-total" class="text-emerald-400">0.00</span>
                        </div>
                    </div>

                    <div class="pt-4 flex justify-end gap-3">
                        <a href="{{ route('invoices.index') }}"
                           class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-medium rounded-lg">
                            Cancel
                        </a>
                        <button type="submit"
                                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg transition">
                            Generate Invoice
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <template id="invoice-item-template">
        <div class="invoice-item-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200">
            <div class="md:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">Service Description *</label>
                <input type="text" name="items[__INDEX__][description]" required placeholder="e.g., Lab Test / ECG"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Qty *</label>
                <input type="number" name="items[__INDEX__][quantity]" min="1" value="1" required
                       class="item-qty w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Unit Price *</label>
                <input type="number" step="0.01" min="0" name="items[__INDEX__][unit_price]" required placeholder="0.00"
                       class="item-price w-full rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div class="md:col-span-1 flex items-end justify-end">
                <button type="button"
                        class="remove-item-btn px-2.5 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 rounded-lg">
                    Remove
                </button>
            </div>
        </div>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let itemIndex = 1;
            const container = document.getElementById('invoice-items-container');
            const template = document.getElementById('invoice-item-template');
            const addBtn = document.getElementById('add-item-btn');
            const discountInput = document.getElementById('discount-input');
            const subtotalEl = document.getElementById('summary-subtotal');
            const totalEl = document.getElementById('summary-total');

            function recalculateTotals() {
                let subtotal = 0;

                container.querySelectorAll('.invoice-item-row').forEach(function (row) {
                    const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
                    const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
                    subtotal += qty * price;
                });

                const rawDiscount = parseFloat(discountInput?.value) || 0;
                const discount = Math.min(Math.max(0, rawDiscount), subtotal);
                const total = Math.max(0, subtotal - discount);

                subtotalEl.textContent = subtotal.toFixed(2);
                totalEl.textContent = total.toFixed(2);
            }

            addBtn?.addEventListener('click', function () {
                const html = template.innerHTML.replaceAll('__INDEX__', String(itemIndex));
                container.insertAdjacentHTML('beforeend', html);
                itemIndex++;
            });

            container?.addEventListener('click', function (event) {
                const removeBtn = event.target.closest('.remove-item-btn');
                if (!removeBtn) return;

                const rows = container.querySelectorAll('.invoice-item-row');
                if (rows.length > 1) {
                    removeBtn.closest('.invoice-item-row')?.remove();
                    recalculateTotals();
                }
            });

            container?.addEventListener('input', function (event) {
                if (event.target.matches('.item-qty, .item-price')) {
                    recalculateTotals();
                }
            });

            discountInput?.addEventListener('input', recalculateTotals);

            recalculateTotals();
        });
    </script>
@endsection



