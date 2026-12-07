@extends('layouts.app')

@push('styles')
@include('goal.partials.pd_hub_styles')
<style>
.acc-inv{
    --acc:#009B80;--acc-dark:#007F68;--acc-soft:#ecfdf5;--navy:#0b1f3a;--border:#e2e8f0;--muted:#64748b;--text:#0f172a;
    background:#F5F8FC;min-height:100%;padding-bottom:2rem
}
.acc-inv .breadcrumb-acc{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0 0 10px;padding:0;list-style:none;font-size:.78rem;color:#64748b}
.acc-inv .breadcrumb-acc a{color:var(--acc);text-decoration:none;font-weight:600}
.acc-inv .breadcrumb-acc .sep{opacity:.45}
.acc-inv .pd-hero{margin-bottom:1rem;align-items:flex-start}
.acc-inv .pd-title{font-size:1.45rem;color:var(--navy)}
.acc-inv .pd-sub{color:var(--muted);max-width:42rem}
.acc-inv .pd-hero-actions{display:flex;flex-wrap:wrap;gap:8px}
.acc-inv .pd-hero-actions .pd-link-btn{border-radius:10px;height:40px;padding:0 16px}
.acc-inv .pd-hero-actions .pd-link-btn.primary{background:var(--acc);border-color:var(--acc);color:#fff}
.acc-inv .pd-hero-actions .pd-link-btn.primary:hover{background:var(--acc-dark);color:#fff}

.acc-inv .case-ribbon{
    display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:2px 0;
    background:#fff;border:1px solid var(--border);border-radius:16px;padding:12px 6px;margin-bottom:14px;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 10px 24px rgba(148,163,184,.1)
}
.acc-inv .case-ribbon .rb-item{
    min-width:0;padding:8px 12px;
    display:flex;align-items:flex-start;gap:10px
}
.acc-inv .case-ribbon .rb-text{min-width:0}
.acc-inv .case-ribbon .rb-ico{
    width:36px;height:36px;border-radius:10px;flex:0 0 auto;
    display:inline-flex;align-items:center;justify-content:center;font-size:1rem
}
.acc-inv .case-ribbon .rb-ico.is-green{background:#dcfce7;color:#15803d}
.acc-inv .case-ribbon .rb-ico.is-blue{background:#dbeafe;color:#1d4ed8}
.acc-inv .case-ribbon .rb-label{
    font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b;
    line-height:1.3
}
.acc-inv .case-ribbon .rb-value{
    font-size:.9rem;font-weight:750;color:var(--navy);margin-top:2px;line-height:1.3;
    overflow-wrap:anywhere
}
.acc-inv .case-ribbon .rb-value.is-nowrap{white-space:nowrap;overflow-wrap:normal}
.acc-inv .status-pill{
    display:inline-flex;align-items:center;gap:4px;min-height:24px;padding:3px 10px;border-radius:999px;
    font-size:.68rem;font-weight:700;margin:2px 4px 2px 0;white-space:nowrap;max-width:100%
}
.acc-inv .status-pill.warn{background:#ffedd5;color:#c2410c}
.acc-inv .status-pill.ok{background:#dcfce7;color:#166534}
.acc-inv .status-pill.info{background:#e0f2fe;color:#0369a1}

.acc-inv .stepper{
    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;position:relative;
    background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 12px 16px;margin-bottom:14px;
    box-shadow:0 1px 2px rgba(15,23,42,.04)
}
.acc-inv .stepper::before{
    content:"";position:absolute;left:12%;right:12%;top:36px;height:2px;background:#e2e8f0;z-index:0
}
.acc-inv .st-item{position:relative;z-index:1;text-align:center;padding:0 6px}
.acc-inv .st-dot{
    width:40px;height:40px;border-radius:50%;margin:0 auto 8px;
    display:flex;align-items:center;justify-content:center;
    border:2px solid #cbd5e1;background:#fff;color:#94a3b8;font-weight:800;font-size:.95rem
}
.acc-inv .st-item.is-done .st-dot{background:var(--acc);border-color:var(--acc);color:#fff}
.acc-inv .st-item.is-active .st-dot{background:var(--acc);border-color:var(--acc);color:#fff;box-shadow:0 0 0 4px #d1fae5}
.acc-inv .st-label{font-size:.8rem;font-weight:700;color:#94a3b8;line-height:1.25;overflow-wrap:break-word}
.acc-inv .st-item.is-active .st-label,.acc-inv .st-item.is-done .st-label{color:var(--navy)}

.acc-inv .acc-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(300px,.9fr);gap:14px;align-items:start}
.acc-inv .acc-side{position:sticky;top:76px;display:flex;flex-direction:column;gap:12px}
.acc-inv .sec-card{
    background:#fff;border:1px solid var(--border);border-radius:16px;overflow:hidden;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 8px 20px rgba(148,163,184,.1)
}
.acc-inv .sec-head{padding:1rem 1.15rem .35rem}
.acc-inv .sec-head h5{margin:0;font-size:1.05rem;font-weight:800;color:var(--navy)}
.acc-inv .sec-body{padding:.5rem 1.15rem 1.15rem}
.acc-inv .form-label{font-size:.78rem;font-weight:700;color:#334155;margin-bottom:.35rem}
.acc-inv .req{color:#dc2626}
.acc-inv .form-control,.acc-inv .form-select{
    border-radius:10px;border-color:#dbe3f0;min-height:42px;font-size:.9rem
}
.acc-inv .form-control:focus,.acc-inv .form-select:focus{
    border-color:#99f6e4;box-shadow:0 0 0 .2rem rgba(0,155,128,.15)
}
.acc-inv .form-control[readonly]{background:#f8fafc;color:#475569}
.acc-inv .input-suffix{position:relative}
.acc-inv .input-suffix .form-control{padding-right:2.2rem}
.acc-inv .input-suffix .sfx{
    position:absolute;right:12px;top:50%;transform:translateY(-50%);
    color:#64748b;font-weight:700;font-size:.85rem;pointer-events:none
}
.acc-inv .total-bar{
    display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
    background:#ecfdf5;border:1px solid #bbf7d0;border-radius:12px;padding:14px 16px;margin:4px 0 14px
}
.acc-inv .total-bar .k{font-size:.9rem;font-weight:700;color:#166534}
.acc-inv .total-bar .v{font-size:1.25rem;font-weight:800;color:#15803d}
.acc-inv .upload-box{
    border:1.5px dashed #cbd5e1;border-radius:12px;padding:22px 16px;text-align:center;background:#fafbfc;cursor:pointer;transition:.15s
}
.acc-inv .upload-box:hover,.acc-inv .upload-box.is-drag{border-color:var(--acc);background:var(--acc-soft)}
.acc-inv .upload-box .cloud{font-size:1.8rem;color:var(--acc)}
.acc-inv .upload-box .u-title{font-weight:700;color:var(--navy);margin-top:6px}
.acc-inv .upload-box .u-sub{font-size:.78rem;color:var(--muted)}
.acc-inv .form-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;padding-top:6px}
.acc-inv .btn-acc{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:700;border-radius:10px;padding:.55rem 1.1rem}
.acc-inv .btn-acc:hover{background:var(--acc-dark);border-color:var(--acc-dark);color:#fff}
.acc-inv .btn-outline-acc{border:1px solid #cbd5e1;background:#fff;color:#334155;font-weight:700;border-radius:10px;padding:.55rem 1.1rem}
.acc-inv .btn-outline-acc:hover{border-color:var(--acc);color:var(--acc-dark);background:var(--acc-soft)}

.acc-inv .snap-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f1f5f9}
.acc-inv .snap-row:last-child{border-bottom:0}
.acc-inv .snap-row .k{color:var(--muted);font-size:.84rem;font-weight:600}
.acc-inv .snap-row .v{color:var(--navy);font-weight:750;text-align:right}
.acc-inv .snap-row.is-total .v{color:#15803d;font-size:1.05rem}

.acc-inv .prog-list{list-style:none;margin:0;padding:0}
.acc-inv .prog-list li{display:flex;gap:12px;padding:0 0 16px;position:relative}
.acc-inv .prog-list li:last-child{padding-bottom:0}
.acc-inv .prog-list li:not(:last-child)::before{
    content:"";position:absolute;left:11px;top:24px;bottom:0;width:2px;background:#e2e8f0
}
.acc-inv .prog-dot{
    width:24px;height:24px;border-radius:50%;flex:0 0 auto;margin-top:1px;
    border:2px solid #cbd5e1;background:#fff;display:flex;align-items:center;justify-content:center;
    font-size:.7rem;color:#94a3b8;position:relative;z-index:1
}
.acc-inv .prog-list li.is-done .prog-dot{background:var(--acc);border-color:var(--acc);color:#fff}
.acc-inv .prog-list li.is-active .prog-dot{border-color:var(--acc);color:var(--acc);box-shadow:0 0 0 3px #d1fae5}
.acc-inv .prog-title{font-size:.86rem;font-weight:750;color:var(--navy)}
.acc-inv .prog-meta{font-size:.75rem;color:var(--muted)}
.acc-inv .prog-list li.is-pending .prog-title{color:#94a3b8}

.acc-inv .next-box{
    background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:14px 14px 12px
}
.acc-inv .next-box .t{font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#1d4ed8;margin-bottom:4px}
.acc-inv .next-box .b{font-size:.84rem;color:#1e3a8a;line-height:1.45;font-weight:600}
.acc-inv .bank-ref{
    display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
    background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:12px 14px;margin-bottom:14px
}
.acc-inv .bank-ref .br-k{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
.acc-inv .bank-ref .br-v{font-size:.9rem;font-weight:750;color:var(--navy)}
.acc-inv .sec-title-row{display:flex;align-items:center;gap:10px;margin-bottom:.35rem}
.acc-inv .sec-num{
    width:28px;height:28px;border-radius:50%;background:var(--acc);color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:.85rem;flex:0 0 auto
}
.acc-inv .sub-label{font-size:.78rem;font-weight:800;color:var(--navy);margin:14px 0 8px;text-transform:uppercase;letter-spacing:.03em}
.acc-inv .readonly-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 14px;margin-bottom:8px}
.acc-inv .readonly-grid .rk{font-size:.72rem;color:var(--muted);font-weight:600}
.acc-inv .readonly-grid .rv{font-size:.9rem;font-weight:750;color:var(--navy)}
.acc-inv .inv-preview{padding:14px}
.acc-inv .inv-preview .ip-head{display:flex;justify-content:space-between;gap:8px;align-items:flex-start;margin-bottom:12px}
.acc-inv .inv-preview .ip-brand{font-size:.78rem;font-weight:800;color:var(--acc);letter-spacing:.02em}
.acc-inv .inv-preview .ip-title{font-size:1rem;font-weight:800;color:var(--navy)}
.acc-inv .inv-preview .ip-meta{font-size:.75rem;color:var(--muted)}
.acc-inv .inv-preview{overflow-x:auto}
.acc-inv .inv-preview table{width:100%;border-collapse:collapse;margin:10px 0;min-width:240px}
.acc-inv .inv-preview th,.acc-inv .inv-preview td{padding:7px 0;border-bottom:1px solid #eef2f7;font-size:.8rem}
.acc-inv .inv-preview th{color:var(--muted);font-weight:700;text-align:left}
.acc-inv .inv-preview .amt{text-align:right;font-weight:700;color:var(--navy)}
.acc-inv .inv-preview .ip-total{display:flex;justify-content:space-between;align-items:center;margin-top:8px;padding-top:8px;border-top:2px solid #e2e8f0}
.acc-inv .inv-preview .ip-total .v{font-size:1.05rem;font-weight:800;color:#15803d}
.acc-inv .input-with-btn{display:flex;gap:8px;align-items:center}
.acc-inv .input-with-btn .form-control{flex:1}
.acc-inv .btn-icon{
    width:42px;height:42px;border-radius:10px;border:1px solid #dbe3f0;background:#fff;color:var(--acc);
    display:inline-flex;align-items:center;justify-content:center
}
.acc-inv .btn-icon:hover{background:var(--acc-soft);border-color:#99f6e4}
.acc-inv .co-actions{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding-top:8px}
.acc-inv .co-actions .right{display:flex;gap:8px;flex-wrap:wrap}

.acc-inv .table-ws th{font-size:.7rem;text-transform:uppercase;letter-spacing:.03em;color:#64748b}
.acc-inv .calc-mini{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px}
.acc-inv .dd{position:relative}
.acc-inv .dd-menu{
    display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:220px;z-index:20;
    background:#fff;border:1px solid var(--border);border-radius:12px;padding:6px;
    box-shadow:0 12px 28px rgba(15,23,42,.14)
}
.acc-inv .dd.open .dd-menu{display:block}
.acc-inv .dd-menu a{
    display:flex;align-items:center;gap:8px;padding:9px 10px;border-radius:8px;
    font-size:.8rem;font-weight:650;color:#334155;text-decoration:none
}
.acc-inv .dd-menu a:hover{background:var(--acc-soft);color:var(--acc-dark)}
.acc-inv .dd-menu .off{padding:9px 10px;font-size:.78rem;color:#94a3b8}

@media (max-width:991.98px){
    .acc-inv .acc-grid{grid-template-columns:1fr}
    .acc-inv .acc-side{position:static}
    .acc-inv .stepper{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 10px;padding:16px 12px}
    .acc-inv .stepper::before{display:none}
    .acc-inv .pd-title{font-size:1.25rem}
    .acc-inv .pd-hero-actions{width:100%}
    .acc-inv .pd-hero-actions .pd-link-btn{flex:1 1 auto;justify-content:center}
}
@media (max-width:767.98px){
    .acc-inv.container-fluid{padding-left:.85rem!important;padding-right:.85rem!important}
    .acc-inv .case-ribbon{padding:8px}
    .acc-inv .readonly-grid{grid-template-columns:1fr}
    .acc-inv .stepper{grid-template-columns:1fr 1fr}
    .acc-inv .form-actions,
    .acc-inv .co-actions,
    .acc-inv .co-actions .right{justify-content:stretch;width:100%}
    .acc-inv .form-actions .btn,
    .acc-inv .co-actions .btn,
    .acc-inv .pd-hero-actions .pd-link-btn,
    .acc-inv .pd-hero-actions .dd,
    .acc-inv .pd-hero-actions .dd .pd-link-btn{width:100%}
    .acc-inv .bank-ref{align-items:flex-start}
}
@media (max-width:479.98px){
    .acc-inv .case-ribbon{grid-template-columns:1fr}
    .acc-inv .stepper{grid-template-columns:1fr}
    .acc-inv .st-item{display:flex;align-items:center;gap:10px;text-align:left;padding:4px 6px}
    .acc-inv .st-dot{margin:0}
}
</style>
@endpush

@section('content')
@php
    $case = $item->loanCase;
    $disb = $item->disbursement;
    $payout = $item->payout;
    $inr = fn ($n) => '₹ '.number_format((float) $n, 2);
    $customerName = $case?->customer_name ?: '—';
    $loanAmount = (float) ($invoiceLoanAmount ?? 0);
    $defaultPayin = old('payin_pct', $item->payin_pct_verified ?? ($commercial['payin_pct'] ?? '2.50'));
    $defaultGst = old('gst_pct', $item->gst_pct ?? \App\Services\Goal\GoalAccountsWorkspaceService::DEFAULT_GST_PCT);
    $activeKey = collect($steps)->firstWhere('state', 'active')['key'] ?? 'done';
    $payinLabel = $item->payin_status === 'Completed' ? 'Pay-in Completed' : ($item->payin_status === 'Partial' ? 'Pay-in Partial' : 'Pay-in Pending');
    $payoutLabel = match ($item->displayPayoutStatus()) {
        'Completed' => 'Payout Completed',
        'Processing' => 'Payout Processing',
        default => 'Payout Pending',
    };
    $bmRequestLabel = match (true) {
        ! $item->payinCompleted() => null,
        $item->payoutRequestReleased() => 'Payout Released',
        $item->payout_request_status === 'Requested' => 'BM Requested',
        default => 'Awaiting BM Request',
    };
    $wsMeta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
    $companyRemarks = old('remarks', $wsMeta['company_invoice_remarks'] ?? (
        'Pay-in invoice for '.($case?->product ?: 'loan').' case '.($case?->case_no ?: '').' — customer '.($case?->customer_name ?: '').'.'
    ));
    $companyInvoiceNo = old('company_invoice_number', $suggestedCompanyInvoiceNo ?? $item->company_invoice_number);
    $showCompanyStep = $item->bankInvoiceReceived() && in_array($activeKey, ['company', 'payin', 'payout', 'done'], true);
    // Case Snapshot = BM / Branch MIS commercial terms (not accountant bank-invoice form).
    $bmPayinPct = $commercial['payin_pct'] ?? null;
    $bmPayinAmt = $commercial['payin_amt'] ?? null;
    if ($bmPayinAmt === null && $bmPayinPct !== null && $disb?->amount !== null) {
        $bmPayinAmt = round((float) $disb->amount * ((float) $bmPayinPct / 100), 2);
    }
    $fmtPct = function ($n) {
        if ($n === null || $n === '') return '—';
        return rtrim(rtrim(number_format((float) $n, 2), '0'), '.').'%';
    };
@endphp

<div class="acc-inv container-fluid px-3 px-lg-4 pt-3">
    <ol class="breadcrumb-acc">
        <li><a href="{{ url('/') }}">Home</a></li>
        <li class="sep">›</li>
        <li><a href="{{ route('goal.accounts.index') }}">Accounts Queue</a></li>
        <li class="sep">›</li>
        <li>{{ $case?->case_no ?: 'Case' }}</li>
    </ol>

    <div class="pd-hero d-flex flex-wrap justify-content-between gap-3">
        <div>
            <h1 class="pd-title mb-1">Accounts Queue – Invoice Processing</h1>
            <p class="pd-sub mb-0">Enter bank invoice details, prepare company invoice, track pay-in and payout.</p>
        </div>
        <div class="pd-hero-actions">
            <a href="{{ route('goal.accounts.index') }}" class="pd-link-btn"><i class="bi bi-arrow-left"></i> Back to Queue</a>
            <div class="dd" id="accDownloadDd">
                <button type="button" class="pd-link-btn" id="accDownloadBtn">
                    <i class="bi bi-download"></i> Download Case <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
                </button>
                <div class="dd-menu">
                    @if($item->bank_invoice_path)
                        <a href="{{ route('goal.accounts.documents.bank-invoice', $item) }}" target="_blank"><i class="bi bi-file-earmark"></i> Bank Invoice</a>
                    @endif
                    @if($item->company_invoice_path || $item->bankInvoiceReceived())
                        <a href="{{ route('goal.accounts.company-invoice.pdf', $item) }}" target="_blank"><i class="bi bi-file-earmark-pdf"></i> Company Invoice PDF</a>
                    @endif
                    @if(!$item->bank_invoice_path && !$item->company_invoice_path)
                        <div class="off">No documents yet</div>
                    @endif
                </div>
            </div>
            <button type="button" class="pd-link-btn primary" data-bs-toggle="modal" data-bs-target="#modalAddNote"><i class="bi bi-plus-lg"></i> Add Note</button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Case strip --}}
    <div class="case-ribbon">
        <div class="rb-item">
            <span class="rb-ico is-green"><i class="bi bi-stack"></i></span>
            <div class="rb-text">
                <div class="rb-label">Case Reference</div>
                <div class="rb-value is-nowrap">{{ $case?->case_no ?: '—' }}</div>
            </div>
        </div>
        <div class="rb-item">
            <span class="rb-ico is-blue"><i class="bi bi-person"></i></span>
            <div class="rb-text">
                <div class="rb-label">Customer</div>
                <div class="rb-value">{{ $customerName }}</div>
            </div>
        </div>
        <div class="rb-item">
            <span class="rb-ico is-blue"><i class="bi bi-file-earmark-text"></i></span>
            <div class="rb-text">
                <div class="rb-label">Product</div>
                <div class="rb-value">{{ $case?->product ?: '—' }}</div>
            </div>
        </div>
        <div class="rb-item">
            <span class="rb-ico is-blue"><i class="bi bi-currency-rupee"></i></span>
            <div class="rb-text">
                <div class="rb-label">Loan Amount</div>
                <div class="rb-value is-nowrap">{{ $loanAmount > 0 ? $inr($loanAmount) : '—' }}</div>
            </div>
        </div>
        <div class="rb-item">
            <span class="rb-ico is-blue"><i class="bi bi-building"></i></span>
            <div class="rb-text">
                <div class="rb-label">Branch</div>
                <div class="rb-value">{{ $case?->orgUnit?->name ?: '—' }}</div>
            </div>
        </div>
        <div class="rb-item is-status">
            <div class="rb-text">
                <div class="rb-label">Accounts Status</div>
                <div class="rb-value">
                    <span class="status-pill {{ $item->payin_status === 'Completed' ? 'ok' : 'warn' }}">{{ $payinLabel }}</span>
                    @if($bmRequestLabel)
                        <span class="status-pill {{ $item->payoutRequestReleased() ? 'ok' : 'warn' }}">{{ $bmRequestLabel }}</span>
                    @endif
                    <span class="status-pill {{ $item->displayPayoutStatus() === 'Completed' ? 'ok' : 'warn' }}">{{ $payoutLabel }}</span>
                </div>
            </div>
        </div>
    </div>

    @if($item->payinCompleted() && $item->payoutRequestAwaitingBm())
        <div class="alert alert-success border-0 mb-3" style="background:#ecfdf5;color:#065f46">
            <strong>Pay-in receipt recorded.</strong>
            Branch Manager has been notified. Payout stays on hold until BM raises a payout request and Accounts releases it.
            @if($case)
                <a href="{{ route('goal.cases.show', $case) }}#bm-payout-request" class="ms-1">Open loan case</a>
            @endif
        </div>
    @elseif($item->payout_request_status === 'Requested')
        <div class="alert alert-warning border-0 mb-3">
            <strong>BM payout request received.</strong>
            Review referral details in Step 4, then release payout to branch.
        </div>
    @endif

    {{-- Horizontal stepper --}}
    <div class="stepper" aria-label="Invoice processing steps">
        @foreach($steps as $i => $step)
            <div class="st-item {{ $step['state'] === 'done' ? 'is-done' : ($step['state'] === 'active' ? 'is-active' : '') }}">
                <div class="st-dot">
                    @if($step['state'] === 'done')
                        <i class="bi bi-check-lg"></i>
                    @else
                        {{ $i + 1 }}
                    @endif
                </div>
                <div class="st-label">{{ $step['label'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="acc-grid">
        <div class="acc-main">
            {{-- STEP 1 Bank Invoice --}}
            <section class="sec-card mb-3" id="step-bank" @if($activeKey !== 'bank' && $item->bankInvoiceReceived()) style="display:none" @endif>
                <div class="sec-head"><h5>1. Enter Bank Invoice Details</h5></div>
                <div class="sec-body">
                    <form method="POST" action="{{ route('goal.accounts.bank-invoice', $item) }}" enctype="multipart/form-data" id="formBankInvoice">
                        @csrf
                        <input type="hidden" name="mode" id="bankMode" value="continue">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="bank_invoice_number">Bank Invoice No. <span class="req">*</span></label>
                                <input type="text" name="bank_invoice_number" id="bank_invoice_number" class="form-control" required maxlength="100"
                                       value="{{ old('bank_invoice_number', $item->bank_invoice_number) }}" placeholder="BNK/INV/2026/0487">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="bank_invoice_date">Invoice Date <span class="req">*</span></label>
                                <input type="date" name="bank_invoice_date" id="bank_invoice_date" class="form-control" required
                                       value="{{ old('bank_invoice_date', optional($item->bank_invoice_date)->format('Y-m-d') ?: now()->toDateString()) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Customer Name <span class="req">*</span></label>
                                <input type="text" class="form-control" value="{{ $customerName }}" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="bankLoanAmount">Loan Amount <span class="req">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="loan_amount" id="bankLoanAmount" class="form-control" required
                                       value="{{ old('loan_amount', $loanAmount > 0 ? number_format($loanAmount, 2, '.', '') : '') }}"
                                       placeholder="Loan amount from bank invoice">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="bankPayinPct">Pay-in % <span class="req">*</span></label>
                                <div class="input-suffix">
                                    <input type="number" step="0.01" min="0" max="100" name="payin_pct" id="bankPayinPct" class="form-control" required
                                           value="{{ $defaultPayin }}">
                                    <span class="sfx">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pay-in Amount</label>
                                <input type="text" class="form-control" id="bankPayinAmt" readonly value="—">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="bankGstPct">GST % <span class="req">*</span></label>
                                <div class="input-suffix">
                                    <input type="number" step="0.01" min="0" max="100" name="gst_pct" id="bankGstPct" class="form-control" required
                                           value="{{ $defaultGst }}">
                                    <span class="sfx">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">GST Amount</label>
                                <input type="text" class="form-control" id="bankGstAmt" readonly value="—">
                            </div>
                            <div class="col-12">
                                <div class="total-bar">
                                    <span class="k">Total Invoice Amount</span>
                                    <span class="v" id="bankTotal">—</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="remarks">Invoice Description / Bank Message (Optional)</label>
                                <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Optional notes from the bank invoice">{{ old('remarks', $item->remarks) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Bank Invoice File (Optional)</label>
                                <div class="upload-box" id="bankUploadBox">
                                    <div class="cloud"><i class="bi bi-cloud-arrow-up"></i></div>
                                    <div class="u-title">Click to upload or drag & drop</div>
                                    <div class="u-sub">PDF, Excel or Image (Max 10 MB)</div>
                                    <div class="u-sub mt-1" id="bankFileName">
                                        @if($item->bank_invoice_path)
                                            Current file on record —
                                            <a href="{{ route('goal.accounts.documents.bank-invoice', $item) }}" target="_blank">preview</a>
                                        @endif
                                    </div>
                                    <input type="file" name="bank_invoice" id="bank_invoice" class="d-none" accept=".pdf,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp">
                                </div>
                            </div>
                            <div class="col-12 form-actions">
                                <button type="button" class="btn btn-outline-acc" id="btnBankDraft">Save as Draft</button>
                                <button type="button" class="btn btn-acc" id="btnBankContinue">Save &amp; Continue →</button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>

            {{-- STEP 2 Company Invoice --}}
            <section class="sec-card mb-3" id="step-company" @if(!$item->bankInvoiceReceived() || $activeKey === 'bank') style="display:none" @endif>
                <div class="sec-head">
                    <div class="sec-title-row">
                        <span class="sec-num">2</span>
                        <h5 class="mb-0">Prepare Company Invoice</h5>
                    </div>
                </div>
                <div class="sec-body">
                    @if(!$item->bankInvoiceReceived())
                        <div class="alert alert-light border mb-0">Save & Continue on bank invoice to unlock this step.</div>
                    @else
                        <div class="bank-ref">
                            <div class="d-flex flex-wrap gap-4">
                                <div>
                                    <div class="br-k">Bank Invoice No.</div>
                                    <div class="br-v">{{ $item->bank_invoice_number ?: '—' }}</div>
                                </div>
                                <div>
                                    <div class="br-k">Date</div>
                                    <div class="br-v">{{ optional($item->bank_invoice_date)->format('d M Y') ?: '—' }}</div>
                                </div>
                                <div>
                                    <div class="br-k">Total</div>
                                    <div class="br-v">{{ $item->invoice_total_amount !== null ? $inr($item->invoice_total_amount) : '—' }}</div>
                                </div>
                            </div>
                            @if($item->bank_invoice_path)
                                <a href="{{ route('goal.accounts.documents.bank-invoice', $item) }}" target="_blank" class="btn btn-sm btn-outline-acc">
                                    <i class="bi bi-eye me-1"></i> View Bank Invoice
                                </a>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('goal.accounts.company-invoice.prepare', $item) }}" enctype="multipart/form-data" id="formCompanyInvoice">
                            @csrf
                            <input type="hidden" name="mode" id="companyMode" value="draft">

                            <div class="sub-label">Customer &amp; Loan Details</div>
                            <div class="readonly-grid">
                                <div><div class="rk">Customer Name</div><div class="rv">{{ $customerName }}</div></div>
                                <div><div class="rk">Product</div><div class="rv">{{ $case?->product ?: '—' }}</div></div>
                                <div><div class="rk">Loan Amount</div><div class="rv">{{ $loanAmount > 0 ? $inr($loanAmount) : '—' }}</div></div>
                                <div><div class="rk">Branch</div><div class="rv">{{ $case?->orgUnit?->name ?: '—' }}</div></div>
                            </div>

                            <div class="sub-label">Company Invoice Details</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="company_invoice_number">Company Invoice No. <span class="req">*</span></label>
                                    <div class="input-with-btn">
                                        <input type="text" name="company_invoice_number" id="company_invoice_number" class="form-control" required maxlength="100"
                                               value="{{ $companyInvoiceNo }}">
                                        <button type="button" class="btn-icon" id="btnRefreshInvoiceNo" title="Generate number">
                                            <i class="bi bi-arrow-clockwise"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="company_invoice_date">Invoice Date <span class="req">*</span></label>
                                    <input type="date" name="company_invoice_date" id="company_invoice_date" class="form-control" required
                                           value="{{ old('company_invoice_date', optional($item->company_invoice_date)->format('Y-m-d') ?: now()->toDateString()) }}">
                                </div>
                            </div>

                            <div class="sub-label">Invoice Amount Details</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Pay-in %</label>
                                    <div class="input-suffix">
                                        <input type="text" class="form-control" readonly value="{{ $item->payin_pct_verified !== null ? rtrim(rtrim(number_format((float)$item->payin_pct_verified, 2), '0'), '.') : '—' }}">
                                        <span class="sfx">%</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Pay-in Amount</label>
                                    <input type="text" class="form-control" readonly value="{{ $item->invoice_taxable_amount !== null ? $inr($item->invoice_taxable_amount) : '—' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">GST %</label>
                                    <div class="input-suffix">
                                        <input type="text" class="form-control" readonly value="{{ $item->gst_pct !== null ? rtrim(rtrim(number_format((float)$item->gst_pct, 2), '0'), '.') : '—' }}">
                                        <span class="sfx">%</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">GST Amount</label>
                                    <input type="text" class="form-control" readonly value="{{ $item->gst_amount !== null ? $inr($item->gst_amount) : '—' }}">
                                </div>
                                <div class="col-12">
                                    <div class="total-bar">
                                        <span class="k">Total Company Invoice Amount</span>
                                        <span class="v">{{ $item->invoice_total_amount !== null ? $inr($item->invoice_total_amount) : '—' }}</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="company_remarks">Invoice Description / Remarks</label>
                                    <textarea name="remarks" id="company_remarks" class="form-control" rows="3">{{ $companyRemarks }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Attachments</label>
                                    <div class="upload-box" id="companyUploadBox">
                                        <div class="cloud"><i class="bi bi-cloud-arrow-up"></i></div>
                                        <div class="u-title">Click to upload or drag &amp; drop</div>
                                        <div class="u-sub">PDF, Excel or Image (Max 10 MB)</div>
                                        <div class="u-sub mt-1" id="companyFileName">
                                            @if(!empty($wsMeta['company_attachment_path']))
                                                {{ $wsMeta['company_attachment_name'] ?? 'Attachment on file' }} —
                                                <a href="{{ route('goal.accounts.documents.company-attachment', $item) }}" target="_blank">open</a>
                                            @endif
                                        </div>
                                        <input type="file" name="attachment" id="company_attachment" class="d-none" accept=".pdf,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp">
                                    </div>
                                </div>
                            </div>

                            @if($item->companyInvoiceSent())
                                <div class="alert alert-success mt-3 mb-0">
                                    Sent to {{ $item->company_invoice_to ?: 'bank' }}
                                    on {{ optional($item->company_invoice_sent_at)->format('d M Y, h:i A') ?: '—' }}
                                    · Status: {{ $item->company_invoice_delivery_status ?: 'Sent' }}
                                </div>
                            @endif

                            <div class="co-actions mt-3">
                                <button type="button" class="btn btn-outline-acc" id="btnBackToBank"><i class="bi bi-arrow-left me-1"></i> Back to Bank Invoice</button>
                                <div class="right">
                                    <button type="button" class="btn btn-outline-acc" id="btnCompanyDraft">Save as Draft</button>
                                    <button type="button" class="btn btn-outline-acc" id="btnCompanyPreview">Preview Invoice</button>
                                    <button type="button" class="btn btn-acc" data-bs-toggle="modal" data-bs-target="#modalSendInvoice">
                                        {{ $item->companyInvoiceSent() ? 'Resend Invoice to Bank' : 'Send Invoice to Bank' }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            </section>

            {{-- STEP 3 Pay-in --}}
            <section class="sec-card mb-3" id="step-payin" @if($activeKey !== 'payin') style="{{ in_array($activeKey, ['bank','company'], true) ? 'display:none' : '' }}" @endif>
                <div class="sec-head"><h5>3. Record Pay-in (Bank Payment)</h5></div>
                <div class="sec-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><div class="calc-mini"><div class="small text-muted">Expected</div><div class="fw-bold">{{ $inr($payinSummary['expected']) }}</div></div></div>
                        <div class="col-md-4"><div class="calc-mini"><div class="small text-muted">Received</div><div class="fw-bold text-success">{{ $inr($payinSummary['received']) }}</div></div></div>
                        <div class="col-md-4"><div class="calc-mini"><div class="small text-muted">Outstanding</div><div class="fw-bold">{{ $inr($payinSummary['outstanding']) }}</div></div></div>
                    </div>
                    @if(($item->payinReceipts ?? collect())->count())
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-ws align-middle">
                                <thead><tr><th>#</th><th>Amount</th><th>Date</th><th>Reference</th><th>Mode</th></tr></thead>
                                <tbody>
                                @foreach($item->payinReceipts as $i => $r)
                                    <tr>
                                        <td>{{ $i+1 }}</td>
                                        <td>{{ $inr($r->amount) }}</td>
                                        <td>{{ optional($r->received_on)->format('d M Y') }}</td>
                                        <td>{{ $r->reference ?: '—' }}</td>
                                        <td>{{ $r->payment_mode ?: '—' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @if($canReceipt && $item->companyInvoiceSent() && $item->payin_status !== 'Completed')
                        <form method="POST" action="{{ route('goal.accounts.payin-receipts.store', $item) }}" enctype="multipart/form-data" id="formPayin" class="row g-3">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label">Received Amount <span class="req">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="payinAmount" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Payment Date <span class="req">*</span></label>
                                <input type="date" name="received_on" class="form-control" required value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Txn / Reference</label>
                                <input type="text" name="reference" class="form-control" maxlength="100">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Payment Mode</label>
                                <select name="payment_mode" class="form-select">
                                    <option value="">Select</option>
                                    @foreach(['NEFT','RTGS','IMPS','Cheque','UPI','Other'] as $mode)
                                        <option value="{{ $mode }}">{{ $mode }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Upload Receipt</label>
                                <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Remarks</label>
                                <input type="text" name="remarks" class="form-control" maxlength="2000">
                            </div>
                            <input type="hidden" name="mark_completed" id="payinMarkCompleted" value="0">
                            <div class="col-12 form-actions justify-content-start">
                                <button type="button" class="btn btn-acc" id="btnPayinSubmit">Record Pay-in →</button>
                            </div>
                        </form>
                    @elseif($item->payin_status === 'Completed')
                        <div class="alert alert-success mb-0">Pay-in completed.</div>
                    @elseif(!$item->companyInvoiceSent())
                        <div class="alert alert-light border mb-0">Send the company invoice to unlock pay-in.</div>
                    @elseif(!$canReceipt)
                        <div class="alert alert-warning mb-0">No permission to record pay-in.</div>
                    @endif
                </div>
            </section>

            {{-- STEP 4 Payout --}}
            <section class="sec-card mb-3" id="step-payout" @if($activeKey !== 'payout' && $activeKey !== 'done') style="display:none" @endif>
                <div class="sec-head"><h5>4. Process Payout</h5></div>
                <div class="sec-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3"><div class="calc-mini"><div class="small text-muted">Payout %</div><div class="fw-bold">{{ $commercial['payout_pct'] !== null ? $commercial['payout_pct'].'%' : '—' }}</div></div></div>
                        <div class="col-md-3"><div class="calc-mini"><div class="small text-muted">Expected</div><div class="fw-bold">{{ $inr($reconciliation['expected'] ?? 0) }}</div></div></div>
                        <div class="col-md-3"><div class="calc-mini"><div class="small text-muted">Paid</div><div class="fw-bold text-success">{{ $inr($reconciliation['received'] ?? 0) }}</div></div></div>
                        <div class="col-md-3"><div class="calc-mini"><div class="small text-muted">Outstanding</div><div class="fw-bold">{{ $inr($reconciliation['outstanding'] ?? 0) }}</div></div></div>
                    </div>

                    <div class="border rounded-3 p-3 mb-3" style="background:#f8fafc">
                        <div class="fw-bold mb-2" style="color:var(--navy)">BM Payout Request</div>
                        @if(!$item->payinCompleted())
                            <div class="small text-muted">Waiting for pay-in to complete. BM is notified only after pay-in is completed.</div>
                        @elseif($item->payoutRequestAwaitingBm())
                            <div class="alert alert-warning mb-0 py-2">
                                Pay-in completed. Waiting for Branch Manager to raise payout request on the loan case.
                                @if($case)
                                    <a href="{{ route('goal.cases.show', $case) }}#bm-payout-request" class="ms-1">Open case</a>
                                @endif
                            </div>
                        @elseif($item->payout_request_status === 'Requested')
                            <div class="row g-2 mb-2">
                                <div class="col-md-4"><div class="small text-muted">Requested</div><div class="fw-semibold">{{ optional($item->payout_requested_at)->format('d M Y, h:i A') ?: '—' }}</div></div>
                                <div class="col-md-4"><div class="small text-muted">By</div><div class="fw-semibold">{{ $item->payoutRequester?->name ?: 'BM' }}</div></div>
                                <div class="col-md-4"><div class="small text-muted">Referral</div>
                                    <div class="fw-semibold">
                                        @if($item->referral_pct !== null)
                                            {{ $item->referral_name ?: 'Referral' }} · {{ rtrim(rtrim(number_format((float)$item->referral_pct,2),'0'),'.') }}%
                                        @else
                                            None
                                        @endif
                                    </div>
                                </div>
                                @if($item->referral_note || $item->payout_request_note)
                                    <div class="col-12"><div class="small text-muted">Notes</div><div>{{ $item->payout_request_note ?: $item->referral_note }}</div></div>
                                @endif
                            </div>
                            @if($canApprove)
                                <button type="button" class="btn btn-sm btn-acc" data-bs-toggle="modal" data-bs-target="#modalReleasePayout">
                                    Review &amp; Release Payout to Branch
                                </button>
                            @else
                                <div class="small text-muted">Accounts approver permission required to release.</div>
                            @endif
                        @elseif($item->payoutRequestReleased())
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="status-pill ok">Released</span>
                                    <span class="small text-muted ms-1">
                                        {{ optional($item->payout_released_at)->format('d M Y, h:i A') }}
                                        @if($item->referral_pct !== null)
                                            · Referral {{ rtrim(rtrim(number_format((float)$item->referral_pct,2),'0'),'.') }}%
                                        @endif
                                    </span>
                                </div>
                                @if($item->isApproved())
                                    <span class="status-pill ok">Accounts Approved</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if(($payout?->receipts ?? collect())->count())
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-ws align-middle">
                                <thead><tr><th>#</th><th>Amount</th><th>Date</th><th>Reference</th><th>Mode</th></tr></thead>
                                <tbody>
                                @foreach($payout->receipts as $i => $r)
                                    <tr>
                                        <td>{{ $i+1 }}</td>
                                        <td>{{ $inr($r->amount) }}</td>
                                        <td>{{ optional($r->received_on)->format('d M Y') }}</td>
                                        <td>{{ $r->reference ?: '—' }}</td>
                                        <td>{{ $r->payment_mode ?: '—' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if($canReceipt && $payout && in_array($payout->status, ['Eligible', 'Processing'], true))
                        <form method="POST" action="{{ route('goal.accounts.receipts.store', $item) }}" enctype="multipart/form-data" id="formPayout" class="row g-3">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label">Payout Amount <span class="req">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="payoutAmount" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Payout Date <span class="req">*</span></label>
                                <input type="date" name="received_on" class="form-control" required value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Reference</label>
                                <input type="text" name="reference" class="form-control" maxlength="100">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Mode</label>
                                <select name="payment_mode" class="form-select">
                                    <option value="">Select</option>
                                    @foreach(['NEFT','RTGS','IMPS','Cheque','UPI','Other'] as $mode)
                                        <option value="{{ $mode }}">{{ $mode }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Upload Proof</label>
                                <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Difference Reason</label>
                                <input type="text" name="difference_reason" class="form-control" maxlength="255">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Remarks</label>
                                <input type="text" name="remarks" class="form-control" maxlength="2000">
                            </div>
                            <input type="hidden" name="mark_completed" id="payoutMarkCompleted" value="0">
                            <div class="col-12 form-actions justify-content-start">
                                <button type="button" class="btn btn-acc" id="btnPayoutSubmit">Record Payout →</button>
                            </div>
                        </form>
                    @elseif($payout?->status === 'Paid')
                        <div class="alert alert-success mb-0">Payout completed.</div>
                    @else
                        <div class="alert alert-light border mb-0">
                            Payout recording unlocks when status is Eligible/Processing (current: {{ $payout?->status ?: '—' }}).
                            Requires: PMS verified · Pay-in completed · BM payout request · Accounts release.
                        </div>
                    @endif
                </div>
            </section>

            @if($activeKey !== 'bank' && $item->bankInvoiceReceived())
                <div class="mb-3">
                    <button type="button" class="btn btn-outline-acc btn-sm" id="btnShowBankStep"><i class="bi bi-pencil me-1"></i> Edit Bank Invoice Details</button>
                </div>
            @endif
        </div>

        <aside class="acc-side">
            @if($item->bankInvoiceReceived() && $activeKey !== 'bank')
                <div class="sec-card">
                    <div class="sec-head"><h5>Invoice Preview</h5></div>
                    <div class="inv-preview">
                        <div class="ip-head">
                            <div>
                                <div class="ip-brand">GOAL CORPORATION</div>
                                <div class="ip-title">Tax Invoice</div>
                            </div>
                            <div class="text-end">
                                <div class="ip-meta">{{ $companyInvoiceNo ?: 'Draft' }}</div>
                                <div class="ip-meta">{{ old('company_invoice_date', optional($item->company_invoice_date)->format('d M Y') ?: now()->format('d M Y')) }}</div>
                            </div>
                        </div>
                        <div class="ip-meta mb-2">Bill To: {{ $case?->lender_name ?: 'Bank' }} · {{ $case?->customer_name ?: '' }}</div>
                        <table>
                            <thead><tr><th>Particulars</th><th class="amt">Amount</th></tr></thead>
                            <tbody>
                                <tr>
                                    <td>Pay-in ({{ $item->payin_pct_verified !== null ? rtrim(rtrim(number_format((float)$item->payin_pct_verified,2),'0'),'.').'%' : '—' }})</td>
                                    <td class="amt">{{ $item->invoice_taxable_amount !== null ? $inr($item->invoice_taxable_amount) : '—' }}</td>
                                </tr>
                                <tr>
                                    <td>GST ({{ $item->gst_pct !== null ? rtrim(rtrim(number_format((float)$item->gst_pct,2),'0'),'.').'%' : '—' }})</td>
                                    <td class="amt">{{ $item->gst_amount !== null ? $inr($item->gst_amount) : '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="ip-total">
                            <span class="fw-bold" style="color:var(--navy)">Total</span>
                            <span class="v">{{ $item->invoice_total_amount !== null ? $inr($item->invoice_total_amount) : '—' }}</span>
                        </div>
                        <a href="{{ route('goal.accounts.company-invoice.pdf', $item) }}" target="_blank" class="btn btn-outline-acc w-100 mt-3" id="btnOpenFullPreview">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Open Full Preview (PDF)
                        </a>
                    </div>
                </div>
            @else
                <div class="sec-card">
                    <div class="sec-head"><h5>BM entered details</h5></div>
                    <div class="sec-body">
                        <div class="snap-row"><span class="k">Branch</span><span class="v">{{ $case?->orgUnit?->name ?: '—' }}</span></div>
                        <div class="snap-row"><span class="k">Requested Amount</span><span class="v">{{ $case?->loan_amount ? $inr($case->loan_amount) : ($loanAmount > 0 ? $inr($loanAmount) : '—') }}</span></div>
                        <div class="snap-row"><span class="k">Disbursement Amount</span><span class="v">{{ $disb?->amount !== null ? $inr($disb->amount) : '—' }}</span></div>
                        <div class="snap-row"><span class="k">Pay-in %</span><span class="v">{{ $fmtPct($bmPayinPct) }}</span></div>
                        <div class="snap-row"><span class="k">Pay-in Amount</span><span class="v">{{ $bmPayinAmt !== null ? $inr($bmPayinAmt) : '—' }}</span></div>
                    </div>
                </div>
            @endif

            <div class="sec-card">
                <div class="sec-head"><h5>Process Progress</h5></div>
                <div class="sec-body">
                    <ul class="prog-list">
                        @foreach($steps as $i => $step)
                            <li class="{{ $step['state'] === 'done' ? 'is-done' : ($step['state'] === 'active' ? 'is-active' : 'is-pending') }}">
                                <span class="prog-dot">
                                    @if($step['state'] === 'done')<i class="bi bi-check-lg"></i>
                                    @elseif($step['state'] === 'active')<i class="bi bi-circle-fill" style="font-size:.45rem"></i>
                                    @else{{ $i+1 }}@endif
                                </span>
                                <div>
                                    <div class="prog-title">{{ $step['label'] }}</div>
                                    <div class="prog-meta">
                                        @if($step['state'] === 'done')
                                            Completed
                                            @if($step['key'] === 'bank' && $item->bank_invoice_verified_at)
                                                on {{ $item->bank_invoice_verified_at->format('d M Y') }}
                                            @elseif($step['key'] === 'company' && $item->company_invoice_sent_at)
                                                on {{ $item->company_invoice_sent_at->format('d M Y') }}
                                            @endif
                                        @elseif($step['state'] === 'active') In Progress
                                        @else Pending
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            @if($activeKey === 'bank' || !$item->bankInvoiceReceived())
                <div class="next-box">
                    <div class="t">What happens next?</div>
                    <div class="b">{{ $nextAction['label'] }}</div>
                </div>
            @endif

            @if(count($documents))
                <div class="sec-card">
                    <div class="sec-head"><h5>Documents</h5></div>
                    <div class="sec-body">
                        @foreach($documents as $doc)
                            <div class="snap-row">
                                <span class="k">{{ $doc['label'] }}</span>
                                @if($doc['url'])
                                    <a href="{{ $doc['url'] }}" target="_blank" class="v text-decoration-none" style="color:var(--acc)">Open</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="sec-card">
                <div class="sec-head"><h5>Activity</h5></div>
                <div class="sec-body">
                    @forelse($activity as $ev)
                        <div class="mb-2">
                            <div class="fw-semibold small" style="color:var(--navy)">{{ $ev['title'] }}</div>
                            <div class="text-muted" style="font-size:.75rem">{{ $ev['meta'] }}</div>
                        </div>
                    @empty
                        <div class="text-muted small">No activity yet.</div>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
</div>

{{-- Modals --}}
<div class="modal fade" id="modalSendInvoice" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('goal.accounts.company-invoice.send', $item) }}" id="formSendInvoice">
                @csrf
                <input type="hidden" name="confirm" value="1">
                <input type="hidden" name="company_invoice_number" id="sendInvoiceNo" value="{{ $companyInvoiceNo }}">
                <input type="hidden" name="company_invoice_date" id="sendInvoiceDate" value="{{ old('company_invoice_date', optional($item->company_invoice_date)->format('Y-m-d') ?: now()->toDateString()) }}">
                <input type="hidden" name="remarks" id="sendInvoiceRemarks" value="{{ $companyRemarks }}">
                <div class="modal-header"><h5 class="modal-title">{{ $item->companyInvoiceSent() ? 'Resend' : 'Send' }} Company Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p class="small text-muted">This will generate the PDF, email it to the bank, and record sent date, recipient and delivery status. Step 3 (Record Pay-in) unlocks only after a successful send.</p>
                    <div class="mb-3">
                        <label class="form-label">Banker Email <span class="req">*</span></label>
                        <input type="email" name="to" class="form-control" required value="{{ old('to', $defaultBankerEmail) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-control" value="{{ old('subject', 'Company Invoice '.($companyInvoiceNo ?: '').' — '.($case?->case_no ?: '')) }}">
                    </div>
                    <div>
                        <label class="form-label">Message</label>
                        <textarea name="body" class="form-control" rows="4">{{ old('body', "Dear Banker,\n\nPlease find attached our company invoice for the disbursed case.\n\nRegards,\nAccounts Team") }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-acc" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-acc">Confirm &amp; Send</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPayinComplete" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Confirm Pay-in Completed</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">This payment fully settles the expected pay-in. Confirm to mark Pay-in as Completed.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-acc" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-acc" id="btnPayinConfirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPayoutComplete" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Confirm Payout Completed</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">This entry fully settles the expected payout. Confirm to mark Payout as Completed.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-acc" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-acc" id="btnPayoutConfirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAddNote" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('goal.accounts.bank-invoice', $item) }}">
                @csrf
                <input type="hidden" name="mode" value="draft">
                <input type="hidden" name="bank_invoice_number" value="{{ $item->bank_invoice_number ?: ($item->report_number ?: 'DRAFT-'.$item->id) }}">
                <input type="hidden" name="bank_invoice_date" value="{{ optional($item->bank_invoice_date)->format('Y-m-d') ?: now()->toDateString() }}">
                <input type="hidden" name="payin_pct" value="{{ $item->payin_pct_verified ?? ($commercial['payin_pct'] ?? 0) }}">
                <input type="hidden" name="gst_pct" value="{{ $item->gst_pct ?? \App\Services\Goal\GoalAccountsWorkspaceService::DEFAULT_GST_PCT }}">
                <div class="modal-header"><h5 class="modal-title">Add Note</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label">Note</label>
                    <textarea name="remarks" class="form-control" rows="4" required>{{ old('remarks', $item->remarks) }}</textarea>
                    <div class="form-text">Saved as an accounts workspace note (draft).</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-acc" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-acc">Save Note</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($canApprove)
<div class="modal fade" id="modalApprove" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('goal.accounts.approve', $item) }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Approve Accounts Case</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p>Approve for payout eligibility using invoice/report # <strong>{{ $item->report_number }}</strong>?</p>
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ $item->remarks }}</textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-acc" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-acc">Confirm Approve</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalReleasePayout" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('goal.accounts.payout-release', $item) }}">
                @csrf
                <input type="hidden" name="confirm" value="1">
                <div class="modal-header"><h5 class="modal-title">Release Payout to Branch</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p class="mb-2">Confirm BM payout request and release payout eligibility for this case.</p>
                    @if($item->referral_pct !== null)
                        <div class="alert alert-light border small">
                            Referral: <strong>{{ $item->referral_name ?: '—' }}</strong>
                            · {{ rtrim(rtrim(number_format((float)$item->referral_pct, 2), '0'), '.') }}%
                        </div>
                    @endif
                    <label class="form-label">Accounts note (optional)</label>
                    <textarea name="release_note" class="form-control" rows="2" placeholder="Checked and approved for branch payout"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-acc" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-acc">Confirm Release</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const fallbackLoanAmount = {{ json_encode($loanAmount) }};
    const payinExpected = {{ json_encode((float) ($payinSummary['expected'] ?? 0)) }};
    const payinReceived = {{ json_encode((float) ($payinSummary['received'] ?? 0)) }};
    const payoutExpected = {{ json_encode((float) ($reconciliation['expected'] ?? 0)) }};
    const payoutReceived = {{ json_encode((float) ($reconciliation['received'] ?? 0)) }};
    const payoutAdj = {{ json_encode((float) ($reconciliation['adjustments'] ?? 0)) }};
    const tol = 0.01;

    function money(n) {
        if (!isFinite(n)) return '—';
        return '₹ ' + Number(n).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function pctLabel(n) {
        if (!isFinite(n)) return '—';
        return (Math.round(n * 100) / 100) + '%';
    }
    function currentLoanAmount() {
        const entered = parseFloat(document.getElementById('bankLoanAmount')?.value || '');
        if (isFinite(entered)) return entered;
        return parseFloat(fallbackLoanAmount);
    }
    function recalc() {
        const loanAmount = currentLoanAmount();
        const payin = parseFloat(document.getElementById('bankPayinPct')?.value || '');
        const gst = parseFloat(document.getElementById('bankGstPct')?.value || '');
        const payinAmt = (isFinite(loanAmount) && isFinite(payin)) ? (loanAmount * payin / 100) : NaN;
        const gstAmt = (isFinite(payinAmt) && isFinite(gst)) ? (payinAmt * gst / 100) : NaN;
        const total = (isFinite(payinAmt) && isFinite(gstAmt)) ? (payinAmt + gstAmt) : NaN;
        const set = (id, val) => { const el = document.getElementById(id); if (el) el.value = val; };
        const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        set('bankPayinAmt', money(payinAmt));
        set('bankGstAmt', money(gstAmt));
        setText('bankTotal', money(total));
        // Case Snapshot stays on BM commercial figures — do not sync from invoice form.
    }
    ['bankLoanAmount','bankPayinPct','bankGstPct'].forEach(id => document.getElementById(id)?.addEventListener('input', recalc));
    recalc();

    // Upload box
    const box = document.getElementById('bankUploadBox');
    const fileInput = document.getElementById('bank_invoice');
    const fileName = document.getElementById('bankFileName');
    box?.addEventListener('click', () => fileInput?.click());
    box?.addEventListener('dragover', (e) => { e.preventDefault(); box.classList.add('is-drag'); });
    box?.addEventListener('dragleave', () => box.classList.remove('is-drag'));
    box?.addEventListener('drop', (e) => {
        e.preventDefault();
        box.classList.remove('is-drag');
        if (e.dataTransfer.files?.length && fileInput) {
            fileInput.files = e.dataTransfer.files;
            if (fileName) fileName.textContent = e.dataTransfer.files[0].name;
        }
    });
    fileInput?.addEventListener('change', () => {
        if (fileInput.files?.[0] && fileName) fileName.textContent = fileInput.files[0].name;
    });

    function submitBank(mode) {
        const form = document.getElementById('formBankInvoice');
        const modeEl = document.getElementById('bankMode');
        if (!form || !modeEl) return;
        modeEl.value = mode;
        if (form.reportValidity()) form.submit();
    }
    document.getElementById('btnBankDraft')?.addEventListener('click', () => submitBank('draft'));
    document.getElementById('btnBankContinue')?.addEventListener('click', () => submitBank('continue'));

    document.getElementById('btnShowBankStep')?.addEventListener('click', () => {
        const el = document.getElementById('step-bank');
        const co = document.getElementById('step-company');
        if (co) co.style.display = 'none';
        if (el) { el.style.display = ''; el.scrollIntoView({behavior:'smooth', block:'start'}); }
    });
    document.getElementById('btnBackToBank')?.addEventListener('click', () => {
        document.getElementById('btnShowBankStep')?.click();
    });

    const suggestedNo = @json($suggestedCompanyInvoiceNo ?? '');
    document.getElementById('btnRefreshInvoiceNo')?.addEventListener('click', () => {
        const el = document.getElementById('company_invoice_number');
        if (el && suggestedNo) el.value = suggestedNo;
    });

    function submitCompany(mode, openPreview) {
        const form = document.getElementById('formCompanyInvoice');
        const modeEl = document.getElementById('companyMode');
        if (!form || !modeEl) return;
        modeEl.value = mode;
        if (!form.reportValidity()) return;
        if (openPreview) {
            form.addEventListener('submit', () => {
                setTimeout(() => window.open(@json(route('goal.accounts.company-invoice.pdf', $item)), '_blank'), 400);
            }, { once: true });
        }
        form.submit();
    }
    document.getElementById('btnCompanyDraft')?.addEventListener('click', () => submitCompany('draft', false));
    document.getElementById('btnCompanyPreview')?.addEventListener('click', () => submitCompany('prepare', true));

    document.getElementById('modalSendInvoice')?.addEventListener('show.bs.modal', () => {
        const no = document.getElementById('company_invoice_number')?.value;
        const dt = document.getElementById('company_invoice_date')?.value;
        const rm = document.getElementById('company_remarks')?.value;
        if (no) document.getElementById('sendInvoiceNo').value = no;
        if (dt) document.getElementById('sendInvoiceDate').value = dt;
        if (rm !== undefined) document.getElementById('sendInvoiceRemarks').value = rm;
    });

    const coBox = document.getElementById('companyUploadBox');
    const coFile = document.getElementById('company_attachment');
    const coName = document.getElementById('companyFileName');
    coBox?.addEventListener('click', () => coFile?.click());
    coBox?.addEventListener('dragover', (e) => { e.preventDefault(); coBox.classList.add('is-drag'); });
    coBox?.addEventListener('dragleave', () => coBox.classList.remove('is-drag'));
    coBox?.addEventListener('drop', (e) => {
        e.preventDefault();
        coBox.classList.remove('is-drag');
        if (e.dataTransfer.files?.length && coFile) {
            coFile.files = e.dataTransfer.files;
            if (coName) coName.textContent = e.dataTransfer.files[0].name;
        }
    });
    coFile?.addEventListener('change', () => {
        if (coFile.files?.[0] && coName) coName.textContent = coFile.files[0].name;
    });

    // Download dropdown
    const dd = document.getElementById('accDownloadDd');
    document.getElementById('accDownloadBtn')?.addEventListener('click', (e) => {
        e.stopPropagation();
        dd?.classList.toggle('open');
    });
    document.addEventListener('click', () => dd?.classList.remove('open'));

    document.getElementById('btnPayinSubmit')?.addEventListener('click', function () {
        const form = document.getElementById('formPayin');
        if (!form?.reportValidity()) return;
        const amt = parseFloat(document.getElementById('payinAmount')?.value || '0');
        const outstandingAfter = Math.max(0, payinExpected - (payinReceived + amt));
        if (outstandingAfter <= tol) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPayinComplete')).show();
        } else {
            document.getElementById('payinMarkCompleted').value = '0';
            form.submit();
        }
    });
    document.getElementById('btnPayinConfirm')?.addEventListener('click', function () {
        document.getElementById('payinMarkCompleted').value = '1';
        document.getElementById('formPayin')?.submit();
    });

    document.getElementById('btnPayoutSubmit')?.addEventListener('click', function () {
        const form = document.getElementById('formPayout');
        if (!form?.reportValidity()) return;
        const amt = parseFloat(document.getElementById('payoutAmount')?.value || '0');
        const outstandingAfter = Math.max(0, payoutExpected - (payoutReceived + amt) - payoutAdj);
        if (outstandingAfter <= tol) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPayoutComplete')).show();
        } else {
            document.getElementById('payoutMarkCompleted').value = '0';
            form.submit();
        }
    });
    document.getElementById('btnPayoutConfirm')?.addEventListener('click', function () {
        document.getElementById('payoutMarkCompleted').value = '1';
        document.getElementById('formPayout')?.submit();
    });
})();
</script>
@endpush
