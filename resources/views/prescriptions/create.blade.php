@extends('layouts.app')

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <a href="{{ route('appointments.show', $appointment) }}" class="text-sm text-blue-600 hover:underline">&larr; Back to Appointment</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Issue Digital Prescription</h1>
            <p class="text-sm text-slate-500">Record clinical diagnosis and prescribed medications for this consultation.</p>
        </div>

        {{-- Patient & Appointment Context Card --}}
        <div class="bg-slate-900 text-white rounded-xl p-5 mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <span class="text-xs uppercase text-slate-400 font-semibold">Patient</span>
                <p class="text-base font-bold mt-0.5">{{ $appointment->patient->name ?? 'N/A' }}</p>
                <p class="text-xs text-slate-300">{{ $appointment->patient->patient_number ?? '' }}</p>
            </div>
            <div>
                <span class="text-xs uppercase text-slate-400 font-semibold">Appointment Date</span>
                <p class="text-sm font-medium mt-0.5">{{ $appointment->appointment_date->format('M d, Y h:i A') }}</p>
            </div>
            <div>
                <span class="text-xs uppercase text-slate-400 font-semibold">Reported Symptoms</span>
                <p class="text-xs text-slate-200 mt-0.5 line-clamp-2">
                    {{ $appointment->symptoms_descriptions ?: 'No symptoms recorded.' }}
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('prescriptions.store', $appointment) }}" class="space-y-6">
            @csrf

            {{-- Diagnosis & Advice --}}
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Clinical Assessment</h2>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Diagnosis *</label>
                    <textarea name="diagnosis" rows="3" required placeholder="Primary diagnosis and clinical findings..."
                              class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">{{ old('diagnosis') }}</textarea>
                    @error('diagnosis') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">General Advice / Dietary Notes</label>
                        <textarea name="advice" rows="2" placeholder="Rest, hydration, lab tests, lifestyle instructions..."
                                  class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">{{ old('advice') }}</textarea>
                        @error('advice') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Follow-Up Date (Optional)</label>
                        <input type="date" name="follow_up_date" value="{{ old('follow_up_date') }}"
                               min="{{ now()->addDay()->format('Y-m-d') }}"
                               class="w-full rounded-lg  text-sm focus:border-blue-600 focus:ring-blue-600">
                        @error('follow_up_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Prescribed Medicines List --}}
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Medications (Rx) *</h2>
                        <p class="text-xs text-slate-500">Add one or more medicines with dosage and schedule.</p>
                    </div>
                    <button type="button" id="add-medicine-btn"
                            class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold rounded-lg transition">
                        + Add Medicine
                    </button>
                </div>

                @error('items') <p class="text-xs text-rose-600 mb-3">{{ $message }}</p> @enderror

                <div id="medicine-rows" class="space-y-3">
                    {{-- Initial Row (Index 0) --}}
                    <div class="medicine-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200">
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Medicine Name *</label>
                            <input type="text" name="items[0][medicine_name]" required placeholder="e.g., Tab. Panadol"
                                   class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Dosage *</label>
                            <input type="text" name="items[0][dosage]" required placeholder="e.g., 500mg"
                                   class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Frequency *</label>
                            <input type="text" name="items[0][frequency]" required placeholder="e.g., 1-0-1"
                                   class="w-full rounded-lg  text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Duration *</label>
                            <input type="text" name="items[0][duration]" required placeholder="e.g., 5 Days"
                                   class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Instructions</label>
                            <input type="text" name="items[0][instructions]" placeholder="After meals"
                                   class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">
                        </div>
                        <div class="md:col-span-1 flex items-end justify-end">
                            <button type="button" onclick="removeMedicineRow(this)"
                                    class="px-2.5 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 rounded-lg">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('appointments.show', $appointment) }}"
                   class="px-4 py-2.5 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-200">
                    Cancel
                </a>
                <button type="submit"
                        class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                    Save Prescription & Complete Visit
                </button>
            </div>
        </form>
    </div>

    <script>
        let rowIndex = 1;
        document.getElementById('add-medicine-btn').addEventListener('click', function () {
            const container = document.getElementById('medicine-rows');
            const row = document.createElement('div');
            row.className = 'medicine-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200';
            row.innerHTML = `
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Medicine Name *</label>
                <input type="text" name="items[${rowIndex}][medicine_name]" required placeholder="e.g., Cap. Amoxil"
                       class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Dosage *</label>
                <input type="text" name="items[${rowIndex}][dosage]" required placeholder="e.g., 500mg"
                       class="w-full rounded-lg  text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Frequency *</label>
                <input type="text" name="items[${rowIndex}][frequency]" required placeholder="e.g., 1-1-1"
                       class="w-full rounded-lg text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Duration *</label>
                <input type="text" name="items[${rowIndex}][duration]" required placeholder="e.g., 7 Days"
                       class="w-full rounded-lg  text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Instructions</label>
                <input type="text" name="items[${rowIndex}][instructions]" placeholder="Before meals"
                       class="w-full rounded-lg  text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
`;
            container.appendChild(row);
            rowIndex++;
        });
        function removeMedicineRow(button) {
            const rows = document.querySelectorAll('.medicine-row');
            if (rows.length > 1) {
                button.closest('.medicine-row').remove();
            }
        }

@endsection
