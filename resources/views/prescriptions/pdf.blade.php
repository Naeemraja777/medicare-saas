<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $prescription->prescription_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 12px; margin: 0; padding: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        .header table { width: 100%; border-collapse: collapse; }
        .clinic-name { font-size: 20px; font-weight: bold; color: #0f172a; margin: 0; }
        .rx-badge { background: #eff6ff; color: #1d4ed8; padding: 5px 10px; font-weight: bold; border-radius: 4px; font-size: 12px; }
        .info-box { width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 18px; border-collapse: collapse; }
        .info-box td { width: 50%; vertical-align: top; }
        .label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .section-title { font-size: 11px; text-transform: uppercase; color: #475569; font-weight: bold; margin: 16px 0 6px; }
        .diagnosis-box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px; border-radius: 4px; }
        .med-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .med-table th { background: #0f172a; color: #ffffff; text-align: left; padding: 8px; font-size: 10px; text-transform: uppercase; }
        .med-table td { border-bottom: 1px solid #e2e8f0; padding: 8px; font-size: 11px; }
        .footer-table { width: 100%; margin-top: 22px; border-collapse: collapse; }
        .followup-box { background: #ecfdf5; border: 1px solid #a7f3d0; padding: 10px; border-radius: 4px; color: #065f46; }
        .signature { margin-top: 50px; text-align: right; }
        .sig-line { display: inline-block; width: 200px; border-top: 1px solid #64748b; text-align: center; padding-top: 6px; }
    </style>
</head>
<body>
<div class="header">
    <table>
        <tr>
            <td>
                <p class="clinic-name">{{ $prescription->tenant->name ?? auth()->user()->tenant->name ?? 'MediCare Clinic' }}</p>
                <span style="color: #64748b; font-size: 11px;">Official Digital Medical Prescription</span>
            </td>
            <td style="text-align: right;">
                <span class="rx-badge">{{ $prescription->prescription_number }}</span>
                <div style="color: #64748b; font-size: 10px; margin-top: 6px;">
                    Issued: {{ $prescription->created_at->format('M d, Y h:i A') }}
                </div>
            </td>
        </tr>
    </table>
</div>

<table class="info-box">
    <tr>
        <td>
            <div class="label">Patient Information</div>
            <div style="font-size: 14px; font-weight: bold; margin-top: 3px;">{{ $prescription->patient->name ?? 'N/A' }}</div>
            <div style="color: #475569; margin-top: 2px;">ID: {{ $prescription->patient->patient_number ?? 'N/A' }}</div>
            @if(!empty($prescription->patient->phone))
                <div style="color: #475569;">Phone: {{ $prescription->patient->phone }}</div>
            @endif
        </td>
        <td style="text-align: right;">
            <div class="label">Prescribing Physician</div>
            <div style="font-size: 14px; font-weight: bold; margin-top: 3px;">
                Dr. {{ preg_replace('/^Dr\.?\s+/i', '', $prescription->doctor->user->name ?? 'Assigned Doctor') }}
            </div>
            @if(!empty($prescription->doctor->specialization))
                <div style="color: #475569; margin-top: 2px;">{{ $prescription->doctor->specialization }}</div>
            @endif
        </td>
    </tr>
</table>

<div class="section-title">Diagnosis</div>
<div class="diagnosis-box">{{ $prescription->diagnosis }}</div>

<div class="section-title"><span style="color: #2563eb; font-size: 14px;">Rx</span> Prescribed Medications</div>
<table class="med-table">
    <thead>
    <tr>
        <th>#</th>
        <th>Medicine</th>
        <th>Dosage</th>
        <th>Frequency</th>
        <th>Duration</th>
        <th>Instructions</th>
    </tr>
    </thead>
    <tbody>
    @foreach($prescription->items as $index => $item)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td style="font-weight: bold;">{{ $item->medicine_name }}</td>
            <td>{{ $item->dosage }}</td>
            <td>{{ $item->frequency }}</td>
            <td>{{ $item->duration }}</td>
            <td>{{ $item->instructions ?: '—' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="footer-table">
    <tr>
        <td style="width: 65%; vertical-align: top; padding-right: 16px;">
            <div class="section-title" style="margin-top: 0;">Clinical Advice</div>
            <div>{{ $prescription->advice ?: 'Take medications as directed.' }}</div>
        </td>
        <td style="width: 35%; vertical-align: top;">
            <div class="followup-box">
                <div class="label" style="color: #065f46;">Next Follow-Up</div>
                <div style="font-weight: bold; margin-top: 4px;">
                    {{ $prescription->follow_up_date?->format('M d, Y') ?? 'As needed' }}
                </div>
            </div>
        </td>
    </tr>
</table>

<div class="signature">
    <div class="sig-line">
        <strong>Dr. {{ preg_replace('/^Dr\.?\s+/i', '', $prescription->doctor->user->name ?? '') }}</strong><br>
        <span style="font-size: 10px; color: #64748b;">Authorized Signature</span>
    </div>
</div>
</body>
</html>

