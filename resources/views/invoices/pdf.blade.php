<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 12px; margin: 0; padding: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        .header table { width: 100%; border-collapse: collapse; }
        .clinic-name { font-size: 20px; font-weight: bold; color: #0f172a; margin: 0; }
        .inv-badge { background: #0f172a; color: #ffffff; padding: 5px 10px; font-weight: bold; border-radius: 4px; font-size: 11px; }
        .status-badge { padding: 4px 8px; font-weight: bold; border-radius: 4px; font-size: 10px; text-transform: uppercase; background: #ecfdf5; color: #065f46; }
        .info-box { width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; margin-bottom: 18px; border-collapse: collapse; }
        .info-box td { width: 50%; vertical-align: top; }
        .label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items-table th { background: #0f172a; color: #ffffff; padding: 8px; font-size: 10px; text-transform: uppercase; }
        .items-table td { border-bottom: 1px solid #e2e8f0; padding: 8px; font-size: 11px; }
        .totals-table { width: 260px; margin-left: auto; margin-top: 18px; border-collapse: collapse; }
        .totals-table td { padding: 5px 4px; font-size: 11px; }
        .grand-total td { border-top: 1px solid #cbd5e1; font-weight: bold; font-size: 13px; padding-top: 8px; }
        .footer { margin-top: 40px; border-top: 1px solid #e2e8f0; padding-top: 10px; text-align: center; font-size: 10px; color: #94a3b8; }
    </style>
</head>
<body>
<div class="header">
    <table>
        <tr>
            <td>
                <p class="clinic-name">{{ $invoice->tenant->name ?? auth()->user()->tenant->name ?? 'MediCare Clinic' }}</p>
                <span style="color: #64748b; font-size: 11px;">Official Billing Statement & Payment Receipt</span>
            </td>
            <td style="text-align: right;">
                <span class="inv-badge">{{ $invoice->invoice_number }}</span>
                <span class="status-badge">{{ $invoice->status }}</span>
                <div style="color: #64748b; font-size: 10px; margin-top: 6px;">
                    Date: {{ $invoice->created_at->format('M d, Y h:i A') }}
                </div>
            </td>
        </tr>
    </table>
</div>

<table class="info-box">
    <tr>
        <td>
            <div class="label">Billed To</div>
            <div style="font-size: 14px; font-weight: bold; margin-top: 3px;">{{ $invoice->patient->name ?? 'N/A' }}</div>
            <div style="color: #475569; margin-top: 2px;">ID: {{ $invoice->patient->patient_number ?? 'N/A' }}</div>
            @if(!empty($invoice->patient->phone))
                <div style="color: #475569;">Phone: {{ $invoice->patient->phone }}</div>
            @endif
        </td>
        <td style="text-align: right;">
            <div class="label">Payment Details</div>
            <div style="margin-top: 3px;">
                Method: <strong>{{ $invoice->payment_method ? ucfirst(str_replace('_', ' ', $invoice->payment_method)) : 'Pending' }}</strong>
            </div>
            @if($invoice->paid_at)
                <div style="color: #059669; font-size: 10px; margin-top: 2px;">Paid: {{ $invoice->paid_at->format('M d, Y h:i A') }}</div>
            @endif
        </td>
    </tr>
</table>

<table class="items-table">
    <thead>
    <tr>
        <th style="text-align: left;">#</th>
        <th style="text-align: left;">Service Description</th>
        <th style="text-align: right;">Qty</th>
        <th style="text-align: right;">Unit Price</th>
        <th style="text-align: right;">Line Total</th>
    </tr>
    </thead>
    <tbody>
    @foreach($invoice->items as $index => $item)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td style="font-weight: bold;">{{ $item->description }}</td>
            <td style="text-align: right;">{{ $item->quantity }}</td>
            <td style="text-align: right;">{{ number_format($item->unit_price, 2) }}</td>
            <td style="text-align: right; font-weight: bold;">{{ number_format($item->line_total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals-table">
    <tr>
        <td style="color: #64748b;">Subtotal:</td>
        <td style="text-align: right; font-weight: bold;">{{ number_format($invoice->subtotal, 2) }}</td>
    </tr>
    <tr>
        <td style="color: #64748b;">Discount:</td>
        <td style="text-align: right; color: #e11d48;">- {{ number_format($invoice->discount, 2) }}</td>
    </tr>
    <tr class="grand-total">
        <td>Net Total:</td>
        <td style="text-align: right;">{{ number_format($invoice->total_amount, 2) }}</td>
    </tr>
    <tr>
        <td style="color: #059669;">Amount Paid:</td>
        <td style="text-align: right; color: #059669; font-weight: bold;">{{ number_format($invoice->paid_amount, 2) }}</td>
    </tr>
    <tr class="grand-total">
        <td>Balance Due:</td>
        <td style="text-align: right;">{{ number_format($invoice->balance_due, 2) }}</td>
    </tr>
</table>

<div class="footer">
    Thank you for choosing {{ $invoice->tenant->name ?? 'MediCare Clinic' }}. Computer-generated receipt.
</div>
</body>
</html>

