<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Payment Advice - {{ $advice->advice_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            /* Use a Dompdf built-in font so PDF text renders consistently on shared hosting. */
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            padding: 35px 40px;
            background: #fff;
        }

        /* Header */
        .header {
            border-bottom: 3px solid #4f46e5;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .header-inner {
            width: 100%;
        }
        .header-left {
            display: inline-block;
            width: 60%;
            vertical-align: top;
        }
        .header-right {
            display: inline-block;
            width: 38%;
            vertical-align: top;
            text-align: right;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #4f46e5;
            letter-spacing: 1px;
        }
        .company-tagline {
            font-size: 10px;
            color: #64748b;
            margin-top: 3px;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .doc-meta {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
            line-height: 1.6;
        }
        .badge {
            display: inline-block;
            background: #dcfce7;
            color: #15803d;
            font-size: 10px;
            font-weight: bold;
            padding: 3px 10px;
            border-radius: 10px;
            margin-top: 5px;
        }

        /* Section */
        .section {
            margin-bottom: 18px;
        }
        .section-title {
            font-size: 9px;
            font-weight: bold;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 10px;
        }

        /* Info table */
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 4px 0;
            vertical-align: top;
            line-height: 1.5;
        }
        .info-table .label {
            width: 160px;
            color: #64748b;
            font-size: 10px;
        }
        .info-table .value {
            color: #1e293b;
            font-size: 11px;
            font-weight: 500;
        }

        /* Amount box */
        .amount-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid #4f46e5;
            border-radius: 6px;
            padding: 16px 20px;
            margin: 18px 0;
            text-align: center;
        }
        .amount-label {
            font-size: 10px;
            color: #3b82f6;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 6px;
        }
        .amount-value {
            font-size: 30px;
            font-weight: bold;
            color: #1d4ed8;
        }
        .amount-secondary {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
        }

        /* UTR box */
        .utr-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 10px 14px;
            margin-top: 8px;
        }
        .utr-label {
            font-size: 9px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .utr-value {
            font-size: 14px;
            font-weight: bold;
            color: #1e293b;
            font-family: Courier, monospace;
            margin-top: 2px;
        }

        /* Two column layout */
        .col-left {
            display: inline-block;
            width: 48%;
            vertical-align: top;
        }
        .col-right {
            display: inline-block;
            width: 48%;
            vertical-align: top;
            margin-left: 2%;
        }

        /* Narration */
        .narration-box {
            background: #fafafa;
            border-left: 3px solid #4f46e5;
            padding: 8px 12px;
            border-radius: 3px;
            font-size: 11px;
            color: #475569;
            line-height: 1.6;
        }

        /* Footer */
        .footer {
            margin-top: 35px;
            border-top: 1px solid #e2e8f0;
            padding-top: 16px;
        }
        .footer-left {
            display: inline-block;
            width: 55%;
            vertical-align: bottom;
        }
        .footer-right {
            display: inline-block;
            width: 42%;
            vertical-align: bottom;
            text-align: center;
        }
        .footer-note {
            font-size: 9px;
            color: #94a3b8;
            line-height: 1.6;
        }
        .sign-line {
            border-top: 1px solid #94a3b8;
            width: 160px;
            margin: 0 auto 5px auto;
        }
        .sign-label {
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }

        /* Watermark */
        .watermark {
            position: fixed;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-40deg);
            font-size: 68px;
            font-weight: bold;
            color: rgba(79, 70, 229, 0.04);
            white-space: nowrap;
            z-index: -1;
        }

        /* Divider */
        .divider {
            border: none;
            border-top: 1px solid #f1f5f9;
            margin: 14px 0;
        }
    </style>
</head>
<body>

<div class="watermark">PAYMENT ADVICE</div>

{{-- Header --}}
<div class="header">
    <div class="header-left">
        @php $logoFile = public_path('logo.jpg'); @endphp
        @if(is_file($logoFile))
            <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents($logoFile)) }}" alt="InovizIdeas Pvt Ltd" style="height:52px;">
        @else
            <div class="company-name">INOVIZIDEAS PVT LTD</div>
        @endif
    </div>
    <div class="header-right">
        <div class="doc-title">Payment Advice</div>
        <div class="doc-meta">
            Advice No: <strong>{{ $advice->advice_number }}</strong><br>
            Generated: {{ $advice->generated_at->format('d M Y, h:i A') }}
        </div>
        <div class="badge">PAID</div>
    </div>
</div>

{{-- Payment Info --}}
<div class="section">
    <div class="section-title">Payment Information</div>
    <table class="info-table">
        <tr>
            <td class="label">Payment Number</td>
            <td class="value">{{ $payment->payment_number }}</td>
        </tr>
        <tr>
            <td class="label">Payment Date</td>
            <td class="value">{{ $payment->payment_date->format('d F Y') }}</td>
        </tr>
        <tr>
            <td class="label">Paid On</td>
            <td class="value">{{ $payment->paid_at->format('d F Y, h:i A') }}</td>
        </tr>
        <tr>
            <td class="label">Payee</td>
            <td class="value"><strong>{{ $payment->payee }}</strong></td>
        </tr>
        <tr>
            <td class="label">Bank Account</td>
            <td class="value">{{ $payment->bankAccount?->name }} ({{ $payment->bankAccount?->bank_name }})</td>
        </tr>
    </table>
