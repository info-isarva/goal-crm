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
.acc-inv .pd-hero-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.acc-inv .pd-hero-actions .pd-link-btn{
    display:inline-flex;align-items:center;justify-content:center;gap:6px;
    border-radius:9px;height:36px;padding:0 13px;font-size:.82rem;font-weight:600;
    background:#fff;border:1px solid #d1d5db;color:#334155;text-decoration:none;
    line-height:1;white-space:nowrap;transition:all .15s ease
}
.acc-inv .pd-hero-actions .pd-link-btn:hover{background:#f8fafc;border-color:#94a3b8;color:#0f172a}
.acc-inv .pd-hero-actions .pd-link-btn.primary{background:var(--acc);border-color:var(--acc);color:#fff}
.acc-inv .pd-hero-actions .pd-link-btn.primary:hover{background:var(--acc-dark);border-color:var(--acc-dark);color:#fff}

.acc-inv .case-ribbon{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 18px;
    background:#fff;border:1px solid var(--border);border-radius:14px;padding:10px 14px;margin-bottom:12px;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 6px 16px rgba(148,163,184,.08)
}
.acc-inv .case-ribbon .rb-item{
    min-width:0;padding:2px 0;
    display:flex;align-items:center;gap:9px
}
.acc-inv .case-ribbon .rb-text{min-width:0}
.acc-inv .case-ribbon .rb-ico{
    width:32px;height:32px;border-radius:9px;flex:0 0 32px;
    display:inline-flex;align-items:center;justify-content:center;font-size:.92rem
}
.acc-inv .case-ribbon .rb-ico.is-green{background:#dcfce7;color:#15803d}
.acc-inv .case-ribbon .rb-ico.is-blue{background:#dbeafe;color:#1d4ed8}
.acc-inv .case-ribbon .rb-label{
    font-size:.6rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b;
    line-height:1.2
}
.acc-inv .case-ribbon .rb-value{
    font-size:.86rem;font-weight:750;color:var(--navy);margin-top:2px;line-height:1.25;
    overflow-wrap:anywhere
}
.acc-inv .case-ribbon .rb-value.is-nowrap{white-space:nowrap;overflow-wrap:normal}
.acc-inv .case-ribbon .rb-item:last-child .rb-value{display:flex;flex-wrap:wrap;align-items:center;gap:4px;margin-top:3px}
.acc-inv .status-pill{
    display:inline-flex;align-items:center;gap:4px;min-height:22px;padding:2px 9px;border-radius:999px;
    font-size:.68rem;font-weight:700;margin:0;white-space:nowrap;max-width:100%
}
.acc-inv .status-pill.warn{background:#ffedd5;color:#c2410c}
.acc-inv .status-pill.ok{background:#dcfce7;color:#166534}
.acc-inv .status-pill.info{background:#e0f2fe;color:#0369a1}

.acc-inv .stepper{
    display:flex;flex-wrap:wrap;align-items:center;gap:6px;position:relative;
    background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:5px;margin-bottom:12px;
    box-shadow:0 1px 3px rgba(15,23,42,.04)
}
.acc-inv .stepper::before{display:none}
.acc-inv .st-item{
    position:relative;z-index:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;
    flex:1 1 auto;max-width:100%;
    text-align:center;padding:8px 14px;
    border:1px solid transparent;border-radius:10px;background:transparent;
    transition:all .16s ease;cursor:default
}
.acc-inv .st-item.is-clickable{cursor:pointer}
.acc-inv .st-item.is-clickable:hover:not(.is-current){background:#f1f5f9;color:#0f172a}
.acc-inv .st-dot{
    width:22px;height:22px;border-radius:50%;flex:0 0 22px;margin:0;
    display:flex;align-items:center;justify-content:center;
    border:1.5px solid #cbd5e1;background:#fff;color:#94a3b8;font-weight:800;font-size:.72rem;
    transition:all .16s ease
}
.acc-inv .st-item.is-done .st-dot{background:#10b981;border-color:#10b981;color:#fff}
.acc-inv .st-item.is-active .st-dot{background:var(--acc);border-color:var(--acc);color:#fff}
.acc-inv .st-label{font-size:.8rem;font-weight:700;color:#64748b;line-height:1.2;white-space:nowrap}
.acc-inv .st-item.is-active .st-label,.acc-inv .st-item.is-done .st-label{color:#1e293b}
.acc-inv .st-item.is-current{
    background:var(--acc,#009b80);border-color:var(--acc,#009b80);
    box-shadow:0 4px 12px rgba(0,155,128,.24)
}
.acc-inv .st-item.is-current .st-dot{
    background:rgba(255,255,255,.22);border-color:rgba(255,255,255,.5);color:#fff;box-shadow:none
}
.acc-inv .st-item.is-current .st-label{color:#fff;font-weight:700}

.acc-inv .acc-grid{display:grid;grid-template-columns:minmax(0,1.75fr) minmax(270px,.85fr);gap:12px;align-items:start}
.acc-inv .acc-side{position:sticky;top:76px;display:flex;flex-direction:column;gap:10px}
.acc-inv .sec-card{
    background:#fff;border:1px solid var(--border);border-radius:16px;overflow:hidden;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 8px 20px rgba(148,163,184,.1)
}
.acc-inv .sec-head{padding:.75rem 1rem .25rem}
.acc-inv .sec-head h5{margin:0;font-size:.96rem;font-weight:800;color:var(--navy)}
.acc-inv .sec-body{padding:.45rem 1rem .9rem}
.acc-inv .form-label{font-size:.74rem;font-weight:700;color:#334155;margin-bottom:.22rem}
.acc-inv .req{color:#dc2626}
.acc-inv .form-control,.acc-inv .form-select{
    border-radius:8px;border-color:#dbe3f0;min-height:36px;padding:.35rem .65rem;font-size:.84rem
}
.acc-inv .form-control:focus,.acc-inv .form-select:focus{
    border-color:#99f6e4;box-shadow:0 0 0 .18rem rgba(0,155,128,.15)
}
.acc-inv .form-control[readonly]{background:#f8fafc;color:#475569}
.acc-inv .input-suffix{position:relative}
.acc-inv .input-suffix .form-control{padding-right:1.9rem}
.acc-inv .input-suffix .sfx{
    position:absolute;right:10px;top:50%;transform:translateY(-50%);
    color:#64748b;font-weight:700;font-size:.8rem;pointer-events:none
}
.acc-inv .total-bar{
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
    background:#ecfdf5;border:1px solid #bbf7d0;border-radius:10px;padding:9px 14px;margin:2px 0 4px
}
.acc-inv .total-bar .k{font-size:.84rem;font-weight:700;color:#166534}
.acc-inv .total-bar .v{font-size:1.08rem;font-weight:800;color:#15803d}
.acc-inv .upload-box{
    border:1.5px dashed #cbd5e1;border-radius:10px;padding:10px 12px;text-align:center;background:#fafbfc;cursor:pointer;transition:.15s
}
.acc-inv .upload-box:hover,.acc-inv .upload-box.is-drag{border-color:var(--acc);background:var(--acc-soft)}
.acc-inv .upload-box .cloud{font-size:1.25rem;color:var(--acc);line-height:1}
.acc-inv .upload-box .u-title{font-weight:700;font-size:.82rem;color:var(--navy);margin-top:3px}
.acc-inv .upload-box .u-sub{font-size:.72rem;color:var(--muted)}
.acc-inv .form-actions{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;padding-top:4px}
.acc-inv .btn-acc{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:700;border-radius:8px;padding:.42rem .95rem;font-size:.84rem}
.acc-inv .btn-acc:hover{background:var(--acc-dark);border-color:var(--acc-dark);color:#fff}
.acc-inv .btn-outline-acc{border:1px solid #cbd5e1;background:#fff;color:#334155;font-weight:700;border-radius:8px;padding:.38rem .85rem;font-size:.8rem}
.acc-inv .btn-outline-acc:hover{border-color:var(--acc);color:var(--acc-dark);background:var(--acc-soft)}

.acc-inv .snap-row{display:flex;justify-content:space-between;gap:8px;padding:7px 0;border-bottom:1px solid #f1f5f9}
.acc-inv .snap-row:last-child{border-bottom:0}
.acc-inv .snap-row .k{color:var(--muted);font-size:.78rem;font-weight:600}
.acc-inv .snap-row .v{color:var(--navy);font-size:.82rem;font-weight:750;text-align:right}
.acc-inv .snap-row.is-total .v{color:#15803d;font-size:.95rem}

.acc-inv .prog-list{list-style:none;margin:0;padding:0}
.acc-inv .prog-list li{display:flex;gap:10px;padding:0 0 10px;position:relative;align-items:flex-start}
.acc-inv .prog-list li:last-child{padding-bottom:0}
.acc-inv .prog-list li:not(:last-child)::before{
    content:"";position:absolute;left:9px;top:20px;bottom:0;width:1.5px;background:#e2e8f0
}
.acc-inv .prog-dot{
    width:20px;height:20px;border-radius:50%;flex:0 0 20px;margin-top:1px;
    border:1.5px solid #cbd5e1;background:#fff;display:flex;align-items:center;justify-content:center;
    font-size:.65rem;font-weight:800;color:#94a3b8;position:relative;z-index:1
}
.acc-inv .prog-list li.is-done .prog-dot{background:var(--acc);border-color:var(--acc);color:#fff}
.acc-inv .prog-list li.is-active .prog-dot{border-color:var(--acc);color:var(--acc);box-shadow:0 0 0 3px #d1fae5}
.acc-inv .prog-title{font-size:.8rem;font-weight:750;color:var(--navy);line-height:1.25}
.acc-inv .prog-meta{font-size:.7rem;color:var(--muted);line-height:1.25}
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
.acc-inv .inv-preview{padding:8px 12px 12px;overflow-x:auto}
.acc-inv .inv-preview .ip-head{
    display:flex;justify-content:space-between;gap:8px;align-items:flex-start;
    margin-bottom:8px;padding:8px 10px;border-radius:9px;background:#f8fafc;border:1px solid #eef2f7
}
.acc-inv .inv-preview .ip-brand{font-size:.7rem;font-weight:800;color:var(--acc);letter-spacing:.03em}
.acc-inv .inv-preview .ip-title{font-size:.88rem;font-weight:800;color:var(--navy);line-height:1.2}
.acc-inv .inv-preview .ip-meta{font-size:.7rem;color:var(--muted);line-height:1.3}
.acc-inv .inv-preview table{width:100%;border-collapse:collapse;margin:6px 0;min-width:220px}
.acc-inv .inv-preview th,.acc-inv .inv-preview td{padding:5px 0;border-bottom:1px solid #eef2f7;font-size:.76rem}
.acc-inv .inv-preview th{color:var(--muted);font-weight:700;text-align:left}
.acc-inv .inv-preview .amt{text-align:right;font-weight:700;color:var(--navy)}
.acc-inv .inv-preview .ip-total{
    display:flex;justify-content:space-between;align-items:center;
    margin-top:6px;padding:7px 10px;border-radius:8px;background:#ecfdf5;border:1px solid #bbf7d0
}
.acc-inv .inv-preview .ip-total .v{font-size:.96rem;font-weight:800;color:#15803d}
.acc-inv .co-head{display:flex;align-items:center;gap:10px;padding:.85rem 1rem .65rem;border-bottom:1px solid #f1f5f9}
.acc-inv .co-head-ico{
    width:36px;height:36px;border-radius:10px;background:#ecfdf5;color:#059669;
    display:inline-flex;align-items:center;justify-content:center;font-size:1.05rem;flex:0 0 36px
}
.acc-inv .co-head h5{margin:0;font-size:.98rem;font-weight:800;color:var(--navy);line-height:1.2}
.acc-inv .co-head-sub{font-size:.74rem;color:var(--muted);margin-top:2px}
.acc-inv .bank-ref-bar{
    display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
    background:#f0f6ff;border:1px solid #dbeafe;border-radius:12px;padding:10px 14px;margin-bottom:12px
}
.acc-inv .bank-ref-brand{
    display:inline-flex;align-items:center;gap:8px;font-size:.82rem;font-weight:800;color:var(--navy);
    padding-right:14px;border-right:1px solid #dbeafe
}
.acc-inv .bank-ref-brand i{color:#2563eb;font-size:1rem}
.acc-inv .bank-ref-items{display:flex;align-items:center;gap:22px;flex-wrap:wrap;flex:1}
.acc-inv .bank-ref-item .br-k{font-size:.68rem;font-weight:600;color:#64748b;line-height:1.2}
.acc-inv .bank-ref-item .br-v{font-size:.84rem;font-weight:800;color:var(--navy);line-height:1.25;margin-top:1px}
.acc-inv .cust-card-head{
    display:flex;align-items:center;gap:7px;font-size:.82rem;font-weight:800;color:var(--navy);margin:0 0 6px
}
.acc-inv .cust-card-head .cc-ico{
    width:24px;height:24px;border-radius:7px;background:#eff6ff;color:#2563eb;
    display:inline-flex;align-items:center;justify-content:center;font-size:.78rem
}
.acc-inv .cust-card-grid{
    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px 14px;
    background:#f8fafc;border:1px solid #eef2f7;border-radius:10px;padding:10px 14px;margin-bottom:10px
}
.acc-inv .cust-card-grid .rk{font-size:.68rem;color:var(--muted);font-weight:600;line-height:1.2}
.acc-inv .cust-card-grid .rv{font-size:.84rem;font-weight:800;color:var(--navy);line-height:1.25;margin-top:2px}
@media (max-width: 767.98px){
    .acc-inv .bank-ref-brand{border-right:0;padding-right:0}
    .acc-inv .cust-card-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
.acc-inv .amt-summary-card{
    border:1px solid #dbe3f0;border-radius:12px;background:#fff;overflow:hidden;margin-bottom:10px
}
.acc-inv .amt-summary-grid{
    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0
}
.acc-inv .amt-tile{
    display:flex;align-items:center;gap:10px;padding:10px 12px;border-right:1px solid #eef2f7
}
.acc-inv .amt-tile:last-child{border-right:0}
.acc-inv .amt-ico{
    width:32px;height:32px;border-radius:9px;flex:0 0 32px;
    display:inline-flex;align-items:center;justify-content:center;font-size:.9rem
}
.acc-inv .amt-ico.is-teal{background:#ecfdf5;color:#059669}
.acc-inv .amt-ico.is-blue{background:#eff6ff;color:#2563eb}
.acc-inv .amt-ico.is-amber{background:#fffbeb;color:#d97706}
.acc-inv .amt-ico.is-indigo{background:#eef2ff;color:#4f46e5}
.acc-inv .amt-k{font-size:.68rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.03em;line-height:1.2}
.acc-inv .amt-v{font-size:.92rem;font-weight:800;color:var(--navy);line-height:1.25;margin-top:1px}
.acc-inv .amt-summary-foot{
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    padding:9px 14px;background:#ecfdf5;border-top:1px solid #bbf7d0
}
.acc-inv .amt-summary-foot .k{display:inline-flex;align-items:center;gap:6px;font-size:.82rem;font-weight:700;color:#166534}
.acc-inv .amt-summary-foot .v{font-size:1.05rem;font-weight:800;color:#15803d}
@media (max-width: 767.98px){
    .acc-inv .amt-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .acc-inv .amt-tile{border-bottom:1px solid #eef2f7}
}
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
    .acc-inv .stepper{justify-content:flex-start;gap:6px 8px;padding:8px}
    .acc-inv .pd-title{font-size:1.25rem}
    .acc-inv .pd-hero-actions{width:100%}
    .acc-inv .pd-hero-actions .pd-link-btn{flex:1 1 auto;justify-content:center}
}
@media (max-width:767.98px){
    .acc-inv.container-fluid{padding-left:.85rem!important;padding-right:.85rem!important}
    .acc-inv .case-ribbon{padding:8px}
    .acc-inv .readonly-grid{grid-template-columns:1fr}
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
    .acc-inv .st-item{padding:4px 8px}
}
</style>
@endpush

@section('content')
@php
    $case = $item->loanCase;
    $disb = $item->disbursement;
    $payout = $item->payout;
    $inr = function ($n) {
        $num = (float) $n;
        $neg = $num < 0 ? '-' : '';
        $parts = explode('.', number_format(abs($num), 2, '.', ''));
        $int = $parts[0];
        $dec = $parts[1] ?? '00';
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }
        return $neg.'₹ '.$int.'.'.$dec;
    };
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
    $companyInvoiceNo = old('company_invoice_number', $item->company_invoice_number);
    $showCompanyStep = $item->bankInvoiceReceived() && in_array($activeKey, ['company', 'payin', 'payout', 'done'], true);
    // Case Snapshot = BM / Branch MIS commercial terms (not accountant bank-invoice form).
    $bmPayinPct = $commercial['payin_pct'] ?? null;
    $bmPayinAmt = $commercial['payin_amt'] ?? null;
    if ($bmPayinAmt === null && $bmPayinPct !== null && $disb?->amount !== null) {
        $bmPayinAmt = round((float) $disb->amount * ((float) $bmPayinPct / 100), 2);
    }
    $bmPayoutPct = $commercial['payout_pct'] ?? null;
    $bmPayoutAmt = $commercial['payout_amt']
        ?? ($commercial['payout_amount'] ?? ($item->payout?->expected_amount ?? null));
    if ($bmPayoutAmt === null && $bmPayoutPct !== null && $disb?->amount !== null) {
        $bmPayoutAmt = round((float) $disb->amount * ((float) $bmPayoutPct / 100), 2);
    }
    $srcRawAcc = strtolower(trim((string) (
        data_get($case?->customer_details, 'case_source')
        ?: data_get($case?->customer_details, 'lead_source')
        ?: $case?->lead?->source
        ?: ''
    )));
    $isDirectSource = str_contains($srcRawAcc, 'direct');
    $isVrmSource = str_contains($srcRawAcc, 'vrm');
    $isNoPayoutSource = $isDirectSource || $isVrmSource;
    $hasBmPayout = ! $isNoPayoutSource && (
        ($bmPayoutPct !== null && (float) $bmPayoutPct > 0)
        || ($bmPayoutAmt !== null && (float) $bmPayoutAmt > 0)
    );
    $savedTallyRefGlobal = trim((string) (
        data_get($item->workspace_meta, 'tally_reference_no')
        ?: ($item->payinReceipts ?? collect())->filter(fn ($r) => filled($r->reference))->last()?->reference
        ?: ''
    ));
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

    <div class="pd-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h1 class="pd-title mb-1">Accounts Queue – Invoice Processing</h1>
            <p class="pd-sub mb-0">Enter bank invoice details, prepare company invoice, track pay-in and payout.</p>
        </div>
        <div class="pd-hero-actions">
            <a href="{{ route('goal.accounts.index') }}" class="pd-link-btn"><i class="bi bi-arrow-left"></i> Back to Queue</a>
            @php
                $disk = \Illuminate\Support\Facades\Storage::disk('local');
                $hasBankUpload = !empty($item->bank_invoice_path)
                    && $disk->exists($item->bank_invoice_path)
                    && $disk->size($item->bank_invoice_path) > 0;
                $companyAttachPath = $wsMeta['company_attachment_path'] ?? null;
                $hasCompanyUpload = !empty($companyAttachPath)
                    && $disk->exists($companyAttachPath)
                    && $disk->size($companyAttachPath) > 0;
            @endphp
            @if($hasBankUpload || $hasCompanyUpload)
                <div class="dd" id="accDownloadDd">
                    <button type="button" class="pd-link-btn" id="accDownloadBtn">
                        <i class="bi bi-download"></i> Download Case <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
                    </button>
                    <div class="dd-menu">
                        @if($hasBankUpload)
                            <a href="{{ route('goal.accounts.documents.bank-invoice', $item) }}" target="_blank"><i class="bi bi-file-earmark"></i> Bank Invoice</a>
                        @endif
                        @if($hasCompanyUpload)
                            <a href="{{ route('goal.accounts.documents.company-attachment', $item) }}" target="_blank"><i class="bi bi-file-earmark-text"></i> Company Invoice</a>
                        @endif
                    </div>
                </div>
            @endif
            <button type="button" class="pd-link-btn primary" data-bs-toggle="modal" data-bs-target="#modalAddNote"><i class="bi bi-plus-lg"></i> Add Note</button>
        </div>
    </div>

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
                    @if($isNoPayoutSource)
                        <span class="status-pill ok">No Payout ({{ $isDirectSource ? 'Direct Source' : 'VRM Source' }})</span>
                    @else
                        @if($bmRequestLabel)
                            <span class="status-pill {{ $item->payoutRequestReleased() ? 'ok' : 'warn' }}">{{ $bmRequestLabel }}</span>
                        @endif
                        <span class="status-pill {{ $item->displayPayoutStatus() === 'Completed' ? 'ok' : 'warn' }}">{{ $payoutLabel }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($item->payinCompleted() && $item->payoutRequestAwaitingBm())
        <div class="alert alert-success border-0 mb-3" style="background:#ecfdf5;color:#065f46">
            <strong>Pay-in receipt recorded.</strong>
            Branch Manager has been notified. Payout stays on hold until BM raises a payout request and Accounts releases it.
            @if($case && !empty($canOpenCase))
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
    @php
        $currentStepKey = $activeKey === 'done' ? 'payout' : $activeKey;
        $invoiceLocked = $item->payinCompleted() || $item->displayPayoutStatus() === 'Completed';
        if ($isNoPayoutSource) {
            $steps = array_values(array_filter($steps, fn ($s) => ($s['key'] ?? '') !== 'payout'));
            if ($currentStepKey === 'payout') {
                $currentStepKey = 'payin';
            }
        }
    @endphp
    <div class="stepper" id="accStepper" aria-label="Invoice processing steps">
        @foreach($steps as $i => $step)
            @php
                $isUnlocked = $step['state'] !== 'pending';
                $isCurrent = $step['key'] === $currentStepKey;
            @endphp
            <button type="button"
                    class="st-item {{ $step['state'] === 'done' ? 'is-done' : ($step['state'] === 'active' ? 'is-active' : '') }} {{ $isUnlocked ? 'is-clickable' : '' }} {{ $isCurrent ? 'is-current' : '' }}"
                    data-step="{{ $step['key'] }}"
                    aria-current="{{ $isCurrent ? 'step' : 'false' }}"
                    @disabled(!$isUnlocked)>
                <div class="st-dot">
                    @if($step['state'] === 'done')
                        <i class="bi bi-check-lg"></i>
                    @else
                        {{ $i + 1 }}
                    @endif
                </div>
                <div class="st-label">{{ $step['label'] }}</div>
            </button>
        @endforeach
    </div>

    <div class="acc-grid">
        <div class="acc-main">
            {{-- STEP 1 Bank Invoice --}}
            <section class="sec-card mb-3" id="step-bank" data-step-panel="bank" @if($currentStepKey !== 'bank') style="display:none" @endif>
                <div class="sec-head d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">1. Enter Bank Invoice Details</h5>
                    @if($invoiceLocked)
                        <span class="badge rounded-pill" style="background:#f1f5f9;color:#475569;font-size:.72rem"><i class="bi bi-lock-fill me-1"></i> Locked (Pay-in Completed)</span>
                    @endif
                </div>
                <div class="sec-body">
                    <form method="POST" action="{{ route('goal.accounts.bank-invoice', $item) }}" enctype="multipart/form-data" id="formBankInvoice">
                        @csrf
                        <input type="hidden" name="mode" id="bankMode" value="continue">
                        <fieldset @disabled($invoiceLocked)>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label" for="bank_invoice_number">Bank Invoice No. <span class="req">*</span></label>
                                <input type="text" name="bank_invoice_number" id="bank_invoice_number" class="form-control" required maxlength="100"
                                       value="{{ old('bank_invoice_number', $item->bank_invoice_number) }}" placeholder="BNK/INV/2026/0487">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="bank_invoice_date">Invoice Date <span class="req">*</span></label>
                                <input type="text" name="bank_invoice_date" id="bank_invoice_date" class="form-control js-datepicker" required placeholder="dd-mm-yyyy" autocomplete="off"
                                       value="{{ old('bank_invoice_date', optional($item->bank_invoice_date)->format('Y-m-d') ?: now()->toDateString()) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Customer Name <span class="req">*</span></label>
                                <input type="text" class="form-control" value="{{ $customerName }}" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="bankLoanAmount">Loan Amount <span class="req">*</span></label>
                                <input type="text" inputmode="decimal" autocomplete="off" name="loan_amount" id="bankLoanAmount" class="form-control" required
                                       value="{{ old('loan_amount', $item->invoice_loan_amount !== null && (float) $item->invoice_loan_amount > 0 ? number_format((float) $item->invoice_loan_amount, 2, '.', ',') : '') }}"
                                       placeholder="Loan amount from bank invoice">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="bankPayinPct">Pay-in % <span class="req">*</span></label>
                                <div class="input-suffix">
                                    <input type="number" step="0.01" min="0" max="100" name="payin_pct" id="bankPayinPct" class="form-control" required
                                           value="{{ $defaultPayin }}">
                                    <span class="sfx">%</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pay-in Amount</label>
                                <input type="text" class="form-control" id="bankPayinAmt" readonly value="—">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="bankGstPct">GST % <span class="req">*</span></label>
                                <div class="input-suffix">
                                    <input type="number" step="0.01" min="0" max="100" name="gst_pct" id="bankGstPct" class="form-control" required
                                           value="{{ $defaultGst }}">
                                    <span class="sfx">%</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">GST Amount</label>
                                <input type="text" class="form-control" id="bankGstAmt" readonly value="—">
                            </div>
                            <div class="col-12">
                                <div class="total-bar">
                                    <span class="k">Total Invoice Amount</span>
                                    <span class="v" id="bankTotal">—</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="remarks">Invoice Description / Bank Message (Optional)</label>
                                <textarea name="remarks" id="remarks" class="form-control" rows="2" placeholder="Optional notes from the bank invoice">{{ old('remarks', $item->remarks) }}</textarea>
                            </div>
                            <div class="col-md-6">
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
                            @unless($invoiceLocked)
                            <div class="col-12 form-actions">
                                <button type="button" class="btn btn-outline-acc" id="btnBankDraft">Save as Draft</button>
                                <button type="button" class="btn btn-acc" id="btnBankContinue">Save &amp; Continue →</button>
                            </div>
                            @endunless
                        </div>
                        </fieldset>
                    </form>
                </div>
            </section>

            {{-- STEP 2 Company Invoice --}}
            <section class="sec-card mb-3" id="step-company" data-step-panel="company" @if($currentStepKey !== 'company') style="display:none" @endif>
                <div class="co-head">
                    <span class="co-head-ico"><i class="bi bi-file-earmark-text"></i></span>
                    <div>
                        <h5>Prepare Company Invoice</h5>
                        <div class="co-head-sub">Create and send company invoice to bank based on bank invoice details.</div>
                    </div>
                </div>
                <div class="sec-body pt-2">
                    @if(!$item->bankInvoiceReceived())
                        <div class="alert alert-light border mb-0">Save & Continue on bank invoice to unlock this step.</div>
                    @else
                        <div class="bank-ref-bar">
                            <div class="bank-ref-brand">
                                <i class="bi bi-bank"></i>
                                <span>Bank Invoice Details</span>
                            </div>
                            <div class="bank-ref-items">
                                <div class="bank-ref-item">
                                    <div class="br-k">Invoice No.</div>
                                    <div class="br-v">{{ $item->bank_invoice_number ?: '—' }}</div>
                                </div>
                                <div class="bank-ref-item">
                                    <div class="br-k">Invoice Date</div>
                                    <div class="br-v">{{ optional($item->bank_invoice_date)->format('d M Y') ?: '—' }}</div>
                                </div>
                                <div class="bank-ref-item">
                                    <div class="br-k">Total Amount</div>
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
                            <fieldset @disabled($invoiceLocked)>

                            <div class="cust-card-head">
                                <span class="cc-ico"><i class="bi bi-person"></i></span>
                                <span>Customer &amp; Loan Details</span>
                            </div>
                            <div class="cust-card-grid">
                                <div><div class="rk">Customer Name</div><div class="rv">{{ $customerName }}</div></div>
                                <div><div class="rk">Product</div><div class="rv">{{ $case?->product ?: '—' }}</div></div>
                                <div><div class="rk">Loan Amount</div><div class="rv">{{ $loanAmount > 0 ? $inr($loanAmount) : '—' }}</div></div>
                                <div><div class="rk">Branch</div><div class="rv">{{ $case?->orgUnit?->name ?: '—' }}</div></div>
                            </div>

                            <div class="sub-label">Invoice Amount Details</div>
                            @php
                                $coPayinPct = $item->payin_pct_verified !== null ? rtrim(rtrim(number_format((float)$item->payin_pct_verified, 2), '0'), '.').'%' : '—';
                                $coGstPct = $item->gst_pct !== null ? rtrim(rtrim(number_format((float)$item->gst_pct, 2), '0'), '.').'%' : '—';
                            @endphp
                            <div class="amt-summary-card">
                                <div class="amt-summary-grid">
                                    <div class="amt-tile">
                                        <span class="amt-ico is-teal"><i class="bi bi-percent"></i></span>
                                        <div>
                                            <div class="amt-k">Pay-in %</div>
                                            <div class="amt-v">{{ $coPayinPct }}</div>
                                        </div>
                                    </div>
                                    <div class="amt-tile">
                                        <span class="amt-ico is-blue"><i class="bi bi-cash-coin"></i></span>
                                        <div>
                                            <div class="amt-k">Pay-in Amount</div>
                                            <div class="amt-v">{{ $item->invoice_taxable_amount !== null ? $inr($item->invoice_taxable_amount) : '—' }}</div>
                                        </div>
                                    </div>
                                    <div class="amt-tile">
                                        <span class="amt-ico is-indigo"><i class="bi bi-receipt"></i></span>
                                        <div>
                                            <div class="amt-k">GST %</div>
                                            <div class="amt-v">{{ $coGstPct }}</div>
                                        </div>
                                    </div>
                                    <div class="amt-tile">
                                        <span class="amt-ico is-amber"><i class="bi bi-calculator"></i></span>
                                        <div>
                                            <div class="amt-k">GST Amount</div>
                                            <div class="amt-v">{{ $item->gst_amount !== null ? $inr($item->gst_amount) : '—' }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="amt-summary-foot">
                                    <span class="k"><i class="bi bi-check-circle-fill"></i> Total Company Invoice Amount</span>
                                    <span class="v">{{ $item->invoice_total_amount !== null ? $inr($item->invoice_total_amount) : '—' }}</span>
                                </div>
                            </div>

                            <div class="sub-label">Company Invoice Details</div>
                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label" for="company_invoice_number">Company Invoice No. (Optional)</label>
                                    <input type="text" name="company_invoice_number" id="company_invoice_number" class="form-control" maxlength="100"
                                           value="{{ old('company_invoice_number', $item->company_invoice_number) }}" placeholder="Enter company invoice number (optional)">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="company_invoice_date">Invoice Date (Optional)</label>
                                    <input type="text" name="company_invoice_date" id="company_invoice_date" class="form-control js-datepicker" placeholder="dd-mm-yyyy" autocomplete="off"
                                           value="{{ old('company_invoice_date', optional($item->company_invoice_date)->format('Y-m-d')) }}">
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label" for="company_remarks">Invoice Description / Remarks (Optional)</label>
                                    <textarea name="remarks" id="company_remarks" class="form-control" rows="2" placeholder="Optional description or remarks">{{ old('remarks', $wsMeta['company_invoice_remarks'] ?? '') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Company Invoice Attachment (Optional)</label>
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

                            @unless($invoiceLocked)
                            <div class="co-actions mt-3">
                                <button type="button" class="btn btn-outline-acc" id="btnBackToBank"><i class="bi bi-arrow-left me-1"></i> Back to Bank Invoice</button>
                                <div class="right">
                                    <button type="button" class="btn btn-outline-acc" id="btnCompanyDraft">Save as Draft</button>
                                    <button type="button" class="btn btn-acc" id="btnCompanyContinue">Save &amp; Continue →</button>
                                </div>
                            </div>
                            @else
                            <div class="mt-2 small text-muted"><i class="bi bi-lock-fill me-1"></i> Company invoice details are locked after Pay-in is completed.</div>
                            @endunless
                            </fieldset>
                        </form>
                    @endif
                </div>
            </section>

            {{-- STEP 3 Pay-in --}}
            <section class="sec-card mb-3" id="step-payin" data-step-panel="payin" @if($currentStepKey !== 'payin') style="display:none" @endif>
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
                                <thead><tr><th>#</th><th>Amount</th><th>Date</th><th>Tally / Reference</th><th>Mode</th></tr></thead>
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
                                <label class="form-label" for="payinAmount">Received Amount <span class="req">*</span></label>
                                <div class="input-group">
                                    <input type="text" inputmode="decimal" autocomplete="off" name="amount" id="payinAmount" class="form-control" required placeholder="0.00">
                                    @if((float) ($payinSummary['outstanding'] ?? 0) > 0)
                                        <button type="button" class="btn btn-outline-acc px-3" id="btnPayinFull" style="margin-left:8px !important;border-radius:8px !important;"
                                                data-full="{{ number_format((float) $payinSummary['outstanding'], 2, '.', '') }}"
                                                title="Fill full outstanding amount">Full</button>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Payment Date <span class="req">*</span></label>
                                <input type="text" name="received_on" class="form-control js-datepicker" required placeholder="dd-mm-yyyy" autocomplete="off" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tally / Reference</label>
                                <input type="text" name="reference" class="form-control" maxlength="100" placeholder="Enter Tally / reference number">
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

                    @if($isNoPayoutSource)
                        @php
                            $npSourceLabel = $isDirectSource ? 'Direct Source' : 'VRM Source';
                            $npBaseRevenue = (float) ($commercial['payin_amt'] ?? $payinSummary['received'] ?? $payinSummary['expected'] ?? 0);
                            $npSplit = app(\App\Services\Goal\GoalPayoutSplitService::class)->computeSplit($item, $npBaseRevenue);
                            $npMembers = $npSplit['members'] ?? [];
                            $npCleanPct = fn ($v) => ($v !== null && $v !== '') ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : '0';
                            $npTotalPct = round(array_sum(array_map(fn ($m) => (float) ($m['share_pct'] ?? 0), $npMembers)), 2);
                            $npTotalAmt = round(array_sum(array_map(fn ($m) => (float) ($m['amount'] ?? 0), $npMembers)), 2);
                        @endphp
                        <div class="mt-3 pt-3 border-top">
                            <div class="alert alert-success d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <div>
                                        <strong>{{ $npSourceLabel }} — No External Payout Applicable.</strong>
                                        <div class="small">
                                            {{ $item->payinCompleted() ? 'Allocate the team revenue split below. Saving updates each handler\'s revenue target and the branch target.' : 'Complete Pay-in above, then allocate the team revenue split below to update user & branch targets.' }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="small text-muted" style="font-size:.72rem;">Base Revenue Pool (Pay-in)</div>
                                    <div class="fw-bold" style="font-size:1.05rem;color:#065f46;">{{ $inr($npBaseRevenue) }}</div>
                                </div>
                            </div>

                            @if(!empty($npMembers))
                                <form method="POST" action="{{ route('goal.accounts.payout-terms', $item) }}" id="formNoPayoutSplit">
                                    @csrf
                                    <input type="hidden" name="payout_pct" value="0">
                                    <input type="hidden" name="no_payout_split" value="1">
                                    <div class="border rounded-3 overflow-hidden" style="border-color:#d1fae5 !important;">
                                        <div class="px-3 py-2 small fw-semibold d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:#ecfdf5;color:#065f46;border-bottom:1px solid #d1fae5;">
                                            <span><i class="bi bi-people me-1"></i> Team Revenue Split — Case Handlers ({{ $npSourceLabel }})</span>
                                            <span class="fw-normal" style="font-size:.74rem;color:#047857;">% of Base Revenue ({{ $inr($npBaseRevenue) }})</span>
                                        </div>
                                        <div class="p-3 bg-white d-flex flex-column gap-2">
                                            @foreach($npMembers as $sm)
                                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 border-bottom" style="border-color:#f1f5f9 !important;">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="badge rounded-pill" style="background:#f1f5f9;color:#334155;font-weight:700;padding:5px 10px;">{{ $sm['role'] }}</span>
                                                        <div>
                                                            <div class="fw-bold small" style="color:#0f172a;">{{ $sm['name'] }}</div>
                                                            <div class="text-muted" style="font-size:.72rem;">Handled case as {{ $sm['role'] }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="input-group input-group-sm" style="width:120px;">
                                                            <input type="text" inputmode="decimal" autocomplete="off"
                                                                   name="member_shares[{{ $sm['user_id'] }}]"
                                                                   class="form-control js-np-share-pct"
                                                                   data-uid="{{ $sm['user_id'] }}"
                                                                   value="{{ old('member_shares.'.$sm['user_id'], $npCleanPct($sm['share_pct'])) }}"
                                                                   placeholder="0"
                                                                   style="border-radius:8px 0 0 8px;border:1px solid #cbd5e1;border-right:0;">
                                                            <span class="input-group-text bg-light text-muted fw-semibold" style="border-radius:0 8px 8px 0;border:1px solid #cbd5e1;">%</span>
                                                        </div>
                                                        <div class="fw-bold js-np-share-amt" data-uid="{{ $sm['user_id'] }}" style="min-width:110px;text-align:right;color:#059669;font-size:.92rem;">
                                                            {{ $inr($sm['amount']) }}
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                            @php $npRemAmt = max(0, round($npBaseRevenue - $npTotalAmt, 2)); @endphp
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2">
                                                <div class="small">
                                                    <span class="text-muted">Total Split:</span>
                                                    <strong id="npTotalPct" class="ms-1 {{ $npTotalPct > 100 ? 'text-danger' : 'text-dark' }}">{{ $npCleanPct($npTotalPct) }}%</strong>
                                                    <span class="text-muted mx-2">·</span>
                                                    <span class="text-muted">Allocated:</span>
                                                    <strong id="npTotalAmt" class="ms-1" style="color:#059669;">{{ $inr($npTotalAmt) }}</strong>
                                                    <span class="text-muted mx-2">·</span>
                                                    <span class="text-muted">Remaining:</span>
                                                    <strong id="npRemAmt" class="ms-1" style="color:{{ $npRemAmt > 0 ? '#b45309' : '#64748b' }};">{{ $inr($npRemAmt) }}</strong>
                                                    <span id="npSplitWarn" class="text-danger ms-2 fw-semibold" style="display:none;font-size:.75rem;">Total cannot exceed 100%</span>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <button type="button" id="btnSplitEqually" class="btn btn-sm btn-outline-secondary px-3" style="border-radius:8px;font-weight:600;">
                                                        <i class="bi bi-distribute-horizontal me-1"></i> Split Equally
                                                    </button>
                                                    <button type="submit" id="btnSaveNoPayoutSplit" class="btn btn-sm text-white px-3" style="background:#059669;border-color:#059669;border-radius:8px;font-weight:600;">
                                                        <i class="bi bi-check2-circle me-1"></i> Save Team Split
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                <script>
                                document.addEventListener('DOMContentLoaded', function () {
                                    const baseRev = {{ (float) $npBaseRevenue }};
                                    const inputs = document.querySelectorAll('#formNoPayoutSplit .js-np-share-pct');
                                    const totalPctEl = document.getElementById('npTotalPct');
                                    const totalAmtEl = document.getElementById('npTotalAmt');
                                    const remAmtEl = document.getElementById('npRemAmt');
                                    const warnEl = document.getElementById('npSplitWarn');
                                    const saveBtn = document.getElementById('btnSaveNoPayoutSplit');
                                    function recalcNpSplit() {
                                        let sumPct = 0;
                                        let sumAmt = 0;
                                        inputs.forEach(function (inp) {
                                            let v = String(inp.value || '').replace(/[^0-9.]/g, '');
                                            const parts = v.split('.');
                                            if (parts.length > 2) v = parts[0] + '.' + parts.slice(1).join('');
                                            if (parts.length === 2 && parts[1].length > 2) v = parts[0] + '.' + parts[1].slice(0, 2);
                                            if (inp.value !== v) inp.value = v;
                                            const p = parseFloat(v) || 0;
                                            const amt = +(baseRev * p / 100).toFixed(2);
                                            sumPct += p;
                                            sumAmt += amt;
                                            const uid = inp.getAttribute('data-uid');
                                            const out = document.querySelector('#formNoPayoutSplit .js-np-share-amt[data-uid="' + uid + '"]');
                                            if (out) out.textContent = '₹ ' + amt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                        });
                                        sumPct = +sumPct.toFixed(2);
                                        const remAmt = Math.max(0, +(baseRev - sumAmt).toFixed(2));
                                        if (totalPctEl) {
                                            totalPctEl.textContent = sumPct + '%';
                                            totalPctEl.classList.toggle('text-danger', sumPct > 100);
                                        }
                                        if (totalAmtEl) totalAmtEl.textContent = '₹ ' + sumAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                        if (remAmtEl) {
                                            remAmtEl.textContent = '₹ ' + remAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                            remAmtEl.style.color = remAmt > 0 ? '#b45309' : '#64748b';
                                        }
                                        if (warnEl) warnEl.style.display = sumPct > 100 ? '' : 'none';
                                        if (saveBtn) saveBtn.disabled = sumPct > 100;
                                    }
                                    inputs.forEach(function (inp) { inp.addEventListener('input', recalcNpSplit); });
                                    const eqBtn = document.getElementById('btnSplitEqually');
                                    if (eqBtn && inputs.length > 0) {
                                        eqBtn.addEventListener('click', function () {
                                            const n = inputs.length;
                                            const each = Math.floor((100 / n) * 100) / 100;
                                            let running = 0;
                                            inputs.forEach(function (inp, idx) {
                                                const val = idx === n - 1
                                                    ? +(100 - running).toFixed(2)
                                                    : each;
                                                running = +(running + val).toFixed(2);
                                                inp.value = String(val).replace(/\.00$/, '');
                                            });
                                            recalcNpSplit();
                                        });
                                    }
                                });
                                </script>
                            @else
                                <div class="alert alert-light border small mb-0">No eligible team handlers (BM / Sales / VRM) found on this case.</div>
                            @endif
                        </div>
                    @endif
                </div>
            </section>

            {{-- STEP 4 Payout (External 3rd-party / Connector only) --}}
            @if(!$isNoPayoutSource)
            <section class="sec-card mb-3" id="step-payout" data-step-panel="payout" @if($currentStepKey !== 'payout') style="display:none" @endif>
                <div class="sec-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="d-flex align-items-center gap-2 mb-0">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:28px;height:28px;background:#dcfce7;color:#059669;font-size:.88rem;">
                            <i class="bi bi-cash-coin"></i>
                        </span>
                        <span>Payout Summary</span>
                    </h5>
                    @if(!$isNoPayoutSource && ($payout?->status !== 'Paid'))
                        <button type="button" class="btn btn-sm text-white" style="background:#059669;border:1px solid #059669;border-radius:8px;font-weight:700;padding:.38rem .85rem;" onmouseover="this.style.background='#047857';this.style.borderColor='#047857';" onmouseout="this.style.background='#059669';this.style.borderColor='#059669';" data-bs-toggle="modal" data-bs-target="#modalEditPayoutTerms">
                            <i class="bi bi-pencil me-1"></i> Add / Update Payout
                        </button>
                    @endif
                </div>
                <div class="sec-body">
                    <div class="row g-2 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 border" style="background:#f0fdf4;border-color:#dcfce7 !important;">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:34px;height:34px;background:#dcfce7;color:#059669;font-size:.95rem;"><i class="bi bi-percent"></i></span>
                                <div>
                                    <div class="small text-muted" style="font-size:.72rem;">Payout %</div>
                                    <div class="fw-bold" style="font-size:1rem;color:#0f172a;">{{ $commercial['payout_pct'] !== null ? $commercial['payout_pct'].'%' : '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 border" style="background:#eff6ff;border-color:#dbeafe !important;">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:34px;height:34px;background:#dbeafe;color:#2563eb;font-size:.95rem;"><i class="bi bi-wallet2"></i></span>
                                <div>
                                    <div class="small text-muted" style="font-size:.72rem;">Expected Payout</div>
                                    <div class="fw-bold" style="font-size:1rem;color:#0f172a;">{{ $inr($reconciliation['expected'] ?? 0) }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 border" style="background:#f0fdf4;border-color:#dcfce7 !important;">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:34px;height:34px;background:#dcfce7;color:#059669;font-size:.95rem;"><i class="bi bi-check-circle"></i></span>
                                <div>
                                    <div class="small text-muted" style="font-size:.72rem;">Paid Amount</div>
                                    <div class="fw-bold" style="font-size:1rem;color:#059669;">{{ $inr($reconciliation['received'] ?? 0) }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 border" style="background:#fffbeb;border-color:#fef3c7 !important;">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:34px;height:34px;background:#fef3c7;color:#d97706;font-size:.95rem;"><i class="bi bi-hourglass-split"></i></span>
                                <div>
                                    <div class="small text-muted" style="font-size:.72rem;">Outstanding</div>
                                    <div class="fw-bold" style="font-size:1rem;color:#b45309;">{{ $inr($reconciliation['outstanding'] ?? 0) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $accLeadType = match (true) {
                            str_contains($srcRawAcc, 'vrm') => 'vrm',
                            str_contains($srcRawAcc, 'connector') => 'connector',
                            default => 'other',
                        };
                        $accLeadTypeLabel = match ($accLeadType) {
                            'vrm' => 'VRM',
                            'connector' => 'Connector Source',
                            default => $srcRawAcc !== '' ? ucwords(str_replace('_', ' ', $srcRawAcc)) : '—',
                        };
                        $accConnector = is_array(data_get($case?->customer_details, 'connector'))
                            ? data_get($case?->customer_details, 'connector')
                            : [];
                        $accVrmName = $accLeadType === 'vrm'
                            ? ($case?->lead?->vrmCalls()->with('user:id,name')->latest()->first()?->user?->name
                                ?? $case?->lead?->creator?->name
                                ?? '—')
                            : null;
                        $accSalesStaff = $case?->owner?->name ?: '—';
                        $expectedBase = (float) ($reconciliation['expected'] ?? 0);
                        $payoutSplit = app(\App\Services\Goal\GoalPayoutSplitService::class)->computeSplit($item, $expectedBase);
                        $sharePct = $payoutSplit['connector_pct'];
                        $shareAmt = $sharePct !== null ? $payoutSplit['connector_amount'] : null;
                        $branchShareAmt = $payoutSplit['team_pool'];
                        $splitMembers = $payoutSplit['members'];
                    @endphp
                    <div class="border rounded-3 p-3 mb-3 bg-white">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2 fw-bold" style="color:var(--navy)">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:28px;height:28px;background:#dcfce7;color:#059669;font-size:.85rem;">
                                    <i class="bi bi-people"></i>
                                </span>
                                <span>BM Payout Request</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @php $savedTallyRef = $savedTallyRefGlobal; @endphp
                                @if($savedTallyRef !== '')
                                    <span class="status-pill" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;">
                                        <i class="bi bi-hash me-1"></i>Tally Ref: {{ $savedTallyRef }}
                                    </span>
                                @endif
                                <span class="status-pill {{ $accLeadType === 'connector' ? 'warn' : 'ok' }}">{{ $accLeadTypeLabel }}</span>
                            </div>
                        </div>
                        @if(!$item->payinCompleted())
                            <div class="small text-muted">Waiting for pay-in to complete. BM is notified only after pay-in is completed.</div>
                        @elseif($item->payoutRequestAwaitingBm())
                            <div class="alert alert-warning mb-0 py-2">
                                Pay-in completed. Waiting for Branch Manager to raise payout request on the loan case.
                                @if($case && !empty($canOpenCase))
                                    <a href="{{ route('goal.cases.show', $case) }}#bm-payout-request" class="ms-1">Open case</a>
                                @endif
                            </div>
                        @elseif($item->payout_request_status === 'Requested' || $item->payout_request_status === 'Rejected' || $item->payoutRequestReleased())
                            <div class="row g-3 mb-3">
                                <div class="col-6 col-md-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-calendar3 text-muted mt-1"></i>
                                        <div>
                                            <div class="small text-muted" style="font-size:.72rem;">Requested On</div>
                                            <div class="fw-semibold small">{{ optional($item->payout_requested_at)->format('d M Y, h:i A') ?: '—' }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-person text-muted mt-1"></i>
                                        <div>
                                            <div class="small text-muted" style="font-size:.72rem;">Requested By</div>
                                            <div class="fw-semibold small">{{ $item->payoutRequester?->name ?: 'BM' }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-share text-muted mt-1"></i>
                                        <div>
                                            <div class="small text-muted" style="font-size:.72rem;">{{ $accLeadType === 'connector' ? 'Connector Payout' : 'Payout Share' }}</div>
                                            <div class="fw-bold small" style="color:#059669">
                                                @if($commercial['payout_pct'] !== null)
                                                    {{ rtrim(rtrim(number_format((float) $commercial['payout_pct'], 2), '0'), '.') }}% ({{ $inr($reconciliation['expected'] ?? 0) }})
                                                @elseif($sharePct !== null)
                                                    {{ rtrim(rtrim(number_format($sharePct, 2), '0'), '.') }}%
                                                    @if($shareAmt !== null) ({{ $inr($shareAmt) }}) @endif
                                                @else
                                                    —
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if($accLeadType === 'connector')
                                <div class="border rounded-3 p-3 mb-2" style="background:#f8fafc;">
                                    <div class="small fw-bold mb-2 d-flex align-items-center gap-2" style="color:#0f172a;">
                                        <i class="bi bi-person-vcard text-secondary"></i>
                                        <span>Payee — Connector Details</span>
                                    </div>
                                    <div class="row g-2 small">
                                        <div class="col-md-4"><span class="text-muted">Name:</span> <strong>{{ trim((string) ($accConnector['name'] ?? $item->referral_name ?? '')) ?: '—' }}</strong></div>
                                        <div class="col-md-4"><span class="text-muted">Phone:</span> <strong>{{ trim((string) ($accConnector['phone'] ?? '')) ?: '—' }}</strong></div>
                                        <div class="col-md-4"><span class="text-muted">Email:</span> <strong>{{ trim((string) ($accConnector['email'] ?? '')) ?: '—' }}</strong></div>
                                        <div class="col-md-4"><span class="text-muted">Bank:</span> <strong>{{ trim((string) ($accConnector['bank_name'] ?? '')) ?: '—' }}</strong></div>
                                        <div class="col-md-4"><span class="text-muted">Account No:</span> <strong>{{ trim((string) ($accConnector['account_number'] ?? '')) ?: '—' }}</strong></div>
                                        <div class="col-md-4"><span class="text-muted">IFSC:</span> <strong>{{ trim((string) ($accConnector['ifsc'] ?? '')) ?: '—' }}</strong>@if(!empty($accConnector['bank_branch'])) · {{ $accConnector['bank_branch'] }}@endif</div>
                                    </div>
                                </div>
                            @elseif($accLeadType === 'vrm')
                                <div class="border rounded-3 p-3 mb-2" style="background:#f8fafc;">
                                    <div class="small fw-bold mb-2 d-flex align-items-center gap-2" style="color:#0f172a;">
                                        <i class="bi bi-headset text-secondary"></i>
                                        <span>Payee — VRM &amp; Sales Staff</span>
                                    </div>
                                    <div class="row g-2 small">
                                        <div class="col-md-6"><span class="text-muted">VRM Name:</span> <strong>{{ $accVrmName ?: '—' }}</strong></div>
                                        <div class="col-md-6"><span class="text-muted">Sales Staff Name:</span> <strong>{{ $accSalesStaff }}</strong></div>
                                    </div>
                                </div>
                            @elseif($item->referral_name)
                                <div class="border rounded-3 p-2 px-3 mb-2 small" style="background:#f8fafc;">
                                    <span class="text-muted">Payee:</span> <strong>{{ $item->referral_name }}</strong>
                                </div>
                            @endif

                            @if($item->referral_note || $item->payout_request_note)
                                <div class="row g-2 small mb-2">
                                    @if($item->referral_note)
                                        <div class="col-md-6"><span class="text-muted">Note:</span> {{ $item->referral_note }}</div>
                                    @endif
                                    @if($item->payout_request_note)
                                        <div class="col-md-6"><span class="text-muted">Message to Accounts:</span> {{ $item->payout_request_note }}</div>
                                    @endif
                                </div>
                            @endif

                            @if($item->payout_request_status === 'Requested')
                                <div class="d-flex flex-wrap align-items-center gap-2 pt-2">
                                    @if($canApprove)
                                        <button type="button" class="btn btn-acc px-3" data-bs-toggle="modal" data-bs-target="#modalReleasePayout">
                                            <i class="bi bi-currency-rupee me-1"></i> Review &amp; Release Payout to Branch
                                        </button>
                                        <button type="button" class="btn px-3 text-white" style="background:#dc2626;border:1px solid #dc2626;border-radius:8px;font-weight:700;font-size:.84rem;padding:.42rem .95rem;" onmouseover="this.style.background='#b91c1c';this.style.borderColor='#b91c1c';" onmouseout="this.style.background='#dc2626';this.style.borderColor='#dc2626';" data-bs-toggle="modal" data-bs-target="#modalRejectPayout">
                                            <i class="bi bi-x-circle me-1"></i> Reject Request
                                        </button>
                                    @else
                                        <div class="small text-muted">Accounts approver permission required to release or reject.</div>
                                    @endif
                                </div>
                            @elseif($item->payout_request_status === 'Rejected')
                                <div class="alert alert-danger d-flex align-items-start gap-2 mb-0 py-2 small">
                                    <i class="bi bi-x-octagon-fill mt-1"></i>
                                    <div>
                                        <strong>Payout Request Rejected.</strong>
                                        @if(filled(data_get($item->workspace_meta, 'payout_reject_reason')))
                                            <div>Reason: {{ data_get($item->workspace_meta, 'payout_reject_reason') }}</div>
                                        @endif
                                        <div class="text-muted">Waiting for Branch Manager to revise and resubmit.</div>
                                    </div>
                                </div>
                            @else
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                                    <div>
                                        <span class="status-pill ok">Released</span>
                                        <span class="small text-muted ms-1">{{ optional($item->payout_released_at)->format('d M Y, h:i A') }}</span>
                                    </div>
                                    @if($item->isApproved())
                                        <span class="status-pill ok">Accounts Approved</span>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>

                    @if(($payout?->receipts ?? collect())->count())
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-ws align-middle">
                                <thead><tr><th>#</th><th>Amount</th><th>Date</th><th>Tally Reference No.</th><th>Mode</th></tr></thead>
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
                                <input type="number" step="0.01" min="0.01" name="amount" id="payoutAmount" class="form-control" required value="{{ old('amount', number_format((float) ($reconciliation['outstanding'] ?? $reconciliation['expected'] ?? 0), 2, '.', '')) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Payout Date <span class="req">*</span></label>
                                <input type="text" name="received_on" class="form-control js-datepicker" required placeholder="dd-mm-yyyy" autocomplete="off" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tally Reference Number</label>
                                <input type="text" name="reference" class="form-control" maxlength="100" value="{{ old('reference', $savedTallyRefGlobal) }}" placeholder="Enter Tally reference number">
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
                        <div class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 small mb-0" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;">
                            <i class="bi bi-info-circle-fill text-primary"></i>
                            <span>
                                Payout recording unlocks when status is Eligible/Processing (current: {{ $payout?->status ?: '—' }}).
                                Requires: PMS verified · Pay-in completed · BM payout request · Accounts release.
                            </span>
                        </div>
                    @endif
                </div>
            </section>
            @endif

        </div>

        <aside class="acc-side">
            <div class="sec-card">
                <div class="sec-head">
                    <h5 class="d-flex align-items-center gap-2 mb-0">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-2" style="width:26px;height:26px;background:rgba(15,118,110,.1);color:#0f766e;font-size:.82rem;">
                            <i class="bi bi-clipboard2-data"></i>
                        </span>
                        <span>BM Entered Details</span>
                    </h5>
                </div>
                <div class="sec-body">
                    <div class="snap-row">
                        <span class="k d-inline-flex align-items-center gap-2"><i class="bi bi-building text-primary"></i> Branch</span>
                        <span class="v">{{ $case?->orgUnit?->name ?: '—' }}</span>
                    </div>
                    <div class="snap-row">
                        <span class="k d-inline-flex align-items-center gap-2"><i class="bi bi-cash-stack text-secondary"></i> Requested Amount</span>
                        <span class="v">{{ $case?->loan_amount ? $inr($case->loan_amount) : ($loanAmount > 0 ? $inr($loanAmount) : '—') }}</span>
                    </div>
                    <div class="snap-row">
                        <span class="k d-inline-flex align-items-center gap-2"><i class="bi bi-bank text-info"></i> Disbursement Amount</span>
                        <span class="v">{{ $disb?->amount !== null ? $inr($disb->amount) : '—' }}</span>
                    </div>
                    <div class="snap-row">
                        <span class="k d-inline-flex align-items-center gap-2"><i class="bi bi-percent text-success"></i> Pay-in %</span>
                        <span class="v">{{ $fmtPct($bmPayinPct) }}</span>
                    </div>
                    <div class="snap-row">
                        <span class="k d-inline-flex align-items-center gap-2"><i class="bi bi-currency-rupee text-success"></i> Pay-in Amount</span>
                        <span class="v" style="color:#0f766e;">{{ $bmPayinAmt !== null ? $inr($bmPayinAmt) : '—' }}</span>
                    </div>
                    @if($hasBmPayout)
                        <div class="snap-row">
                            <span class="k d-inline-flex align-items-center gap-2"><i class="bi bi-percent text-warning"></i> Payout %</span>
                            <span class="v">{{ $fmtPct($bmPayoutPct) }}</span>
                        </div>
                        <div class="snap-row">
                            <span class="k d-inline-flex align-items-center gap-2"><i class="bi bi-wallet2 text-warning"></i> Payout Amount</span>
                            <span class="v" style="color:#b45309;">{{ $bmPayoutAmt !== null ? $inr($bmPayoutAmt) : '—' }}</span>
                        </div>
                    @endif
                </div>
            </div>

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
                        @if(!empty($wsMeta['company_attachment_path']))
                            <a href="{{ route('goal.accounts.documents.company-attachment', $item) }}" target="_blank" class="btn btn-outline-acc w-100 mt-2">
                                <i class="bi bi-paperclip me-1"></i> View Uploaded Invoice
                            </a>
                        @endif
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
                            <div class="d-flex align-items-center justify-content-between gap-2 py-2" style="{{ !$loop->first ? 'border-top:1px solid #f1f5f9;' : '' }}">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:30px;height:30px;border-radius:8px;background:#ecfdf5;color:#059669;font-size:.85rem">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate" style="font-size:.8rem;color:var(--navy);line-height:1.25">{{ $doc['label'] }}</div>
                                        @if(!empty($doc['meta']))
                                            <div class="text-muted text-truncate" style="font-size:.7rem;line-height:1.2">{{ $doc['meta'] }}</div>
                                        @endif
                                    </div>
                                </div>
                                @if($doc['url'])
                                    <a href="{{ $doc['url'] }}" target="_blank" class="btn btn-sm flex-shrink-0 text-decoration-none fw-semibold"
                                       style="padding:3px 10px;border-radius:999px;font-size:.74rem;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0">
                                        Open <i class="bi bi-box-arrow-up-right ms-1" style="font-size:.65rem"></i>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @php $actCount = count($activity); @endphp
            <div class="sec-card">
                <div class="sec-head d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">Activity</h5>
                    @if($actCount > 5)
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" style="color:var(--acc);font-size:.76rem" id="btnToggleActivity" data-total="{{ $actCount }}">
                            View All ({{ $actCount }})
                        </button>
                    @endif
                </div>
                <div class="sec-body" id="accActivityList">
                    @forelse($activity as $idx => $ev)
                        <div class="acc-act-item{{ $idx >= 5 ? ' d-none acc-act-extra' : '' }}" style="padding:6px 0;{{ $idx > 0 ? 'border-top:1px solid #f1f5f9;' : '' }}">
                            <div class="fw-semibold" style="color:var(--navy);font-size:.8rem;line-height:1.25">{{ $ev['title'] }}</div>
                            <div class="text-muted" style="font-size:.71rem;line-height:1.25;margin-top:1px">{{ $ev['meta'] }}</div>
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

<style>
#modalEditPayoutTerms .input-group > .form-control{
    border:1px solid #cbd5e1 !important;
    border-radius:8px !important;
}
#modalEditPayoutTerms .input-group > .form-control:not(:last-child){
    border-top-right-radius:0 !important;
    border-bottom-right-radius:0 !important;
    border-right:0 !important;
}
#modalEditPayoutTerms .input-group > .form-control:not(:first-child){
    border-top-left-radius:0 !important;
    border-bottom-left-radius:0 !important;
    border-left:0 !important;
}
#modalEditPayoutTerms .input-group > .input-group-text{
    border:1px solid #cbd5e1 !important;
    background:#f8fafc !important;
    color:#475569 !important;
    padding:0 11px !important;
    min-width:36px;
    justify-content:center;
}
#modalEditPayoutTerms .input-group > .input-group-text:last-child{
    border-top-left-radius:0 !important;
    border-bottom-left-radius:0 !important;
    border-top-right-radius:8px !important;
    border-bottom-right-radius:8px !important;
}
#modalEditPayoutTerms .input-group > .input-group-text:first-child{
    border-top-right-radius:0 !important;
    border-bottom-right-radius:0 !important;
    border-top-left-radius:8px !important;
    border-bottom-left-radius:8px !important;
}
</style>
<div class="modal fade" id="modalEditPayoutTerms" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:560px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <form method="POST" action="{{ route('goal.accounts.payout-terms', $item) }}" id="formEditPayoutTerms">
                @csrf
                <div class="modal-header border-bottom px-4 py-3" style="background:#f8fafc;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:32px;height:32px;background:#dcfce7;color:#059669;font-size:.95rem;">
                            <i class="bi bi-sliders2"></i>
                        </span>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" style="font-size:1rem;color:#0f172a;">Add / Update Payout Details</h5>
                            <div class="text-muted" style="font-size:.75rem;">Configure payout rate and tally reference.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    @php
                        $cleanPct = fn ($v) => ($v !== null && $v !== '') ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : '';
                        $modalMaxPayinPct = isset($commercial['payin_pct']) && (float) $commercial['payin_pct'] > 0
                            ? (float) $commercial['payin_pct']
                            : 100;
                        $modalPayinAmt = (float) ($commercial['payin_amt'] ?? $payinSummary['received'] ?? $payinSummary['expected'] ?? 0);
                        $modalNetRev = max(0, round($modalPayinAmt - (float) ($reconciliation['expected'] ?? 0), 2));
                    @endphp
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 rounded-3 mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                        <div>
                            <div class="small text-muted" style="font-size:.72rem;">Pay-in Amount ({{ $cleanPct($commercial['payin_pct'] ?? 0) }}%)</div>
                            <div class="fw-bold" style="color:#065f46;font-size:.98rem;">{{ $inr($modalPayinAmt) }}</div>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted" style="font-size:.72rem;">Remaining (Net Revenue)</div>
                            <div class="fw-bold" id="editModalNetRev" style="color:#0f172a;font-size:.98rem;">{{ $inr($modalNetRev) }}</div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small mb-1" for="editPayoutPct" style="color:#334155;">Payout % <span class="text-danger">*</span> <span class="text-muted fw-normal">(Max {{ $cleanPct($modalMaxPayinPct) }}% Pay-in)</span></label>
                            <div class="input-group">
                                <input type="text" inputmode="decimal" autocomplete="off" name="payout_pct" id="editPayoutPct"
                                       class="form-control js-num-only" required
                                       data-max-pct="{{ $modalMaxPayinPct }}"
                                       value="{{ old('payout_pct', $cleanPct($commercial['payout_pct'] ?? null)) }}" placeholder="e.g. 1.5">
                                <span class="input-group-text bg-light text-muted fw-semibold">%</span>
                            </div>
                            <div id="editPayoutPctErr" style="display:none;color:#dc2626;font-size:.74rem;font-weight:600;margin-top:4px;"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small mb-1" for="editExpectedPayout" style="color:#334155;">Expected Payout <span class="text-muted fw-normal">(Auto)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted fw-semibold">₹</span>
                                <input type="text" name="expected_amount" id="editExpectedPayout"
                                       class="form-control" readonly tabindex="-1"
                                       style="background:#f8fafc;color:#475569;cursor:not-allowed;"
                                       value="{{ old('expected_amount', number_format((float) ($reconciliation['expected'] ?? 0), 2, '.', '')) }}" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small mb-1" for="editTallyRefNo" style="color:#334155;">Tally Reference Number</label>
                            <input type="text" name="tally_reference_no" id="editTallyRefNo" class="form-control" maxlength="120"
                                   value="{{ old('tally_reference_no', $savedTallyRefGlobal) }}" placeholder="Enter Tally reference number">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small mb-1" for="editReferralNote" style="color:#334155;">Note <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text" name="referral_note" id="editReferralNote" class="form-control" maxlength="2000"
                                   value="{{ old('referral_note', $item->referral_note ?? '') }}" placeholder="Optional note">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary px-3" style="border-radius:8px;font-weight:600;" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn px-4 text-white" style="background:#059669;border-color:#059669;border-radius:8px;font-weight:600;">
                        <i class="bi bi-check2-circle me-1"></i> Save Payout Details
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pctEl = document.getElementById('editPayoutPct');
    const amtEl = document.getElementById('editExpectedPayout');
    const baseLoan = {{ (float) ($disb?->amount ?? $loanAmount ?? 0) }};
    function sanitizeDecimalInput(el) {
        let v = String(el.value || '').replace(/[^0-9.]/g, '');
        const parts = v.split('.');
        if (parts.length > 2) v = parts[0] + '.' + parts.slice(1).join('');
        if (parts.length === 2 && parts[1].length > 2) v = parts[0] + '.' + parts[1].slice(0, 2);
        if (el.value !== v) el.value = v;
    }
    function refreshMemberSharePreviews() {
        const expected = parseFloat(String(amtEl?.value || '0').replace(/,/g, '')) || 0;
        document.querySelectorAll('.js-member-share-pct').forEach(function (inp) {
            const uid = inp.getAttribute('data-uid');
            const p = parseFloat(inp.value) || 0;
            const out = document.querySelector('.js-member-share-amt[data-uid="' + uid + '"]');
            if (out) {
                const v = (expected * p / 100);
                out.textContent = '₹ ' + v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        });
    }
    const editForm = document.getElementById('formEditPayoutTerms');
    const pctErrEl = document.getElementById('editPayoutPctErr');
    const netRevEl = document.getElementById('editModalNetRev');
    const modalPayinAmt = {{ (float) ($commercial['payin_amt'] ?? $payinSummary['received'] ?? $payinSummary['expected'] ?? 0) }};
    const savePayoutBtn = editForm ? editForm.querySelector('button[type="submit"]') : null;
    const maxPayinPct = parseFloat(pctEl?.getAttribute('data-max-pct') || '100') || 100;

    function validateEditPayoutPct() {
        if (!pctEl) return true;
        const raw = String(pctEl.value || '').trim();
        let msg = '';
        if (raw === '') {
            msg = 'Payout % is required.';
        } else {
            const p = parseFloat(raw);
            if (!isFinite(p) || p < 0) {
                msg = 'Enter a valid Payout %.';
            } else if (p > maxPayinPct + 0.0001) {
                msg = 'Cannot exceed Pay-in % (' + String(maxPayinPct).replace(/\.00$/, '') + '%).';
            }
        }
        pctEl.classList.toggle('is-invalid', !!msg);
        pctEl.style.borderColor = msg ? '#dc2626' : '';
        if (pctErrEl) {
            pctErrEl.textContent = msg;
            pctErrEl.style.display = msg ? 'block' : 'none';
        }
        if (savePayoutBtn) savePayoutBtn.disabled = !!msg;
        return !msg;
    }

    document.querySelectorAll('#modalEditPayoutTerms .js-num-only').forEach(function (el) {
        el.addEventListener('input', function () {
            sanitizeDecimalInput(el);
            if (el === pctEl && amtEl && baseLoan > 0) {
                const ok = validateEditPayoutPct();
                const p = parseFloat(pctEl.value);
                const expVal = (ok && isFinite(p) && p >= 0) ? +(baseLoan * p / 100).toFixed(2) : 0;
                amtEl.value = expVal.toFixed(2);
                if (netRevEl) {
                    const net = Math.max(0, +(modalPayinAmt - expVal).toFixed(2));
                    netRevEl.textContent = '₹ ' + net.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }
            refreshMemberSharePreviews();
        });
    });

    if (editForm) {
        editForm.addEventListener('submit', function (e) {
            if (!validateEditPayoutPct()) {
                e.preventDefault();
                e.stopPropagation();
                if (pctEl) pctEl.focus();
            }
        });
    }
});
</script>

<div class="modal fade" id="modalReleasePayout" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <form method="POST" action="{{ route('goal.accounts.payout-release', $item) }}">
                @csrf
                <input type="hidden" name="confirm" value="1">
                <div class="modal-header border-bottom px-4 py-3" style="background:#f8fafc;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:34px;height:34px;background:#dcfce7;color:#059669;font-size:1rem;">
                            <i class="bi bi-send-check"></i>
                        </span>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" style="font-size:1rem;color:#0f172a;">Release Payout to Branch</h5>
                            <div class="text-muted" style="font-size:.75rem;">Confirm BM payout request and unlock payout recording.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="p-3 rounded-3 mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <div class="small text-muted" style="font-size:.72rem;">Expected Payout</div>
                                <div class="fw-bold" style="font-size:1.05rem;color:#065f46;">{{ $inr($reconciliation['expected'] ?? 0) }}</div>
                            </div>
                            @if($item->referral_pct !== null)
                                <div class="text-end">
                                    <div class="small text-muted" style="font-size:.72rem;">{{ ($accLeadType ?? '') === 'connector' ? 'Connector Share' : 'Payout Share' }}</div>
                                    <div class="fw-semibold small" style="color:#0f172a;">
                                        {{ $item->referral_name ?: '—' }}
                                        <span class="badge rounded-pill ms-1" style="background:#dcfce7;color:#047857;font-weight:700;">
                                            {{ rtrim(rtrim(number_format((float)$item->referral_pct, 2), '0'), '.') }}%
                                        </span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small mb-1" for="releaseNoteInput" style="color:#334155;">
                            Accounts Note <span class="text-muted fw-normal">(Optional)</span>
                        </label>
                        <textarea name="release_note" id="releaseNoteInput" class="form-control" rows="3"
                                  style="border-radius:10px;border-color:#cbd5e1;"
                                  placeholder="Checked and approved for branch payout"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary px-3" style="border-radius:8px;font-weight:600;" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn px-4 text-white" style="background:#059669;border-color:#059669;border-radius:8px;font-weight:600;">
                        <i class="bi bi-check2-circle me-1"></i> Confirm Release
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalRejectPayout" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <form method="POST" action="{{ route('goal.accounts.payout-reject', $item) }}" id="formRejectPayout" novalidate>
                @csrf
                <div class="modal-header border-bottom px-4 py-3" style="background:#fef2f2;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:34px;height:34px;background:#fee2e2;color:#dc2626;font-size:1rem;">
                            <i class="bi bi-x-octagon"></i>
                        </span>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" style="font-size:1rem;color:#0f172a;">Reject BM Payout Request</h5>
                            <div class="text-muted" style="font-size:.75rem;">Send back to Branch Manager with a reason to revise and resubmit.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div>
                        <label class="form-label fw-semibold small mb-1" for="rejectReasonInput" style="color:#334155;">
                            Rejection Reason <span class="text-danger">*</span>
                        </label>
                        <textarea name="reject_reason" id="rejectReasonInput" class="form-control" rows="3" required maxlength="2000"
                                  style="border-radius:10px;border-color:#cbd5e1;"
                                  placeholder="Explain why the payout request is rejected (e.g. incorrect connector %, bank details mismatch)..."></textarea>
                        <div id="rejectReasonErr" style="display:none;color:#dc2626;font-size:.76rem;font-weight:600;margin-top:4px;"></div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary px-3" style="border-radius:8px;font-weight:600;" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn px-4 text-white" style="background:#dc2626;border:1px solid #dc2626;border-radius:8px;font-weight:600;">
                        <i class="bi bi-x-circle me-1"></i> Confirm Reject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rejForm = document.getElementById('formRejectPayout');
    const rejInput = document.getElementById('rejectReasonInput');
    const rejErr = document.getElementById('rejectReasonErr');
    if (!rejForm || !rejInput) return;

    function clearRejErr() {
        rejInput.classList.remove('is-invalid');
        rejInput.style.borderColor = '#cbd5e1';
        if (rejErr) { rejErr.textContent = ''; rejErr.style.display = 'none'; }
    }

    rejInput.addEventListener('input', clearRejErr);

    rejForm.addEventListener('submit', function (e) {
        if (rejForm.dataset.confirmed === '1') return;
        e.preventDefault();
        const reason = String(rejInput.value || '').trim();
        if (!reason) {
            rejInput.classList.add('is-invalid');
            rejInput.style.borderColor = '#dc2626';
            if (rejErr) {
                rejErr.textContent = 'Rejection reason is required.';
                rejErr.style.display = 'block';
            }
            rejInput.focus();
            return;
        }
        clearRejErr();
        if (window.Swal) {
            window.Swal.fire({
                icon: 'warning',
                title: 'Reject BM Payout Request?',
                text: 'This will reject the payout request and notify the Branch Manager to revise and resubmit.',
                showCancelButton: true,
                confirmButtonText: 'Yes, Reject Request',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#dc2626',
            }).then(function (res) {
                if (res.isConfirmed) {
                    rejForm.dataset.confirmed = '1';
                    rejForm.submit();
                }
            });
        } else if (window.confirm('Are you sure you want to reject this BM payout request?')) {
            rejForm.dataset.confirmed = '1';
            rejForm.submit();
        }
    });
});
</script>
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
    function formatIndianCommaInput(raw) {
        let cleaned = String(raw || '').replace(/[^0-9.]/g, '');
        const firstDot = cleaned.indexOf('.');
        if (firstDot !== -1) {
            cleaned = cleaned.slice(0, firstDot + 1) + cleaned.slice(firstDot + 1).replace(/\./g, '');
        }
        const parts = cleaned.split('.');
        const intPart = parts[0] || '';
        const decPart = parts.length > 1 ? '.' + parts[1].slice(0, 2) : '';
        if (intPart === '') return decPart ? '0' + decPart : '';
        const formattedInt = Number(intPart).toLocaleString('en-IN');
        return formattedInt + decPart;
    }
    const loanAmountEl = document.getElementById('bankLoanAmount');
    if (loanAmountEl) {
        if (loanAmountEl.value) {
            loanAmountEl.value = formatIndianCommaInput(loanAmountEl.value);
        }
        loanAmountEl.addEventListener('input', () => {
            loanAmountEl.value = formatIndianCommaInput(loanAmountEl.value);
            recalc();
        });
        loanAmountEl.closest('form')?.addEventListener('submit', () => {
            loanAmountEl.value = String(loanAmountEl.value || '').replace(/,/g, '').trim();
        });
    }
    function currentLoanAmount() {
        const raw = String(document.getElementById('bankLoanAmount')?.value || '').replace(/,/g, '');
        const entered = parseFloat(raw);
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

    function showStep(key, shouldScroll) {
        const panels = document.querySelectorAll('[data-step-panel]');
        const items = document.querySelectorAll('#accStepper .st-item[data-step]');
        let targetPanel = null;
        panels.forEach(p => {
            const match = p.getAttribute('data-step-panel') === key;
            p.style.display = match ? '' : 'none';
            if (match) targetPanel = p;
        });
        items.forEach(it => {
            const match = it.getAttribute('data-step') === key;
            it.classList.toggle('is-current', match);
            it.setAttribute('aria-current', match ? 'step' : 'false');
        });
        if (shouldScroll && targetPanel) {
            targetPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    document.querySelectorAll('#accStepper .st-item[data-step]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.disabled) return;
            const key = btn.getAttribute('data-step');
            if (key) showStep(key, false);
        });
    });

    document.getElementById('btnShowBankStep')?.addEventListener('click', () => {
        showStep('bank', true);
    });
    document.getElementById('btnBackToBank')?.addEventListener('click', () => {
        showStep('bank', true);
    });

    const suggestedNo = @json($suggestedCompanyInvoiceNo ?? '');
    document.getElementById('btnRefreshInvoiceNo')?.addEventListener('click', () => {
        const el = document.getElementById('company_invoice_number');
        if (el && suggestedNo) el.value = suggestedNo;
    });

    function submitCompany(mode) {
        const form = document.getElementById('formCompanyInvoice');
        const modeEl = document.getElementById('companyMode');
        if (!form || !modeEl) return;
        modeEl.value = mode;
        if (!form.reportValidity()) return;
        form.submit();
    }
    document.getElementById('btnCompanyDraft')?.addEventListener('click', () => submitCompany('draft'));
    document.getElementById('btnCompanyContinue')?.addEventListener('click', () => submitCompany('prepare'));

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

    // Activity View All / Show Less toggle
    document.getElementById('btnToggleActivity')?.addEventListener('click', function () {
        const list = document.getElementById('accActivityList');
        const extras = document.querySelectorAll('#accActivityList .acc-act-extra');
        const expanded = this.getAttribute('data-expanded') === '1';
        extras.forEach(el => el.classList.toggle('d-none', expanded));
        if (list) {
            list.style.maxHeight = expanded ? '' : '320px';
            list.style.overflowY = expanded ? '' : 'auto';
        }
        this.setAttribute('data-expanded', expanded ? '0' : '1');
        this.textContent = expanded ? ('View All (' + (this.getAttribute('data-total') || '') + ')') : 'Show Less';
    });

    // Download dropdown
    const dd = document.getElementById('accDownloadDd');
    document.getElementById('accDownloadBtn')?.addEventListener('click', (e) => {
        e.stopPropagation();
        dd?.classList.toggle('open');
    });
    document.addEventListener('click', () => dd?.classList.remove('open'));

    const payinAmountEl = document.getElementById('payinAmount');
    payinAmountEl?.addEventListener('input', function () {
        let v = this.value.replace(/[^0-9.]/g, '');
        const parts = v.split('.');
        if (parts.length > 2) v = parts[0] + '.' + parts.slice(1).join('');
        if (parts.length === 2 && parts[1].length > 2) v = parts[0] + '.' + parts[1].slice(0, 2);
        if (this.value !== v) this.value = v;
    });
    document.getElementById('btnPayinFull')?.addEventListener('click', function () {
        if (!payinAmountEl) return;
        payinAmountEl.value = this.getAttribute('data-full') || '';
        payinAmountEl.focus();
    });

    document.getElementById('btnPayinSubmit')?.addEventListener('click', function () {
        const form = document.getElementById('formPayin');
        if (!form?.reportValidity()) return;
        const amt = parseFloat(document.getElementById('payinAmount')?.value || '0');
        const outstandingAfter = Math.max(0, payinExpected - (payinReceived + amt));
        if (outstandingAfter <= tol) {
            if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
                Swal.fire({
                    icon: 'question',
                    title: 'Confirm Pay-in Completed',
                    text: 'This payment fully settles the expected pay-in. Confirm to mark Pay-in as Completed.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Mark Completed',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#009b80',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true,
                }).then((res) => {
                    if (res.isConfirmed) {
                        document.getElementById('payinMarkCompleted').value = '1';
                        form.submit();
                    }
                });
            } else {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPayinComplete')).show();
            }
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
            if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
                Swal.fire({
                    icon: 'question',
                    title: 'Confirm Payout Completed',
                    text: 'This payment settles the expected payout. Confirm to mark Payout as Completed.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Mark Completed',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#009b80',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true,
                }).then((res) => {
                    if (res.isConfirmed) {
                        document.getElementById('payoutMarkCompleted').value = '1';
                        form.submit();
                    }
                });
            } else {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPayoutComplete')).show();
            }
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
