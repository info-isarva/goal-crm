@extends('layouts.app')

@php
    $f = $dash['filters'] ?? [];
    $opts = $dash['filter_options'] ?? [];
    $reports = $dash['mis_register'] ?? [];
    $counts = [
        'all' => count($reports),
        'branch_cases' => collect($reports)->where('group', 'branch_cases')->count(),
        'leads_activity' => collect($reports)->where('group', 'leads_activity')->count(),
        'disbursement_payin' => collect($reports)->where('group', 'disbursement_payin')->count(),
        'revenue_payouts' => collect($reports)->where('group', 'revenue_payouts')->count(),
        'targets_performance' => collect($reports)->where('group', 'targets_performance')->count(),
    ];
    $dateFromLabel = !empty($f['date_from']) ? \Carbon\Carbon::parse($f['date_from'])->format('d M Y') : '';
    $dateToLabel = !empty($f['date_to']) ? \Carbon\Carbon::parse($f['date_to'])->format('d M Y') : '';
    $dateRangeLabel = trim($dateFromLabel.($dateFromLabel && $dateToLabel ? ' - ' : '').$dateToLabel);
@endphp

@push('styles')
@include('goal.partials.pd_hub_styles')
<style>
.mis-page{color:#1e293b}
.mis-page.container-fluid{padding:.85rem 1rem 1.1rem !important}
.mis-page .mis-hero{
    display:flex;flex-wrap:nowrap;align-items:center;justify-content:space-between;
    gap:.75rem 1rem;margin-bottom:.65rem;width:100%
}
.mis-page .mis-hero-actions{flex:0 0 auto;margin-left:auto;padding-top:0}
.mis-page .mis-hero-left{display:flex;align-items:flex-start;gap:12px;min-width:0}
.mis-page .mis-hero-ico{
    width:42px;height:42px;border-radius:10px;flex:0 0 auto;margin-top:1px;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--theme-primary);color:#fff;font-size:1.2rem;
    box-shadow:0 6px 14px var(--theme-primary-ring)
}
.mis-page .mis-title{margin:0;font-size:1.4rem;font-weight:800;color:#0f172a;letter-spacing:-.02em;line-height:1.2}
.mis-page .mis-sub{margin:.25rem 0 0;color:#64748b;font-size:.84rem;line-height:1.35;max-width:40rem}
.mis-page .mis-crumbs{
    display:flex;flex-wrap:wrap;align-items:center;gap:5px;margin:.4rem 0 0;
    padding:0;list-style:none;font-size:.75rem;color:#64748b
}
.mis-page .mis-crumbs a{color:var(--theme-primary);text-decoration:none;font-weight:600}
.mis-page .mis-crumbs a:hover{text-decoration:underline}
.mis-page .mis-crumbs .sep{opacity:.45}
.mis-page .mis-hero-actions{display:flex;flex-wrap:nowrap;gap:8px;align-items:center}
.mis-page .mis-link-btn{
    height:36px;padding:0 12px;border-radius:8px;font-size:.8rem;font-weight:700;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;background:#fff;
    border:1.5px solid var(--theme-primary);color:var(--theme-primary)
}
.mis-page .mis-link-btn:hover{background:rgba(0,0,0,.03);color:var(--theme-primary)}
.mis-page .mis-link-btn.primary{
    border:0;background:var(--theme-primary);color:#fff;box-shadow:0 4px 12px var(--theme-primary-ring)
}
.mis-page .mis-link-btn.primary:hover{color:#fff;filter:brightness(1.05)}

.mis-page .mis-filters{
    display:flex;flex-wrap:nowrap;align-items:flex-end;gap:8px;
    margin-bottom:.55rem;padding:10px 12px;width:100%;
    background:#fff;border:1px solid #e2e8f0;border-radius:12px;
    box-shadow:0 2px 8px rgba(148,163,184,.06);box-sizing:border-box
}
.mis-page .mis-filters > div{min-width:0;display:flex;flex-direction:column;justify-content:flex-end}
.mis-page .mis-filters > .mis-f-fy{flex:0 0 150px;min-width:150px}
.mis-page .mis-filters > .mis-f-fy .form-select{
    text-overflow:clip;overflow:visible;white-space:nowrap;padding-right:1.75rem
}
.mis-page .mis-filters > .mis-f-date{flex:1 1 200px;max-width:240px}
.mis-page .mis-filters > .mis-f-region,
.mis-page .mis-filters > .mis-f-cluster,
.mis-page .mis-filters > .mis-f-branch,
.mis-page .mis-filters > .mis-f-product{flex:1 1 0;min-width:108px}
.mis-page .mis-filters label{
    display:block;font-size:.65rem;font-weight:700;color:#64748b;margin:0 0 4px;
    text-transform:uppercase;letter-spacing:.03em;line-height:1;height:12px
}
.mis-page .mis-filters .form-control,.mis-page .mis-filters .form-select,
.mis-page .mis-filters .flatpickr-input,.mis-page .mis-filters .form-control.input{
    width:100%;min-height:36px !important;height:36px !important;border-radius:8px;border:1px solid #d1d5db;
    font-size:.8rem;background:#fff;color:#0f172a;box-sizing:border-box;padding:.35rem .65rem;line-height:1.2
}
.mis-page .mis-date-wrap{position:relative;width:100%}
.mis-page .mis-date-wrap .bi-calendar3{
    position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem;pointer-events:none;z-index:2
}
.mis-page .mis-date-wrap .form-control,
.mis-page .mis-date-wrap .flatpickr-input,
.mis-page .mis-date-wrap .form-control.input{padding-left:32px !important}
.mis-page .mis-date-wrap .flatpickr-wrapper{width:100%;display:block}
.mis-page .mis-filter-actions{
    flex:0 0 auto;display:flex;flex-direction:column;justify-content:flex-end;margin-left:2px
}
.mis-page .mis-filter-actions .mis-filter-actions-row{
    display:flex;gap:6px;align-items:center;height:36px;white-space:nowrap
}
.mis-page .mis-btn-apply{
    height:36px;padding:0 14px;border-radius:8px;border:0;background:var(--theme-primary);color:#fff;
    font-size:.8rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:6px;
    box-shadow:0 4px 10px var(--theme-primary-ring)
}
.mis-page .mis-btn-apply:hover{filter:brightness(1.05);color:#fff}
.mis-page .mis-btn-reset{
    height:36px;padding:0 12px;border-radius:8px;border:1.5px solid var(--theme-primary);background:#fff;
    color:var(--theme-primary);font-size:.8rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:6px;text-decoration:none
}
.mis-page .mis-btn-reset:hover{background:rgba(0,0,0,.03);color:var(--theme-primary)}

.mis-page .mis-cat-row{
    display:flex;flex-wrap:nowrap;align-items:center;justify-content:space-between;
    gap:14px;margin:0 0 .65rem;width:100%;min-height:44px
}
.mis-page .mis-cat-label{
    margin:0;font-size:.92rem;font-weight:800;color:#0f172a;letter-spacing:-.01em;white-space:nowrap;flex:0 0 auto
}
.mis-page .mis-tabs{
    display:inline-flex;flex-wrap:nowrap;align-items:stretch;gap:0;margin:0 0 0 auto;padding:3px;
    background:#fff;border:1px solid #e2e8f0;border-radius:999px;
    box-shadow:0 1px 2px rgba(15,23,42,.03);overflow:hidden;flex:0 0 auto;max-width:100%
}
.mis-page .mis-tab{
    position:relative;display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:36px;
    padding:.4rem 1.1rem;border-radius:999px;border:0;background:transparent;
    color:#0f172a;font-size:.82rem;font-weight:700;cursor:pointer;line-height:1;white-space:nowrap
}
.mis-page .mis-tab + .mis-tab::before{
    content:'';position:absolute;left:0;top:22%;bottom:22%;width:1px;background:#e2e8f0;pointer-events:none
}
.mis-page .mis-tab.active::before,
.mis-page .mis-tab.active + .mis-tab::before{opacity:0}
.mis-page .mis-tab i{font-size:.95rem;opacity:.9}
.mis-page .mis-tab .n{
    font-weight:700;opacity:.85;font-variant-numeric:tabular-nums
}
.mis-page .mis-tab.active{
    background:var(--theme-primary);color:#fff;
    box-shadow:0 4px 12px var(--theme-primary-ring);z-index:1
}
.mis-page .mis-tab.active .n{opacity:1}
.mis-page .mis-tab:not(.active):hover{color:var(--theme-primary)}

.mis-page .mis-grid{
    display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px
}
.mis-page .mis-card{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;padding:20px;
    box-shadow:0 4px 14px rgba(148,163,184,.10);display:flex;flex-direction:column;
    min-height:100%;transition:box-shadow .15s ease
}
.mis-page .mis-card:hover{box-shadow:0 8px 22px rgba(15,23,42,.08)}
.mis-page .mis-card-top{
    display:flex;align-items:flex-start;gap:12px;margin:0 0 18px
}
.mis-page .mis-card-ico{
    width:40px;height:40px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;
    font-size:1.1rem;flex:0 0 auto
}
.mis-page .mis-card-ico.t-green{background:#dcfce7;color:#16a34a}
.mis-page .mis-card-ico.t-blue{background:#dbeafe;color:#2563eb}
.mis-page .mis-card-ico.t-indigo{background:#e0e7ff;color:#4f46e5}
.mis-page .mis-card-ico.t-teal{background:#ccfbf1;color:#0d9488}
.mis-page .mis-card-ico.t-amber{background:#ffedd5;color:#ea580c}
.mis-page .mis-card-ico.t-rose{background:#ffe4e6;color:#e11d48}
.mis-page .mis-card-ico.t-purple{background:#f3e8ff;color:#9333ea}
.mis-page .mis-card-ico.t-cyan{background:#cffafe;color:#0891b2}
.mis-page .mis-card-ico.t-slate{background:#e2e8f0;color:#475569}
.mis-page .mis-card-ico.t-orange{background:#ffedd5;color:#c2410c}
.mis-page .mis-card-heading{flex:1 1 auto;min-width:0;padding-right:4px}
.mis-page .mis-card-title{
    margin:0 0 6px;font-size:1.02rem;font-weight:800;color:#0f172a;line-height:1.25;letter-spacing:-.01em
}
.mis-page .mis-card-desc{
    margin:0;color:#64748b;font-size:.82rem;line-height:1.5;font-weight:500
}
.mis-page .mis-info{
    width:22px;height:22px;border-radius:999px;border:0;background:transparent;color:#94a3b8;
    display:inline-flex;align-items:center;justify-content:center;cursor:help;flex:0 0 auto;
    padding:0;margin:2px 0 0;line-height:1;font-size:1rem
}
.mis-page .mis-info:hover{color:#64748b}
.mis-page .mis-card-actions{
    display:flex;flex-wrap:nowrap;align-items:center;justify-content:center;gap:8px;margin-top:auto
}
.mis-page .mis-act{
    height:30px;padding:0 11px;border-radius:7px;border:1.5px solid var(--theme-primary);
    background:#fff;color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;gap:5px;
    font-size:.72rem;font-weight:700;text-decoration:none;cursor:pointer;line-height:1;
    flex:0 0 auto;width:auto;box-shadow:none
}
.mis-page .mis-act i{font-size:.82rem;color:inherit}
.mis-page .mis-act:hover{
    background:var(--theme-primary);border-color:var(--theme-primary);color:#fff
}
.mis-page .mis-act:focus{outline:none;box-shadow:0 0 0 3px var(--theme-primary-ring)}
.mis-page .mis-act.is-disabled{opacity:.45;pointer-events:none}
.mis-page .mis-dl-drop{position:relative}
.mis-page .mis-export-menu{
    min-width:210px;padding:.4rem 0;border-radius:12px;border:1px solid #e2e8f0;
    box-shadow:0 12px 28px rgba(15,23,42,.12);font-size:.82rem
}
.mis-page .mis-export-menu .dropdown-header{
    font-size:.66rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.04em;padding:.35rem .9rem .1rem
}
.mis-page .mis-export-menu .dropdown-item{
    display:flex;align-items:center;gap:8px;padding:.55rem .9rem;font-weight:600;min-height:38px
}
.mis-page .mis-export-menu .dropdown-item i{font-size:1rem}
.mis-page .mis-empty{
    grid-column:1/-1;padding:2rem 1rem;text-align:center;color:#94a3b8;
    background:#fff;border:1px dashed #cbd5e1;border-radius:12px;font-weight:650
}

@media (max-width:1200px){
    .mis-page .mis-filters{flex-wrap:wrap}
    .mis-page .mis-filters > .mis-f-fy,
    .mis-page .mis-filters > .mis-f-date,
    .mis-page .mis-filters > .mis-f-region,
    .mis-page .mis-filters > .mis-f-cluster,
    .mis-page .mis-filters > .mis-f-branch,
    .mis-page .mis-filters > .mis-f-product{flex:1 1 calc(33.333% - 8px);max-width:none}
    .mis-page .mis-filter-actions{margin-left:auto}
}
@media (max-width:991.98px){
    .mis-page .mis-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
    .mis-page .mis-filters > .mis-f-fy,
    .mis-page .mis-filters > .mis-f-date,
    .mis-page .mis-filters > .mis-f-region,
    .mis-page .mis-filters > .mis-f-cluster,
    .mis-page .mis-filters > .mis-f-branch,
    .mis-page .mis-filters > .mis-f-product{flex:1 1 calc(50% - 8px)}
}
@media (max-width:767.98px){
    .mis-page.container-fluid{padding:.65rem .6rem 1rem !important}
    .mis-page .mis-title{font-size:1.2rem}
    .mis-page .mis-filters{flex-direction:column;align-items:stretch}
    .mis-page .mis-filters > .mis-f-fy,
    .mis-page .mis-filters > .mis-f-date,
    .mis-page .mis-filters > .mis-f-region,
    .mis-page .mis-filters > .mis-f-cluster,
    .mis-page .mis-filters > .mis-f-branch,
    .mis-page .mis-filters > .mis-f-product{flex:1 1 auto;max-width:none;width:100%}
    .mis-page .mis-filter-actions{width:100%;margin-left:0}
    .mis-page .mis-filter-actions .mis-filter-actions-row{display:grid;grid-template-columns:1.35fr 1fr;width:100%}
    .mis-page .mis-btn-apply,.mis-page .mis-btn-reset{width:100%}
    .mis-page .mis-grid{grid-template-columns:1fr}
    .mis-page .mis-hero{flex-wrap:wrap;align-items:flex-start}
    .mis-page .mis-hero-actions{width:100%;margin-left:0}
    .mis-page .mis-link-btn{flex:1 1 calc(50% - 4px);justify-content:center}
    .mis-page .mis-cat-row{flex-wrap:wrap;gap:8px}
    .mis-page .mis-tabs{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
    .mis-page .mis-tab{flex:0 0 auto;padding:.4rem .85rem;font-size:.78rem}
}

/* Schedule Report modal */
#gaScheduleModal .modal-dialog{max-width:980px}
.ga-sched-modal{border:0;border-radius:16px;overflow:hidden;box-shadow:0 24px 48px rgba(15,23,42,.18)}
.ga-sched-head{border-bottom:1px solid #eef2f7;padding:1.05rem 1.25rem;background:#fff;display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
.ga-sched-head-left{display:flex;align-items:flex-start;gap:12px;min-width:0;flex:1 1 auto}
.ga-sched-ico{width:44px;height:44px;border-radius:12px;background:var(--theme-primary);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.2rem;flex:0 0 auto;box-shadow:0 8px 16px var(--theme-primary-ring)}
.ga-sched-head .modal-title{margin:0;font-size:1.2rem;font-weight:800;color:#0f172a;line-height:1.2}
.ga-sched-sub{margin:.28rem 0 0;color:#64748b;font-size:.84rem;line-height:1.35}
.ga-sched-body{padding:1.1rem 1.25rem;background:#f8fafc;max-height:min(72vh,640px);overflow:auto}
.ga-sched-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(250px,.78fr);gap:18px;align-items:start}
.ga-sched-main{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:1.05rem 1.1rem 1.15rem;box-shadow:0 4px 12px rgba(148,163,184,.06)}
.ga-sched-field{margin:0 0 .95rem}
.ga-sched-field-last{margin-bottom:0}
.ga-sched-field > label,.ga-date-col > label{display:block;font-size:.78rem;font-weight:750;color:#334155;margin:0 0 6px}
.ga-sched-field .req,.ga-date-col .req{color:#dc2626}
.ga-sched-field .form-control,.ga-sched-field .form-select,.ga-dp .form-control{width:100%;min-height:42px;height:42px;border-radius:10px;border:1px solid #d1d5db;font-size:.86rem;color:#0f172a;background:#fff;box-sizing:border-box}
.ga-sched-field .form-control:focus,.ga-sched-field .form-select:focus,.ga-dp .form-control:focus{border-color:var(--theme-primary);box-shadow:0 0 0 3px var(--theme-primary-ring)}
.ga-freq-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.ga-freq-card{margin:0;cursor:pointer;position:relative}
.ga-freq-card input{position:absolute;opacity:0;pointer-events:none}
.ga-freq-face{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:64px;padding:.55rem .4rem;border:1.5px solid #e2e8f0;border-radius:12px;background:#fff;font-size:.78rem;font-weight:750;color:#334155;transition:all .15s;position:relative}
.ga-freq-ico{font-size:1.05rem;color:#64748b}
.ga-freq-check{display:none;position:absolute;top:6px;right:6px;color:var(--theme-primary);font-size:.9rem}
.ga-freq-card input:checked + .ga-freq-face{border-color:var(--theme-primary);background:#ecfdf5;color:#0f766e;box-shadow:0 0 0 3px rgba(13,148,136,.12)}
.ga-freq-card input:checked + .ga-freq-face .ga-freq-check{display:inline}
.ga-freq-card input:checked + .ga-freq-face .ga-freq-ico{color:var(--theme-primary)}
.ga-weekday-row{display:flex;flex-wrap:wrap;gap:8px}
.ga-chip{margin:0;cursor:pointer;position:relative}
.ga-chip input{position:absolute;opacity:0;pointer-events:none}
.ga-chip span{display:inline-flex;align-items:center;justify-content:center;min-width:42px;height:34px;padding:0 10px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;font-size:.78rem;font-weight:700;color:#475569}
.ga-chip input:checked + span{border-color:var(--theme-primary);background:#ecfdf5;color:#0f766e}
.ga-time-wrap{position:relative}
.ga-time-wrap > i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.95rem;z-index:1;pointer-events:none}
.ga-time-wrap .form-select{padding-left:36px}
.ga-date-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto;gap:12px;align-items:end}
.ga-date-col{min-width:0}
.ga-date-check{padding-bottom:8px;white-space:nowrap}
.ga-dp{position:relative}
.ga-dp .form-control,.ga-dp .flatpickr-input,.ga-dp .form-control.input,.ga-dp input.flatpickr-alt{width:100%;min-height:42px;height:42px;padding-right:38px;cursor:pointer;background:#fff;border-radius:10px;border:1px solid #d1d5db;font-size:.86rem;color:#0f172a;box-sizing:border-box}
.ga-dp > i{position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:1rem;pointer-events:none;z-index:2}
.ga-dp.is-disabled{opacity:.55;pointer-events:none}
.ga-dp.is-disabled input{background:#f8fafc}
.ga-check{display:inline-flex;align-items:center;gap:8px;font-size:.82rem;font-weight:650;color:#334155;cursor:pointer;user-select:none;margin:0}
.ga-check input{width:16px;height:16px;accent-color:var(--theme-primary);margin:0}
.ga-format-row{display:flex;flex-wrap:nowrap;gap:18px;align-items:center}
.ga-format-opt{display:inline-flex;align-items:center;gap:8px;margin:0;cursor:pointer;position:relative;font-size:.84rem;font-weight:700;color:#334155}
.ga-format-opt input{position:absolute;opacity:0;pointer-events:none}
.ga-format-dot{width:16px;height:16px;border-radius:50%;border:2px solid #cbd5e1;background:#fff;flex:0 0 auto;position:relative}
.ga-format-opt input:checked ~ .ga-format-dot{border-color:var(--theme-primary);background:var(--theme-primary);box-shadow:inset 0 0 0 3px #fff}
.ga-format-opt i{font-size:1.05rem;color:#64748b}
.ga-format-opt input:checked ~ i{color:var(--theme-primary)}
.ga-format-opt input:checked ~ span{color:#0f766e}
.ga-recipient-box{border:1px solid #d1d5db;border-radius:10px;padding:8px 10px;min-height:42px;background:#fff;display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.ga-recipient-box:focus-within{border-color:var(--theme-primary);box-shadow:0 0 0 3px var(--theme-primary-ring)}
.ga-recipient-tags{display:flex;flex-wrap:wrap;gap:6px}
.ga-recipient-tag{display:inline-flex;align-items:center;gap:6px;padding:.28rem .6rem;border-radius:999px;background:#ecfdf5;color:#0f766e;font-size:.76rem;font-weight:700;border:1px solid #a7f3d0}
.ga-recipient-tag button{border:0;background:transparent;color:#0f766e;padding:0;line-height:1;cursor:pointer;font-size:.9rem}
.ga-recipient-input{border:0;outline:0;flex:1 1 160px;min-width:140px;font-size:.84rem;padding:.2rem;background:transparent}
.ga-sched-side{display:flex;flex-direction:column;gap:12px;position:sticky;top:0}
.ga-sched-summary{background:#ecfdf5;border:1px solid #a7f3d0;border-radius:14px;padding:1rem 1.05rem}
.ga-sched-summary h6{margin:0 0 .85rem;font-size:.9rem;font-weight:800;color:#065f46}
.ga-sum-list{margin:0;display:flex;flex-direction:column;gap:10px}
.ga-sum-list > div{display:grid;grid-template-columns:92px minmax(0,1fr);gap:8px;align-items:start;font-size:.8rem}
.ga-sum-list dt{margin:0;font-weight:650;color:#64748b}
.ga-sum-list dd{margin:0;font-weight:750;color:#0f172a;word-break:break-word}
.ga-sched-info{display:flex;align-items:flex-start;gap:8px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:.85rem .9rem;color:#1e40af;font-size:.76rem;line-height:1.45}
.ga-sched-info i{flex:0 0 auto;margin-top:1px}
.ga-sched-info p{margin:0}
.ga-sched-foot{border-top:1px solid #eef2f7;padding:.9rem 1.25rem;gap:10px;background:#fff;display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.ga-sched-manage-link{font-size:.8rem;font-weight:700;color:#2563eb;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.ga-sched-manage-link:hover{text-decoration:underline;color:#1d4ed8}
.ga-sched-cancel{height:42px;border-radius:10px;font-weight:700;padding:0 16px}
.ga-sched-submit{background:var(--theme-primary);border-color:var(--theme-primary);color:#fff;font-weight:700;display:inline-flex;align-items:center;gap:7px;border-radius:10px;height:42px;padding:0 16px}
.ga-sched-submit:hover{filter:brightness(1.05);color:#fff;background:var(--theme-primary)}
#gaScheduleModal .flatpickr-calendar{box-shadow:0 12px 28px rgba(15,23,42,.16);border:1px solid #e2e8f0}
@media (max-width:991.98px){
    .ga-sched-grid{grid-template-columns:1fr}
    .ga-sched-side{position:static}
    .ga-freq-grid{grid-template-columns:1fr 1fr}
    .ga-date-row{grid-template-columns:1fr 1fr;gap:10px}
    .ga-date-check{grid-column:1 / -1;padding-bottom:0}
}
</style>
@endpush

@section('content')
<div class="container-fluid pd-page mis-page">
    <div class="mis-hero">
        <div class="mis-hero-left">
            <span class="mis-hero-ico" aria-hidden="true"><i class="bi bi-file-earmark-bar-graph-fill"></i></span>
            <div>
                <h1 class="mis-title">MIS Reports</h1>
                <p class="mis-sub">
                    @if(in_array($dash['role_key'] ?? '', ['sm', 'jsm', 'ssm'], true))
                        Your sales pipeline reports — leads, cases, visits, disbursement and targets (own data only).
                    @else
                        Standard and management reports for leads, processing, disbursement, revenue and payout.
                    @endif
                </p>
                <ul class="mis-crumbs">
                    <li><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="sep">›</li>
                    <li><a href="{{ route('goal.analytics') }}">Analytics / MIS Reports</a></li>
                    <li class="sep">›</li>
                    <li>MIS Reports</li>
                </ul>
            </div>
        </div>
        <div class="mis-hero-actions">
            <a class="mis-link-btn primary" href="{{ route('goal.analytics', request()->except('section')) }}">
                <i class="bi bi-speedometer2"></i> Analytics Dashboard
            </a>
        </div>
    </div>

    @if(!empty($dash['load_error']))
        <div class="alert alert-warning">{{ $dash['load_error'] }}</div>
    @endif

    <style>
        .mis-layout {
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            gap: 1.25rem;
            align-items: start;
        }
        .mis-cat-sidebar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1rem .85rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
            position: sticky;
            top: 1rem;
        }
        .mis-side-group-lbl {
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #94a3b8;
            padding: .35rem .65rem .45rem;
        }
        .mis-side-list {
            display: flex;
            flex-direction: column;
            gap: .25rem;
        }
        .mis-cat-sidebar .mis-tab {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            padding: .55rem .75rem;
            border-radius: 9px;
            border: 1px solid transparent;
            background: transparent;
            color: #334155;
            font-size: .84rem;
            font-weight: 600;
            text-align: left;
            transition: all .15s ease;
        }
        .mis-cat-sidebar .mis-tab:hover {
            background: #f8fafc;
            color: #0f172a;
        }
        .mis-cat-sidebar .mis-tab.active {
            background: #ecfdf5;
            color: #047857;
            border-color: #a7f3d0;
        }
        .mis-cat-sidebar .mis-tab .mis-tab-lbl {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
        }
        .mis-cat-sidebar .mis-tab .n {
            font-size: .74rem;
            font-weight: 700;
            padding: .12rem .5rem;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
        }
        .mis-cat-sidebar .mis-tab.active .n {
            background: #059669;
            color: #ffffff;
        }
        .mis-layout #misReportGrid {
            display: flex !important;
            flex-direction: column !important;
            gap: 0 !important;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
            overflow: visible;
        }
        .mis-layout #misReportGrid .mis-card {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: .75rem !important;
            padding: .5rem .9rem !important;
            border: 0 !important;
            border-bottom: 1px solid #f1f5f9 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
            transition: background .15s ease;
        }
        .mis-layout #misReportGrid .mis-card:first-child {
            border-radius: 14px 14px 0 0 !important;
        }
        .mis-layout #misReportGrid .mis-card:last-child {
            border-bottom: 0 !important;
            border-radius: 0 0 14px 14px !important;
        }
        .mis-layout #misReportGrid .mis-card:hover {
            background: #f0fdf4 !important;
            transform: none !important;
        }
        .mis-layout #misReportGrid .mis-row-link:hover .mis-card-title {
            color: #059669 !important;
        }
        .mis-layout #misReportGrid .mis-card-top {
            flex: 1;
            min-width: 0;
            margin-bottom: 0 !important;
            align-items: center !important;
            gap: .6rem !important;
        }
        .mis-layout #misReportGrid .mis-card-ico {
            width: 30px !important;
            height: 30px !important;
            font-size: .85rem !important;
            border-radius: 8px !important;
        }
        .mis-layout #misReportGrid .mis-card-title {
            font-size: .84rem !important;
            line-height: 1.2 !important;
            margin-bottom: 1px !important;
        }
        .mis-layout #misReportGrid .mis-card-desc {
            margin-bottom: 0 !important;
            font-size: .72rem !important;
            line-height: 1.25 !important;
        }
        .mis-layout #misReportGrid .mis-card[hidden] {
            display: none !important;
        }
        .mis-layout #misReportGrid .mis-info {
            display: none !important;
        }
        .mis-fav-btn {
            border: 0;
            background: transparent;
            color: #cbd5e1;
            font-size: .88rem;
            padding: .15rem .25rem;
            border-radius: 6px;
            cursor: pointer;
            transition: color .15s ease, transform .15s ease;
            flex-shrink: 0;
        }
        .mis-fav-btn:hover {
            color: #f59e0b;
            transform: scale(1.1);
        }
        .mis-fav-btn.is-fav {
            color: #f59e0b;
        }
        .mis-layout #misReportGrid .mis-card-actions {
            flex-shrink: 0;
            margin-top: 0 !important;
            padding-top: 0 !important;
            border-top: 0 !important;
            justify-content: flex-end !important;
            gap: .35rem !important;
        }
        .mis-layout #misReportGrid .mis-card-actions .mis-act {
            padding: .3rem .6rem !important;
            font-size: .7rem !important;
            border-radius: 7px !important;
        }
        @media (max-width: 767px) {
            .mis-layout #misReportGrid .mis-card {
                flex-direction: column !important;
                align-items: flex-start !important;
            }
        }
        @media (max-width: 991px) {
            .mis-layout {
                grid-template-columns: 1fr;
            }
            .mis-cat-sidebar {
                position: static;
            }
        }
    </style>

    <div class="mis-layout">
        <aside class="mis-cat-sidebar" role="tablist" aria-label="Report Categories">
            <div class="mis-side-group-lbl">General</div>
            <div class="mis-side-list mb-2">
                <button type="button" class="mis-tab active" data-mis-group="all">
                    <span class="mis-tab-lbl"><i class="bi bi-grid-fill"></i> All Reports</span>
                    <span class="n">{{ $counts['all'] }}</span>
                </button>
                <button type="button" class="mis-tab" data-mis-group="favorites">
                    <span class="mis-tab-lbl"><i class="bi bi-star-fill" style="color:#f59e0b;"></i> Favorites</span>
                    <span class="n" id="misFavCount">0</span>
                </button>
                <button type="button" class="mis-tab" data-mis-group="recent">
                    <span class="mis-tab-lbl"><i class="bi bi-clock-history" style="color:#0284c7;"></i> Recent</span>
                    <span class="n" id="misRecentCount">0</span>
                </button>
            </div>
            <div class="mis-side-group-lbl mt-2 pt-2 border-top">Report Category</div>
            <div class="mis-side-list">
                <button type="button" class="mis-tab" data-mis-group="branch_cases">
                    <span class="mis-tab-lbl"><i class="bi bi-building-check"></i> Branch &amp; Case MIS</span>
                    <span class="n">{{ $counts['branch_cases'] }}</span>
                </button>
                <button type="button" class="mis-tab" data-mis-group="leads_activity">
                    <span class="mis-tab-lbl"><i class="bi bi-people"></i> Leads &amp; Activity</span>
                    <span class="n">{{ $counts['leads_activity'] }}</span>
                </button>
                <button type="button" class="mis-tab" data-mis-group="disbursement_payin">
                    <span class="mis-tab-lbl"><i class="bi bi-cash-stack"></i> Disbursement &amp; Pay-in</span>
                    <span class="n">{{ $counts['disbursement_payin'] }}</span>
                </button>
                <button type="button" class="mis-tab" data-mis-group="revenue_payouts">
                    <span class="mis-tab-lbl"><i class="bi bi-wallet2"></i> Revenue &amp; Payouts</span>
                    <span class="n">{{ $counts['revenue_payouts'] }}</span>
                </button>
                <button type="button" class="mis-tab" data-mis-group="targets_performance">
                    <span class="mis-tab-lbl"><i class="bi bi-bullseye"></i> Targets &amp; Performance</span>
                    <span class="n">{{ $counts['targets_performance'] }}</span>
                </button>
            </div>
        </aside>

        <div class="mis-grid" id="misReportGrid">
        @forelse($reports as $rep)
            <article class="mis-card" data-group="{{ $rep['group'] ?? 'operational' }}" data-report-key="{{ $rep['key'] ?? '' }}">
                <div class="mis-card-top">
                    <button type="button" class="mis-fav-btn" data-fav-key="{{ $rep['key'] ?? '' }}" title="Add to favorites" aria-label="Toggle favorite">
                        <i class="bi bi-star"></i>
                    </button>
                    <a class="mis-row-link" href="{{ $rep['view'] ?? '#' }}" style="display:flex;align-items:center;gap:.6rem;flex:1;min-width:0;text-decoration:none;color:inherit;">
                        <span class="mis-card-ico t-{{ $rep['tone'] ?? 'green' }}">
                            <i class="bi {{ $rep['icon'] ?? 'bi-file-earmark-text' }}"></i>
                        </span>
                        <div class="mis-card-heading">
                            <h3 class="mis-card-title">{{ $rep['name'] }}</h3>
                            <p class="mis-card-desc">{{ $rep['description'] ?? '' }}</p>
                        </div>
                    </a>
                    <button type="button" class="mis-info" title="{{ $rep['description'] ?? '' }}" aria-label="Report info">
                        <i class="bi bi-info-circle"></i>
                    </button>
                </div>
                <div class="mis-card-actions">
                    <a class="mis-act" href="{{ $rep['view'] ?? '#' }}">
                        <i class="bi bi-eye"></i> View
                    </a>
                    @php
                        $dlQs = array_merge(request()->only(['fy','date_from','date_to','region','cluster','branch','product']), ['report' => $rep['key'] ?? '']);
                    @endphp
                    <div class="dropdown mis-dl-drop">
                        <button type="button" class="mis-act dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-download"></i> Download
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end mis-export-menu">
                            <li><h6 class="dropdown-header">Download Report</h6></li>
                            <li>
                                <a class="dropdown-item" href="{{ !empty($rep['key']) ? route('goal.mis-reports.export', array_merge($dlQs, ['format' => 'pdf'])) : '#' }}">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ !empty($rep['key']) ? route('goal.mis-reports.export', array_merge($dlQs, ['format' => 'xlsx'])) : '#' }}">
                                    <i class="bi bi-file-earmark-excel-fill text-success"></i> Excel
                                </a>
                            </li>
                        </ul>
                    </div>
                    {{-- Hidden for next phase: Schedule Report
                    <button type="button" class="mis-act js-mis-schedule"
                            data-report-key="{{ $rep['key'] ?? 'overview' }}"
                            data-report-title="{{ $rep['title'] ?? '' }}">
                        <i class="bi bi-calendar3"></i> Schedule
                    </button>
                    --}}
                </div>
            </article>
        @empty
            <div class="mis-empty">No reports available for your permissions.</div>
        @endforelse
        </div>
    </div>
</div>
@include('goal.partials.schedule_report_modal')
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('misFiltersForm');
    const rangeEl = document.getElementById('misDateRange');
    const fromEl = document.getElementById('misDateFrom');
    const toEl = document.getElementById('misDateTo');
    if (rangeEl && window.flatpickr) {
        const defaults = [];
        if (fromEl && fromEl.value) defaults.push(fromEl.value);
        if (toEl && toEl.value) defaults.push(toEl.value);
        flatpickr(rangeEl, {
            mode: 'range',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            defaultDate: defaults.length ? defaults : null,
            onChange: function (selectedDates, _str, instance) {
                if (!fromEl || !toEl) return;
                fromEl.value = selectedDates[0] ? instance.formatDate(selectedDates[0], 'Y-m-d') : '';
                toEl.value = selectedDates[1]
                    ? instance.formatDate(selectedDates[1], 'Y-m-d')
                    : (selectedDates[0] ? instance.formatDate(selectedDates[0], 'Y-m-d') : '');
            }
        });
    }

    const tabs = document.querySelectorAll('.mis-tab');
    const cards = document.querySelectorAll('#misReportGrid .mis-card');
    const favCountEl = document.getElementById('misFavCount');
    const recentCountEl = document.getElementById('misRecentCount');
    const FAV_KEY = 'goal_mis_favorites_v1';
    const REC_KEY = 'goal_mis_recent_v1';

    function loadList(key) {
        try {
            const arr = JSON.parse(localStorage.getItem(key) || '[]');
            return Array.isArray(arr) ? arr : [];
        } catch (e) { return []; }
    }
    function saveList(key, arr) {
        try { localStorage.setItem(key, JSON.stringify(arr)); } catch (e) {}
    }

    let favs = loadList(FAV_KEY);
    let recents = loadList(REC_KEY);
    let activeGroup = 'all';

    function syncFavUi() {
        const validKeys = Array.from(cards).map(c => c.getAttribute('data-report-key')).filter(Boolean);
        favs = favs.filter(k => validKeys.includes(k));
        recents = recents.filter(k => validKeys.includes(k));
        if (favCountEl) favCountEl.textContent = String(favs.length);
        if (recentCountEl) recentCountEl.textContent = String(recents.length);

        document.querySelectorAll('.mis-fav-btn').forEach(function (btn) {
            const k = btn.getAttribute('data-fav-key');
            const isFav = favs.includes(k);
            btn.classList.toggle('is-fav', isFav);
            btn.title = isFav ? 'Remove from favorites' : 'Add to favorites';
            const ico = btn.querySelector('i');
            if (ico) ico.className = isFav ? 'bi bi-star-fill' : 'bi bi-star';
        });
    }

    function applyGroupFilter(group) {
        activeGroup = group || 'all';
        let visible = 0;
        cards.forEach(function (card) {
            const key = card.getAttribute('data-report-key') || '';
            const grp = card.getAttribute('data-group') || '';
            let show = false;
            if (activeGroup === 'all') show = true;
            else if (activeGroup === 'favorites') show = favs.includes(key);
            else if (activeGroup === 'recent') show = recents.includes(key);
            else show = grp === activeGroup;
            card.hidden = !show;
            if (show) visible++;
        });
        let empty = document.getElementById('misFilterEmpty');
        if (visible === 0) {
            if (!empty) {
                empty = document.createElement('div');
                empty.id = 'misFilterEmpty';
                empty.className = 'mis-empty';
                document.getElementById('misReportGrid').appendChild(empty);
            }
            empty.textContent = activeGroup === 'favorites'
                ? 'No favorite reports yet. Click the star icon on any report to favorite it.'
                : (activeGroup === 'recent'
                    ? 'No recently viewed reports yet.'
                    : 'No reports in this category.');
            empty.hidden = false;
        } else if (empty) {
            empty.hidden = true;
        }
    }

    document.querySelectorAll('.mis-fav-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const k = btn.getAttribute('data-fav-key');
            if (!k) return;
            if (favs.includes(k)) favs = favs.filter(x => x !== k);
            else favs.unshift(k);
            saveList(FAV_KEY, favs);
            syncFavUi();
            if (activeGroup === 'favorites') applyGroupFilter('favorites');
        });
    });

    cards.forEach(function (card) {
        const key = card.getAttribute('data-report-key');
        if (!key) return;
        card.querySelectorAll('.mis-card-actions a.mis-act, a.mis-row-link').forEach(function (link) {
            link.addEventListener('click', function () {
                recents = [key].concat(recents.filter(x => x !== key)).slice(0, 10);
                saveList(REC_KEY, recents);
            });
        });
    });

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const group = tab.getAttribute('data-mis-group') || 'all';
            tabs.forEach(function (t) { t.classList.toggle('active', t === tab); });
            applyGroupFilter(group);
        });
    });

    syncFavUi();

    /* ---- Inline Schedule Report Modal ---- */
    (function initMisScheduleModal() {
        const modal = document.getElementById('gaScheduleModal');
        const schedForm = document.getElementById('gaScheduleForm');
        if (!modal || !schedForm) return;

        const recipients = [];
        const tagsEl = document.getElementById('srRecipientTags');
        const inputEl = document.getElementById('srRecipientInput');
        const hiddenEl = document.getElementById('srRecipients');
        const boxEl = document.getElementById('srRecipientBox');
        const noEnd = document.getElementById('srNoEnd');
        const startHidden = document.getElementById('srStartDate');
        const endHidden = document.getElementById('srEndDate');
        const startUi = document.getElementById('srStartDateUi');
        const endUi = document.getElementById('srEndDateUi');
        const endDpWrap = endUi ? endUi.closest('.ga-dp') : null;
        let startFp = null, endFp = null;

        function fmtDisplay(ymd) {
            if (!ymd) return '—';
            const p = String(ymd).split('-');
            return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : ymd;
        }
        function syncRecipients() {
            if (hiddenEl) hiddenEl.value = recipients.join(',');
            if (tagsEl) {
                tagsEl.innerHTML = recipients.map(function (email, idx) {
                    return '<span class="ga-recipient-tag">' + email +
                        '<button type="button" data-idx="' + idx + '" aria-label="Remove">&times;</button></span>';
                }).join('');
            }
            updateSummary();
        }
        function addRecipient(raw) {
            const email = String(raw || '').trim().toLowerCase();
            if (!email) return;
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { alert('Enter a valid email address.'); return; }
            if (recipients.indexOf(email) === -1) recipients.push(email);
            if (inputEl) inputEl.value = '';
            syncRecipients();
        }
        function updateSummary() {
            const typeSel = document.getElementById('srReportType');
            const nameEl = document.getElementById('srReportName');
            const timeSel = document.getElementById('srRunTime');
            const freq = (schedForm.querySelector('input[name="frequency"]:checked') || {}).value || 'daily';
            const format = (schedForm.querySelector('input[name="format"]:checked') || {}).value || 'pdf';
            const set = function (id, val) { const el = document.getElementById(id); if (el) el.textContent = val; };
            set('srSumType', typeSel && typeSel.selectedIndex >= 0 ? typeSel.options[typeSel.selectedIndex].text : '—');
            set('srSumName', nameEl && nameEl.value ? nameEl.value : '—');
            set('srSumFreq', freq.charAt(0).toUpperCase() + freq.slice(1));
            set('srSumTime', timeSel && timeSel.selectedIndex >= 0 ? timeSel.options[timeSel.selectedIndex].text : '—');
            set('srSumStart', fmtDisplay(startHidden && startHidden.value));
            set('srSumEnd', noEnd && noEnd.checked ? 'No End Date' : fmtDisplay(endHidden && endHidden.value));
            set('srSumFormat', format === 'xlsx' ? 'Excel (XLSX)' : format.toUpperCase());
            set('srSumRecipients', recipients.length + ' Email(s)');
        }
        function toggleFreqExtras() {
            const freq = (schedForm.querySelector('input[name="frequency"]:checked') || {}).value || 'daily';
            schedForm.querySelectorAll('.ga-freq-extra').forEach(function (el) {
                el.hidden = el.getAttribute('data-freq') !== freq;
            });
            updateSummary();
        }
        function setEndEnabled(enabled) {
            if (endFp) {
                endFp.set('clickOpens', !!enabled);
                if (!enabled) { endFp.close(); endFp.clear(); }
                if (endFp.altInput) endFp.altInput.disabled = !enabled;
            }
            if (endUi) endUi.disabled = !enabled;
            if (endDpWrap) endDpWrap.classList.toggle('is-disabled', !enabled);
            if (!enabled && endHidden) endHidden.value = '';
        }
        function initDatePickers() {
            if (!window.flatpickr || !startUi || !endUi) return;
            if (startFp) { try { startFp.destroy(); } catch (e) {} startFp = null; }
            if (endFp) { try { endFp.destroy(); } catch (e) {} endFp = null; }
            startFp = flatpickr(startUi, {
                dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y', allowInput: false,
                defaultDate: startHidden && startHidden.value ? startHidden.value : 'today',
                disableMobile: true, appendTo: modal,
                onChange: function (selectedDates, dateStr) {
                    if (startHidden) startHidden.value = dateStr || '';
                    if (endFp && selectedDates[0]) endFp.set('minDate', selectedDates[0]);
                    updateSummary();
                }
            });
            endFp = flatpickr(endUi, {
                dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y', allowInput: false,
                defaultDate: endHidden && endHidden.value ? endHidden.value : null,
                minDate: startHidden && startHidden.value ? startHidden.value : 'today',
                disableMobile: true, appendTo: modal,
                onChange: function (_selectedDates, dateStr) {
                    if (endHidden) endHidden.value = dateStr || '';
                    updateSummary();
                }
            });
        }

        document.querySelectorAll('.js-mis-schedule').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const key = btn.getAttribute('data-report-key') || 'overview';
                const title = btn.getAttribute('data-report-title') || '';
                const typeSel = document.getElementById('srReportType');
                const nameEl = document.getElementById('srReportName');
                if (typeSel && Array.from(typeSel.options).some(function (o) { return o.value === key; })) {
                    typeSel.value = key;
                }
                if (nameEl && title) {
                    nameEl.value = title + ' Schedule';
                }
                if (window.bootstrap && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        });

        if (tagsEl) {
            tagsEl.addEventListener('click', function (e) {
                const btn = e.target.closest('button[data-idx]');
                if (!btn) return;
                recipients.splice(Number(btn.getAttribute('data-idx')), 1);
                syncRecipients();
            });
        }
        if (inputEl) {
            inputEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addRecipient(inputEl.value.replace(/,/g, '')); }
            });
            inputEl.addEventListener('blur', function () { if (inputEl.value.trim()) addRecipient(inputEl.value); });
        }
        if (boxEl) boxEl.addEventListener('click', function () { if (inputEl) inputEl.focus(); });
        if (noEnd) noEnd.addEventListener('change', function () { setEndEnabled(!noEnd.checked); updateSummary(); });
        schedForm.querySelectorAll('input[name="frequency"]').forEach(function (el) { el.addEventListener('change', toggleFreqExtras); });
        schedForm.querySelectorAll('input, select').forEach(function (el) {
            el.addEventListener('change', updateSummary);
            el.addEventListener('input', updateSummary);
        });
        modal.addEventListener('shown.bs.modal', function () {
            initDatePickers();
            setEndEnabled(!(noEnd && noEnd.checked));
            toggleFreqExtras();
            updateSummary();
        });
        schedForm.addEventListener('submit', function (e) {
            if (inputEl && inputEl.value.trim()) addRecipient(inputEl.value);
            if (!recipients.length) { e.preventDefault(); alert('Add at least one recipient email.'); return; }
            if (!startHidden || !startHidden.value) { e.preventDefault(); alert('Select a start date.'); return; }
            if (!(noEnd && noEnd.checked) && (!endHidden || !endHidden.value)) { e.preventDefault(); alert('Select an end date or check No End Date.'); return; }
            syncRecipients();
            const btn = document.getElementById('srSubmitBtn');
            if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating…'; }
        });
        toggleFreqExtras();
        syncRecipients();
    })();
})();
</script>
@endpush