</div>

{{-- Invoice & reference details --}}
@php $lines = $payment->invoiceLines(); @endphp
@if($lines || $payment->invoice_date)
<div class="section">
    <div class="section-title">Invoice Details</div>
    @if($payment->invoice_date)
    <div style="padding:0 8px 6px;">Invoice Date: <strong>{{ $payment->invoice_date->format('d F Y') }}</strong></div>
    @endif
    @if($lines)
    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <th style="text-align:left; padding:5px 8px; border-bottom:1px solid #cbd5e1;">Invoice Number</th>
            <th style="text-align:right; padding:5px 8px; border-bottom:1px solid #cbd5e1;">Amount (Rs.)</th>
        </tr>
        @foreach($lines as $line)
        <tr>
            <td style="padding:5px 8px; border-bottom:1px solid #e2e8f0;">{{ $line['number'] ?: '-' }}</td>
            <td style="padding:5px 8px; border-bottom:1px solid #e2e8f0; text-align:right;">{{ $line['amount'] ? money($line['amount']) : '-' }}</td>
        </tr>
        @endforeach
        @if($payment->invoice_amount && count($lines) > 1)
        <tr>
            <td style="padding:6px 8px;"><strong>Total</strong></td>
            <td style="padding:6px 8px; text-align:right;"><strong>{{ money($payment->invoice_amount) }}</strong></td>
        </tr>
        @endif
    </table>
    @endif
</div>
@endif

@if($payment->dn_number || $payment->po_number)
<div class="section">
    <div class="section-title">Reference Details</div>
    <table class="info-table">
        @if($payment->dn_number)
        <tr><td class="label">DN Number</td><td class="value">{{ $payment->dn_number }}</td></tr>
        @endif
        @if($payment->po_number)
        <tr><td class="label">PO / Work Order No.</td><td class="value">{{ $payment->po_number }}</td></tr>
        @endif
    </table>
</div>
@endif

{{-- Amount Box --}}
<div class="amount-box">
    <div class="amount-label">Final Payment</div>
    <div class="amount-value">Rs. {{ money($payment->amount_to_release) }}</div>
    @if($payment->invoice_amount)
        @php $balance = round($payment->invoice_amount - $payment->amount_to_release, 2); @endphp
        <div class="amount-secondary">
            Invoice amount: Rs. {{ money($payment->invoice_amount) }}
            @if($balance > 0) &nbsp;|&nbsp; Balance: Rs. {{ money($balance) }}
            @elseif($balance < 0) &nbsp;|&nbsp; Paid over invoice: Rs. {{ money(abs($balance)) }}
            @endif
        </div>
    @elseif($payment->amount_due != $payment->amount_to_release)
        <div class="amount-secondary">Total due: Rs. {{ money($payment->amount_due) }}</div>
    @endif
</div>

{{-- Transaction Reference --}}
<div class="section">
    <div class="section-title">Transaction Reference</div>

    @if($payment->utr_number)
    <div class="utr-box">
        <div class="utr-label">UTR / Reference Number</div>
        <div class="utr-value">{{ $payment->utr_number }}</div>
    </div>

    <hr class="divider">
    @endif

    <table class="info-table">
        <tr>
            <td class="label">Requested By</td>
            <td class="value">{{ $payment->requestedBy?->name }}</td>
        </tr>
        <tr>
            <td class="label">Approved By</td>
            <td class="value">{{ $payment->approvedBy?->name }} &nbsp;|&nbsp; {{ $payment->approved_at?->format('d M Y') }}</td>
        </tr>
        <tr>
            <td class="label">Paid By</td>
            <td class="value">{{ $payment->paidBy?->name }}</td>
        </tr>
    </table>
</div>

{{-- Narration --}}
@if($payment->description || $payment->remarks || $payment->additional_info)
<div class="section">
    <div class="section-title">Narration / Remarks</div>
    <div class="narration-box">
        @if($payment->description){{ $payment->description }}@endif
        @if($payment->description && $payment->remarks)<br>@endif
        @if($payment->remarks){{ $payment->remarks }}@endif
        @if($payment->additional_info)@if($payment->description || $payment->remarks)<br>@endif{{ $payment->additional_info }}@endif
    </div>
</div>
@endif

{{-- Footer --}}
<div class="footer">
    <div class="footer-left">
        <div class="footer-note">
            This is a computer-generated payment advice.<br>
            InovizIdeas Pvt Ltd &nbsp;|&nbsp; {{ now()->format('d M Y') }}
        </div>
    </div>
    <div class="footer-right">
        <div class="sign-line"></div>
        <div class="sign-label">Authorized Signatory</div>
    </div>
</div>

</body>
</html>
