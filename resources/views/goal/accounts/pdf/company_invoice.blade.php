<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: dejavusans, sans-serif; color: #0f172a; font-size: 11pt; }
        h1 { font-size: 18pt; color: #0b1f3a; margin: 0 0 6px; }
        .muted { color: #64748b; font-size: 9pt; }
        .box { border: 1px solid #cbd5e1; padding: 12px; margin-top: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; color: #0b1f3a; }
        .right { text-align: right; }
        .totals td { font-weight: bold; }
        .header-row td { border: none; vertical-align: top; padding: 0 0 10px; }
    </style>
</head>
<body>
@php
    $inr = fn ($n) => '₹ '.number_format((float) $n, 2);
@endphp
<table class="header-row">
    <tr>
        <td>
            <h1>{{ $company?->name ?: 'Goal Corporation' }}</h1>
            <div class="muted">
                @if($company?->gstin) GSTIN: {{ $company->gstin }}<br>@endif
                @if($company?->email) {{ $company->email }}<br>@endif
                @if($company?->mobile) {{ $company->mobile }}@endif
            </div>
        </td>
        <td class="right">
            <h1>TAX INVOICE</h1>
            <div><strong>Invoice No:</strong> {{ $item->company_invoice_number ?: ('DRAFT-'.$item->id) }}</div>
            <div><strong>Date:</strong> {{ optional($item->company_invoice_date)->format('d M Y') ?: now()->format('d M Y') }}</div>
        </td>
    </tr>
</table>

<div class="box">
    <strong>Bill To (Bank / Lender)</strong><br>
    {{ $case?->lender_name ?: '—' }}<br>
    Case: {{ $case?->case_no ?: '—' }} · Customer: {{ $case?->customer_name ?: '—' }}<br>
    Product: {{ $case?->product ?: '—' }} · Branch: {{ $case?->orgUnit?->name ?: '—' }}
</div>

<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Description</th>
            <th class="right">Amount</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>1</td>
            <td>
                Pay-in / processing fee on disbursement
                @if($disb?->amount)
                    (Disbursed {{ $inr($disb->amount) }}
                    @if($item->payin_pct_verified !== null)
                        × {{ rtrim(rtrim(number_format((float) $item->payin_pct_verified, 4), '0'), '.') }}%
                    @endif)
                @endif
            </td>
            <td class="right">{{ $inr($item->invoice_taxable_amount ?? 0) }}</td>
        </tr>
        <tr>
            <td>2</td>
            <td>GST @ {{ rtrim(rtrim(number_format((float) ($item->gst_pct ?? 0), 4), '0'), '.') }}%</td>
            <td class="right">{{ $inr($item->gst_amount ?? 0) }}</td>
        </tr>
        <tr class="totals">
            <td colspan="2" class="right">Invoice Total</td>
            <td class="right">{{ $inr($item->invoice_total_amount ?? 0) }}</td>
        </tr>
    </tbody>
</table>

<p class="muted" style="margin-top:18px">
    Bank invoice ref: {{ $item->bank_invoice_number ?: '—' }}
    @if($item->bank_invoice_date)
        · dated {{ $item->bank_invoice_date->format('d M Y') }}
    @endif
    · Disbursement: {{ optional($disb?->disbursed_on)->format('d M Y') ?: '—' }}
    · Bank ref: {{ $disb?->bank_reference ?: '—' }}
</p>
</body>
</html>
