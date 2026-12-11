@extends('layouts.app')

@php
    $fmtInr = function ($n) {
        if ($n === null || $n === '') {
            return '—';
        }
        return '₹ '.number_format((float) $n, 2);
    };
    $fmtWhen = function ($d) {
        if (! $d) {
            return '—';
        }
        return \Illuminate\Support\Carbon::parse($d)->format('d M Y, h:i A');
    };
    $fmtStep = function ($d) {
        if (! $d) {
            return '';
        }
        return \Illuminate\Support\Carbon::parse($d)->format('d M, h:i a');
    };
    $displayStatus = $case->payoutIsPaid() ? 'Completed' : 'Payout Released';
    $events = $case->events;
    $timeline = $events->take(4);
@endphp

@push('styles')
<style>
.cj-page{color:#0f172a;padding-bottom:40px;container-type:inline-size;container-name:cj}
.cj-page .cj-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:1rem}
.cj-page .cj-hero-left{display:flex;align-items:flex-start;gap:12px;min-width:0}
.cj-page .cj-back{
    width:40px;height:40px;border-radius:999px;border:1px solid #E2E8F0;background:#fff;
    color:#1e3a8a;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;flex-shrink:0;
}
.cj-page .cj-title{margin:0;font-size:1.55rem;font-weight:800;letter-spacing:-.02em;color:#0f172a}
.cj-page .cj-sub{margin:.25rem 0 0;font-size:.86rem;color:#64748b}
.cj-page .cj-crumb{margin-top:6px;font-size:.76rem;color:#94a3b8}
.cj-page .cj-crumb a{color:#94a3b8;text-decoration:none}
.cj-page .cj-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}
.cj-page .cj-btn{
    height:40px;padding:0 14px;border-radius:10px;border:1px solid #dbe3f0;background:#fff;color:#334155;
    font-size:.82rem;font-weight:650;text-decoration:none;display:inline-flex;align-items:center;gap:7px;
}
.cj-page .cj-btn:hover{background:#f8fafc;color:#0f172a}
.cj-page .cj-dl{position:relative;display:inline-block}
.cj-page .cj-dl .cj-btn{cursor:pointer}
.cj-page .cj-dl-menu{
    display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:190px;z-index:40;
    background:#fff;border:1px solid #dbe3f0;border-radius:12px;padding:6px;
    box-shadow:0 12px 28px rgba(15,23,42,.14)
}
.cj-page .cj-dl.open .cj-dl-menu{display:block}
.cj-page .cj-dl-menu a{
    display:flex;align-items:center;gap:8px;padding:9px 10px;border-radius:8px;
    font-size:.8rem;font-weight:650;color:#334155;text-decoration:none
}
.cj-page .cj-dl-menu a:hover{background:#ecfdf5;color:#047857}
.cj-page .cj-dl-menu a i{color:#059669}
.cj-page .cj-dl-status{
    display:block;width:100%;margin-top:6px;font-size:.74rem;color:#64748b;text-align:right
}
.cj-page .cj-dl-status[hidden]{display:none}
.cj-page .cj-card{
    background:#fff;border:1px solid #e6edf5;border-radius:16px;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 10px 24px rgba(148,163,184,.12);
    min-width:0;max-width:100%;
}
.cj-page .cj-summary{margin-bottom:1rem;overflow:hidden}
.cj-page .cj-ribbon{
    display:flex;align-items:center;gap:0;padding:16px 14px 12px;
    background:linear-gradient(180deg,#f8fbff 0%,#fff 100%);
}
.cj-page .cj-lead{
    width:46px;height:46px;border-radius:12px;flex-shrink:0;margin-right:8px;
    background:linear-gradient(145deg,#2563eb,#1d4ed8);color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;
}
.cj-page .cj-rb{
    flex:1 1 0;min-width:0;padding:0 12px;border-right:1px solid #eef2f7;
    display:flex;align-items:center;gap:10px;
}
.cj-page .cj-rb:last-child{border-right:0}
.cj-page .cj-rb i{color:#2563eb;font-size:1.1rem;flex-shrink:0}
.cj-page .cj-rb > div{min-width:0}
.cj-page .cj-k{font-size:.62rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#6477c7}
.cj-page .cj-v{margin-top:4px;font-size:.84rem;font-weight:750;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cj-page .cj-status{
    display:inline-flex;align-items:center;gap:6px;padding:.22rem .7rem;border-radius:999px;
    background:#ecfdf5;color:#059669;font-size:.76rem;font-weight:700;
}
.cj-page .cj-progress{
    display:flex;align-items:flex-start;gap:0;padding:6px 8px 8px;border-top:1px solid #eef2f7;
    overflow:hidden;
}
.cj-page .cj-step{flex:1 1 0;min-width:0;text-align:center;position:relative;padding:0 2px}
.cj-page .cj-step .dot{
    width:22px;height:22px;border-radius:999px;margin:0 auto 4px;
    display:flex;align-items:center;justify-content:center;
    background:#10b981;border:0;color:#fff;font-size:.68rem;position:relative;z-index:1;
}
.cj-page .cj-step .lbl{font-size:.62rem;font-weight:700;color:#059669;line-height:1.15}
.cj-page .cj-step .when{display:block;margin-top:1px;font-size:.54rem;font-weight:600;color:#94a3b8;line-height:1.2;white-space:nowrap}
.cj-page .cj-step .when span{display:inline;white-space:nowrap}
.cj-page .cj-step .when span+span::before{content:', '}
.cj-page .cj-step:not(:last-child)::after{
    content:'';position:absolute;top:11px;left:calc(50% + 11px);width:calc(100% - 22px);height:2px;background:#10b981;
}
.cj-page .cj-step.active .dot{background:#2563eb;border-color:#2563eb}
.cj-page .cj-step.active .lbl{color:#1d4ed8}
.cj-page .cj-step.todo .dot{background:#f8fafc;border-color:#e2e8f0;color:#94a3b8}
.cj-page .cj-step.todo .lbl{color:#94a3b8}
.cj-page .cj-step.todo:not(:last-child)::after,
.cj-page .cj-step.active:not(:last-child)::after{background:#e2e8f0}
.cj-page .cj-grid{display:grid;grid-template-columns:minmax(0,1.75fr) minmax(250px,.82fr);gap:12px;align-items:start}
.cj-page .cj-grid > *{min-width:0}
.cj-page .cj-head{
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    padding:.72rem 1rem .45rem;
}
.cj-page .cj-head h2{margin:0;font-size:.95rem;font-weight:800;display:flex;align-items:center;gap:8px}
.cj-page .cj-head h2 i{color:#16a34a}
.cj-page .cj-legend{display:flex;gap:10px;flex-wrap:wrap;font-size:.68rem;font-weight:650;color:#64748b}
.cj-page .cj-legend span{display:inline-flex;align-items:center;gap:5px}
.cj-page .dot-ok{width:14px;height:14px;border-radius:999px;background:#10b981;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.58rem}
.cj-page .dot-info{width:14px;height:14px;border-radius:999px;background:#dbeafe;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;font-size:.58rem}
.cj-page .dot-na{width:14px;height:14px;border-radius:999px;background:#e2e8f0;color:#64748b;display:inline-flex;align-items:center;justify-content:center;font-size:.58rem}
.cj-page .cj-rows{position:relative;padding:2px 10px 10px;display:flex;flex-direction:column;gap:5px;min-width:0}
.cj-page .cj-item{
    position:relative;display:grid;grid-template-columns:22px minmax(0,1fr);gap:8px;align-items:center;
}
.cj-page .cj-item::before{
    content:'';position:absolute;left:10px;top:-3px;bottom:-3px;width:2px;background:#22c55e;z-index:0;
}
.cj-page .cj-item:first-child::before{top:50%}
.cj-page .cj-item:last-child::before{bottom:50%}
.cj-page .cj-row{
    position:relative;z-index:1;
    display:grid;
    grid-template-columns:28px minmax(0,1.45fr) 148px minmax(132px,168px) max-content 26px;
    gap:8px;align-items:center;padding:7px 10px;border:1px solid #e8eef5;border-radius:10px;background:#fff;
}
.cj-page .cj-row-meta{display:contents}
.cj-page .cj-row{cursor:pointer}
.cj-page .cj-row:hover{border-color:#86efac}
.cj-page .cj-row.is-selected{background:#ecfdf5;border-color:#059669;box-shadow:0 0 0 1px #059669}
.cj-page .cj-row.is-final{background:#ecfdf5;border-color:#bbf7d0}
.cj-page .cj-row.is-final.is-selected{border-color:#059669}
.cj-page .cj-check{
    width:20px;height:20px;border-radius:999px;background:#10b981;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:.68rem;position:relative;z-index:1;
    box-shadow:0 0 0 3px #fff;
}
.cj-page .cj-item.is-na .cj-check{background:#94a3b8}
.cj-page .cj-ico{
    width:28px;height:28px;border-radius:8px;background:#ecfdf5;color:#16a34a;font-size:.82rem;
    display:inline-flex;align-items:center;justify-content:center;
}
.cj-page .cj-row-title{font-weight:800;font-size:.8rem;line-height:1.2;color:#0f172a}
.cj-page .cj-row-desc{font-size:.68rem;color:#64748b;margin-top:1px;line-height:1.25}
.cj-page .cj-meta{display:inline-flex;align-items:center;gap:5px;font-size:.68rem;color:#64748b;font-weight:600;white-space:nowrap}
.cj-page .cj-meta i{font-size:.7rem;color:#94a3b8}
.cj-page .cj-who{
    display:flex;flex-direction:column;align-items:flex-start;gap:2px;min-width:0;white-space:normal;
}
.cj-page .cj-who-name{display:inline-flex;align-items:center;gap:5px;max-width:100%;min-width:0}
.cj-page .cj-who-name span{white-space:normal;line-height:1.2}
.cj-page .cj-role{
    display:inline-flex;align-items:center;padding:0 6px;border-radius:999px;
    background:#ecfdf5;color:#059669;font-size:.58rem;font-weight:800;letter-spacing:.02em;line-height:1.55;
}
.cj-page .cj-pill{
    display:inline-flex;align-items:center;justify-content:center;gap:4px;min-width:96px;padding:.12rem .48rem;border-radius:999px;
    background:#ecfdf5;color:#059669;font-size:.66rem;font-weight:700;white-space:nowrap;
}
.cj-page .cj-pill i{font-size:.62rem}
.cj-page .cj-pill.is-na{background:#f1f5f9;color:#64748b}
.cj-page .cj-pill.is-final{background:#059669;color:#fff}
.cj-page .cj-iconbtn{
    width:26px;height:26px;border-radius:7px;border:1px solid #e2e8f0;background:#fff;color:#64748b;font-size:.78rem;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;
}
.cj-page .cj-iconbtn:hover{background:#f8fafc;color:#0f172a}
.cj-page .cj-side{display:flex;flex-direction:column;gap:10px}
.cj-page .cj-side .cj-card{
    padding:0 0 6px;border-radius:12px;border-color:#e8eef5;
    box-shadow:0 1px 2px rgba(15,23,42,.04);
}
.cj-page .cj-side h3,
.cj-page .cj-side .cj-head{padding:9px 12px 4px}
.cj-page .cj-side h3,
.cj-page .cj-side .cj-head h2{
    margin:0;font-size:.8rem;font-weight:800;display:flex;align-items:center;gap:6px;
}
.cj-page .cj-side h3 i,
.cj-page .cj-side .cj-head h2 i{color:#16a34a;font-size:.82rem}
.cj-page .cj-kv{padding:2px 12px 6px}
.cj-page .cj-kv-row{display:flex;justify-content:space-between;gap:10px;padding:5px 0;border-bottom:1px solid #f1f5f9;font-size:.72rem}
.cj-page .cj-kv-row:last-child{border-bottom:0}
.cj-page .cj-kv-row span{color:#64748b;font-weight:600}
.cj-page .cj-kv-row strong{color:#0f172a;font-weight:750;text-align:right}
.cj-page .cj-doc{
    display:flex;align-items:center;justify-content:space-between;gap:8px;
    padding:5px 12px;font-size:.72rem;
}
.cj-page .cj-doc a{color:#1e3a8a;text-decoration:none;font-weight:650;display:inline-flex;align-items:center;gap:6px;min-width:0}
.cj-page .cj-doc a span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cj-page .cj-doc i.bi-file-earmark-pdf{color:#dc2626;font-size:.78rem;flex-shrink:0}
.cj-page .cj-doc-actions{display:inline-flex;gap:4px;flex-shrink:0}
.cj-page .cj-doc .cj-iconbtn{width:22px;height:22px;border-radius:6px;font-size:.7rem}
.cj-page .cj-link{color:#2563eb;font-size:.68rem;font-weight:700;text-decoration:none;background:none;border:0;cursor:pointer;padding:0}
.cj-page .cj-tl{list-style:none;margin:0;padding:2px 12px 8px}
.cj-page .cj-tl li{position:relative;padding:0 0 9px 16px}
.cj-page .cj-tl li:before{
    content:'';position:absolute;left:3px;top:8px;bottom:-2px;width:2px;background:#bbf7d0;
}
.cj-page .cj-tl li:last-child:before{display:none}
.cj-page .cj-tl li:after{
    content:'';position:absolute;left:0;top:4px;width:8px;height:8px;border-radius:999px;background:#16a34a;
}
.cj-page .cj-tl strong{display:block;font-size:.74rem;line-height:1.25;color:#0f172a}
.cj-page .cj-tl em{display:block;font-style:normal;font-size:.64rem;color:#64748b;margin-top:1px;line-height:1.3}
.cj-page .cj-empty{padding:6px 12px 10px;color:#94a3b8;font-size:.72rem}
.cj-modal{
    position:fixed;inset:0;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center;z-index:80;padding:16px;
}
.cj-modal.is-open{display:flex}
.cj-modal-card{width:min(520px,100%);background:#fff;border-radius:16px;box-shadow:0 20px 50px rgba(15,23,42,.2);overflow:hidden}
.cj-modal-head{display:flex;justify-content:space-between;align-items:center;padding:14px 16px;border-bottom:1px solid #eef2f7}
.cj-modal-head h4{margin:0;font-size:1rem;font-weight:800}
.cj-modal-body{padding:12px 16px 16px}
.cj-modal .cj-kv-row{
    display:flex;justify-content:space-between;gap:12px;padding:8px 0;
    border-bottom:1px solid #f1f5f9;font-size:.82rem;
}
.cj-modal .cj-kv-row span{color:#64748b;font-weight:600}
.cj-modal .cj-kv-row strong{color:#0f172a;font-weight:750;text-align:right}
.cj-drawer[hidden]{display:none}
.cj-drawer{position:fixed;inset:0;z-index:1200}
.cj-drawer-backdrop{position:absolute;inset:0;background:rgba(15,23,42,.28)}
.cj-drawer-panel{
    position:absolute;top:0;right:0;bottom:0;width:min(600px,100%);
    background:#fff;display:flex;flex-direction:column;
    box-shadow:-16px 0 40px rgba(15,23,42,.16);
}
.cj-drawer-head{
    display:flex;justify-content:space-between;align-items:flex-start;gap:12px;
    padding:16px 16px 12px;border-bottom:1px solid #eef2f7;
}
.cj-drawer-title{display:flex;gap:10px;min-width:0}
.cj-drawer-mark{
    width:36px;height:36px;border-radius:10px;background:#ecfdf5;color:#059669;
    display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;
}
.cj-drawer-mark i,.cj-drawer-close i,.cj-drawer-nav i,.cj-d-ico i,.cj-d-meta i{font-size:.9rem;line-height:1}
.cj-drawer .cj-role{
    display:inline-flex;align-items:center;margin-left:6px;padding:0 6px;border-radius:999px;
    background:#ecfdf5;color:#059669;font-size:.62rem;font-weight:800;letter-spacing:.02em;line-height:1.55;
    vertical-align:middle;
}
.cj-drawer-head h2{margin:0;font-size:1rem;font-weight:800;color:#0f172a;line-height:1.25}
.cj-drawer-head p{margin:2px 0 0;font-size:.74rem;color:#64748b}
.cj-drawer-head-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.cj-drawer-badge{
    display:inline-flex;align-items:center;gap:5px;padding:.2rem .6rem;border-radius:999px;
    background:#ecfdf5;color:#059669;font-size:.72rem;font-weight:750;
}
.cj-drawer-badge i{font-size:.72rem}
.cj-drawer-badge.is-info{background:#eff6ff;color:#2563eb}
.cj-drawer-badge.is-pending{background:#fffbeb;color:#d97706}
.cj-drawer-badge.is-rejected{background:#fef2f2;color:#dc2626}
.cj-drawer-close{
    width:32px;height:32px;border:0;background:transparent;color:#64748b;border-radius:8px;cursor:pointer;
    display:inline-flex;align-items:center;justify-content:center;
}
.cj-drawer-close:hover{background:#f8fafc;color:#0f172a}
.cj-drawer-body{
    flex:1;overflow:auto;padding:12px 14px 16px 16px;background:#fff;
    scrollbar-width:thin;scrollbar-color:#86efac transparent;
}
.cj-drawer-body::-webkit-scrollbar{width:6px}
.cj-drawer-body::-webkit-scrollbar-track{background:transparent;margin:10px 0}
.cj-drawer-body::-webkit-scrollbar-thumb{background:#86efac;border-radius:999px}
.cj-drawer-body::-webkit-scrollbar-thumb:hover{background:#34d399}
.cj-drawer-body::-webkit-scrollbar-button{display:none;width:0;height:0}
.cj-d-meta{
    display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:10px;
}
.cj-d-meta div{min-width:0}
.cj-d-meta span{display:flex;align-items:center;gap:5px;font-size:.64rem;font-weight:700;color:#64748b}
.cj-d-meta span i{color:#94a3b8;font-size:.72rem}
.cj-d-meta strong{display:block;margin-top:2px;font-size:.74rem;color:#0f172a;font-weight:750}
.cj-d-card{
    border:1px solid #e6edf5;border-radius:12px;padding:10px 12px;margin-bottom:10px;background:#fff;
}
.cj-d-card h3{
    margin:0 0 8px;font-size:.8rem;font-weight:800;color:#0f172a;display:flex;align-items:center;gap:6px;
}
.cj-d-card h3 .cj-d-ico{color:#059669;display:inline-flex}
.cj-d-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px 12px}
.cj-d-grid span,.cj-d-kv span{display:block;font-size:.66rem;color:#64748b;font-weight:650}
.cj-d-grid strong,.cj-d-kv strong{display:block;margin-top:2px;font-size:.78rem;color:#0f172a;font-weight:750;word-break:break-word}
.cj-d-kv{display:flex;justify-content:space-between;gap:10px;padding:5px 0;border-bottom:1px solid #f1f5f9}
.cj-d-kv:last-child{border-bottom:0}
.cj-d-kv strong{text-align:right;margin-top:0}
.cj-d-status{color:#059669}
.cj-d-status.is-info{color:#2563eb}
.cj-d-status.is-pending{color:#f59e0b}
.cj-d-status.is-rejected{color:#dc2626}
.cj-d-docs{width:100%;border-collapse:collapse;font-size:.72rem}
.cj-d-docs th{text-align:left;color:#64748b;font-weight:700;padding:4px 4px 6px;border-bottom:1px solid #eef2f7}
.cj-d-docs td{padding:7px 4px;border-bottom:1px solid #f1f5f9;vertical-align:middle;color:#0f172a}
.cj-d-docs td:last-child{text-align:right;white-space:nowrap}
.cj-d-docs a{
    width:26px;height:26px;border:1px solid #e2e8f0;border-radius:7px;display:inline-flex;
    align-items:center;justify-content:center;color:#334155;text-decoration:none;margin-left:4px;
}
.cj-d-note{margin:0;font-size:.78rem;color:#334155;line-height:1.45;white-space:pre-wrap}
.cj-d-empty{margin:0;font-size:.76rem;color:#94a3b8}
.cj-d-fu{border:1px solid #e6edf5;border-radius:10px;padding:8px 10px;margin-top:8px}
.cj-d-fu:first-of-type{margin-top:0}
.cj-d-fu-top{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}
.cj-d-fu strong{font-size:.78rem;color:#0f172a}
.cj-d-fu em{display:block;font-style:normal;font-size:.68rem;color:#64748b;margin-top:2px}
.cj-d-fu p{margin:6px 0 0;font-size:.74rem;color:#334155;white-space:pre-wrap}
.cj-d-fu-status{flex-shrink:0;padding:.1rem .45rem;border-radius:999px;font-size:.64rem;font-weight:750;background:#eff6ff;color:#2563eb}
.cj-d-fu-status.is-ok{background:#ecfdf5;color:#059669}
.cj-d-fu-status.is-pending{background:#fffbeb;color:#d97706}
.cj-d-fu-status.is-rejected{background:#fef2f2;color:#dc2626}
.cj-d-tl{list-style:none;margin:0;padding:0}
.cj-d-tl li{position:relative;padding:0 0 10px 16px}
.cj-d-tl li:before{content:'';position:absolute;left:4px;top:8px;bottom:-2px;width:2px;background:#bbf7d0}
.cj-d-tl li:last-child:before{display:none}
.cj-d-tl li:after{content:'';position:absolute;left:0;top:4px;width:9px;height:9px;border-radius:999px;background:#059669}
.cj-d-tl strong{display:block;font-size:.76rem;color:#0f172a}
.cj-d-tl em{display:block;font-style:normal;font-size:.68rem;color:#64748b;margin-top:1px}
.cj-drawer-foot{
    display:flex;justify-content:space-between;gap:8px;padding:12px 16px;border-top:1px solid #eef2f7;background:#fff;
}
.cj-drawer-nav{
    height:38px;padding:0 12px;border-radius:10px;border:1px solid #dbe3f0;background:#fff;color:#334155;
    font-size:.78rem;font-weight:700;display:inline-flex;align-items:center;gap:6px;cursor:pointer;
}
.cj-drawer-nav.is-next{background:#059669;border-color:#059669;color:#fff}
.cj-drawer-nav:disabled{opacity:.45;cursor:not-allowed}
.cj-d-all{
    border:0;background:none;color:#2563eb;font-size:.72rem;font-weight:750;cursor:pointer;padding:0;
}
@media (max-width: 720px){
    .cj-drawer-panel{width:100%}
    .cj-d-meta,.cj-d-grid{grid-template-columns:1fr}
    .cj-drawer-head{flex-wrap:wrap}
}
@media (max-width: 1280px){
    .cj-page .cj-grid{grid-template-columns:1fr}
}
@container cj (max-width: 1180px){
    .cj-page .cj-ribbon{flex-wrap:wrap;gap:8px 0;padding:12px 10px 10px}
    .cj-page .cj-lead{width:40px;height:40px;margin-right:4px}
    .cj-page .cj-rb{flex:1 1 30%;border-right:0;padding:4px 8px}
    .cj-page .cj-progress{padding:6px 6px 8px}
    .cj-page .cj-step .lbl{min-height:2.2em}
    .cj-page .cj-step .when{white-space:normal}
    .cj-page .cj-step .when span{display:block}
    .cj-page .cj-step .when span+span::before{content:none}
}
@container cj (max-width: 980px){
    .cj-page .cj-grid{grid-template-columns:1fr}
    .cj-page .cj-head{flex-wrap:wrap}
    .cj-page .cj-row{
        min-width:0;
        grid-template-columns:28px minmax(0,1fr) auto 26px;
        grid-template-areas:
            "ico title pill action"
            "ico meta pill action";
        align-items:start;
        padding:8px 8px;
    }
    .cj-page .cj-row > .cj-ico{grid-area:ico;margin-top:1px}
    .cj-page .cj-row > div:not(.cj-row-meta){grid-area:title}
    .cj-page .cj-row-meta{
        display:flex;flex-wrap:wrap;align-items:center;gap:4px 12px;
        grid-area:meta;margin-top:4px;
    }
    .cj-page .cj-row > .cj-pill{grid-area:pill;align-self:center}
    .cj-page .cj-row > .cj-iconbtn,.cj-page .cj-row > span:last-child{grid-area:action;align-self:center}
    .cj-page .cj-meta{white-space:normal}
    .cj-page .cj-who{flex-direction:row;align-items:center;gap:6px}
}
@container cj (max-width: 720px){
    .cj-page .cj-hero{flex-direction:column;align-items:stretch;gap:10px}
    .cj-page .cj-hero-left{width:100%}
    .cj-page .cj-title{font-size:1.08rem;line-height:1.25;text-wrap:balance}
    .cj-page .cj-sub{font-size:.78rem;line-height:1.35}
    .cj-page .cj-actions{
        width:100%;
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:8px;
        justify-content:stretch;
    }
    .cj-page .cj-btn{
        width:100%;
        justify-content:center;
        padding:0 8px;
        font-size:.76rem;
        white-space:nowrap;
    }
    .cj-page .cj-dl{width:100%}
    .cj-page .cj-dl-menu{left:0;right:0;min-width:0}
    .cj-page .cj-dl-status{text-align:left}
    .cj-page .cj-ribbon{
        display:grid;
        grid-template-columns:40px minmax(0,1fr) minmax(0,1fr);
        gap:10px 8px;
        align-items:start;
        padding:12px;
    }
    .cj-page .cj-lead{width:36px;height:36px;margin:0;font-size:1rem;grid-column:1;grid-row:1}
    .cj-page .cj-rb{flex:none;width:auto;padding:0;border-right:0;align-items:flex-start}
    .cj-page .cj-rb:nth-child(2){grid-column:2 / span 2;grid-row:1;align-items:center}
    .cj-page .cj-rb:nth-child(3){grid-column:1 / span 2}
    .cj-page .cj-rb:nth-child(4){grid-column:3}
    .cj-page .cj-rb:nth-child(5){grid-column:1 / span 2}
    .cj-page .cj-rb:nth-child(6){grid-column:3}
    .cj-page .cj-rb:nth-child(7){grid-column:1 / span 3}
    .cj-page .cj-v{white-space:normal;overflow:visible;text-overflow:clip;line-height:1.25}
    .cj-page .cj-progress{
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:10px 4px;
        overflow:visible;
        padding:10px 8px 12px;
    }
    .cj-page .cj-step{flex:none;min-width:0;width:auto;padding:0 1px}
    .cj-page .cj-step:not(:last-child)::after{display:none}
    .cj-page .cj-step .lbl{font-size:.58rem;min-height:2.3em;white-space:normal}
    .cj-page .cj-step .when{white-space:normal}
    .cj-page .cj-head{align-items:flex-start}
    .cj-page .cj-row{
        grid-template-columns:28px minmax(0,1fr) 26px;
        grid-template-areas:
            "ico title action"
            "ico meta action"
            "ico pill action";
        gap:4px 8px;
        padding:8px;
    }
    .cj-page .cj-row-title{font-size:.82rem}
    .cj-page .cj-row > .cj-pill{justify-self:start;min-width:0}
}
</style>
@endpush

@section('content')
<div class="cj-page w-full max-w-full px-4 py-4" id="cjPage">
    <div class="cj-crumb" style="margin:0 0 10px">
        <a href="{{ url('/') }}">Home</a> &gt;
        <a href="{{ route('goal.completed-cases.index') }}">Completed Cases</a> &gt;
        {{ $case->case_no }}
    </div>

    <div class="cj-hero">
        <div class="cj-hero-left">
            <a href="{{ route('goal.completed-cases.index') }}" class="cj-back" title="Back"><i class="bi bi-arrow-left"></i></a>
            <div>
                <h1 class="cj-title">Completed Case – Full Journey</h1>
                <p class="cj-sub">Complete end-to-end journey from lead to payout.</p>
            </div>
        </div>
        <div class="cj-actions">
            <div class="cj-dl" id="cjDownloadDd">
                <button type="button" class="cj-btn" id="cjDownloadBtn" aria-haspopup="true" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down"></i> Download Case <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
                </button>
                <div class="cj-dl-menu" role="menu">
                    <a href="{{ route('goal.completed-cases.download', ['case' => $case, 'format' => 'pdf']) }}" role="menuitem" data-cj-download="pdf" data-no-loader download="completed-case-{{ $case->case_no }}.pdf">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </a>
                    <a href="{{ route('goal.completed-cases.download', ['case' => $case, 'format' => 'xlsx']) }}" role="menuitem" data-cj-download="xlsx" data-no-loader download="completed-case-{{ $case->case_no }}.xlsx">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </a>
                </div>
            </div>
            @if(auth()->user()?->hasCrmPermission('view_loan_cases_guard'))
                <a class="cj-btn" href="{{ route('goal.cases.show', $case) }}"><i class="bi bi-folder2-open"></i> Open Workspace</a>
            @endif
        </div>
        <span class="cj-dl-status" id="cjDownloadStatus" hidden></span>
    </div>

    <div class="cj-card cj-summary">
        <div class="cj-ribbon">
            <div class="cj-lead"><i class="bi bi-briefcase-fill"></i></div>
            <div class="cj-rb">
                <div>
                    <div class="cj-k">Case Reference</div>
                    <div class="cj-v">{{ $case->case_no }}</div>
                </div>
            </div>
            <div class="cj-rb">
                <i class="bi bi-person"></i>
                <div>
                    <div class="cj-k">Customer</div>
                    <div class="cj-v">{{ $case->customer_name }}</div>
                </div>
            </div>
            <div class="cj-rb">
                <i class="bi bi-layers"></i>
                <div>
                    <div class="cj-k">Product</div>
                    <div class="cj-v">{{ $case->product ?: '—' }}</div>
                </div>
            </div>
            <div class="cj-rb">
                <i class="bi bi-currency-rupee"></i>
                <div>
                    <div class="cj-k">Loan Amount</div>
                    <div class="cj-v">{{ $fmtInr($case->loan_amount) }}</div>
                </div>
            </div>
            <div class="cj-rb">
                <i class="bi bi-bank"></i>
                <div>
                    <div class="cj-k">Branch</div>
                    <div class="cj-v">{{ $case->orgUnit?->name ?? '—' }}</div>
                </div>
            </div>
            <div class="cj-rb">
                <div>
                    <div class="cj-k">Case Status</div>
                    <div class="cj-v"><span class="cj-status"><i class="bi bi-check-circle-fill"></i> {{ $displayStatus }}</span></div>
                </div>
            </div>
        </div>
        <div class="cj-progress" aria-label="Case journey">
            @foreach($progress as $step)
                <div class="cj-step {{ $step['state'] }}">
                    <div class="dot">
                        @if(($step['state'] ?? '') === 'done')
                            <i class="bi bi-check-lg"></i>
                        @else
                            <i class="bi {{ $step['icon'] ?? 'bi-circle' }}"></i>
                        @endif
                    </div>
                    <div class="lbl">{{ $step['label'] }}</div>
                    @if(!empty($step['at_label']))
                        @php $whenParts = array_map('trim', explode(',', $step['at_label'], 2)); @endphp
                        <span class="when">
                            <span>{{ $whenParts[0] }}</span>
                            @if(!empty($whenParts[1]))<span>{{ $whenParts[1] }}</span>@endif
                        </span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="cj-grid">
        <div class="cj-card">
            <div class="cj-head">
                <h2><i class="bi bi-list-ul"></i> Complete Journey Details</h2>
                <div class="cj-legend">
                    <span><i class="dot-ok"><i class="bi bi-check-lg"></i></i> Completed</span>
                    <span><i class="dot-info"><i class="bi bi-info-lg"></i></i> Info / Action</span>
                    <span><i class="dot-na">–</i> Not Applicable</span>
                </div>
            </div>
            <div class="cj-rows">
                @foreach($journeyRows as $row)
                    <div class="cj-item {{ $row['status'] === 'na' ? 'is-na' : '' }}">
                        <span class="cj-check"><i class="bi {{ $row['status'] === 'na' ? 'bi-dash' : 'bi-check-lg' }}"></i></span>
                    <div class="cj-row {{ !empty($row['finale']) ? 'is-final' : '' }} {{ $row['status'] === 'na' ? 'is-na' : '' }}" data-stage="{{ $row['key'] }}" role="button" tabindex="0" aria-label="Open {{ $row['title'] }} details">
                        <span class="cj-ico"><i class="bi {{ $row['icon'] }}"></i></span>
                        <div>
                            <div class="cj-row-title">{{ $row['title'] }}</div>
                            <div class="cj-row-desc">{{ $row['desc'] }}</div>
                        </div>
                        <div class="cj-row-meta">
                            <div class="cj-meta"><i class="bi bi-calendar3"></i> {{ $fmtWhen($row['at']) }}</div>
                            <div class="cj-meta cj-who">
                                <span class="cj-who-name"><i class="bi bi-person"></i> <span>{{ $row['by'] }}</span></span>
                                @if(!empty($row['role']))
                                    <span class="cj-role">{{ $row['role'] }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="cj-pill {{ $row['status'] === 'na' ? 'is-na' : '' }} {{ !empty($row['finale']) ? 'is-final' : '' }}">
                            @if($row['status'] !== 'na')<i class="bi bi-check-lg"></i>@endif
                            {{ $row['status'] === 'na' ? 'Not Applicable' : 'Completed' }}
                        </span>
                        <span class="cj-iconbtn" aria-hidden="true" title="View stage details">
                            <i class="bi {{ ($row['action'] ?? '') === 'eye' ? 'bi-eye' : 'bi-file-earmark-text' }}"></i>
                        </span>
                    </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="cj-side">
            <div class="cj-card">
                <h3><i class="bi bi-info-circle"></i> Case Snapshot</h3>
                <div class="cj-kv">
                    <div class="cj-kv-row"><span>Lead Ref</span><strong>{{ $snapshot['lead_ref'] }}</strong></div>
                    <div class="cj-kv-row"><span>BM Reco</span><strong>{{ $snapshot['bm_reco'] }}</strong></div>
                    <div class="cj-kv-row"><span>Sanction</span><strong>{{ $snapshot['sanction'] }}</strong></div>
                    <div class="cj-kv-row"><span>Disbursed</span><strong>{{ $snapshot['disbursed'] }}</strong></div>
                    <div class="cj-kv-row"><span>Pay-in (Bank)</span><strong>{{ $snapshot['payin'] }}</strong></div>
                    <div class="cj-kv-row"><span>Payout</span><strong>{{ $snapshot['payout'] }}</strong></div>
                    <div class="cj-kv-row"><span>Payout Paid</span><strong>{{ $snapshot['payout_paid'] }}</strong></div>
                    <div class="cj-kv-row"><span>Completed On</span><strong>{{ $snapshot['completed_on'] }}</strong></div>
                </div>
            </div>

            <div class="cj-card">
                <div class="cj-head">
                    <h2><i class="bi bi-folder2"></i> Key Documents</h2>
                    @if(count($keyDocuments) > 5)
                        <button type="button" class="cj-link" id="cjDocsToggle">View All ({{ count($keyDocuments) }})</button>
                    @endif
                </div>
                @forelse($keyDocuments as $i => $doc)
                    <div class="cj-doc {{ $i >= 5 ? 'cj-doc-extra' : '' }}" @if($i >= 5) hidden @endif>
                        <a href="{{ $doc['view'] }}" target="_blank" rel="noopener">
                            <i class="bi bi-file-earmark-pdf"></i>
                            <span>{{ $doc['label'] }}</span>
                        </a>
                        <span class="cj-doc-actions">
                            <a class="cj-iconbtn" href="{{ $doc['url'] }}" title="Download"><i class="bi bi-download"></i></a>
                        </span>
                    </div>
                @empty
                    <div class="cj-empty">No key documents uploaded for this case yet.</div>
                @endforelse
            </div>

            <div class="cj-card">
                <div class="cj-head">
                    <h2><i class="bi bi-clock-history"></i> Activity Timeline</h2>
                    @if($events->count() > 4)
                        <button type="button" class="cj-link" id="cjActivityToggle">View All</button>
                    @endif
                </div>
                <ul class="cj-tl" id="cjTimeline">
                    @forelse($events as $i => $ev)
                        <li class="{{ $i >= 4 ? 'cj-tl-extra' : '' }}" @if($i >= 4) hidden @endif>
                            <strong>{{ $ev->title }}</strong>
                            <em>By {{ $ev->user?->name ?? 'System' }} · {{ $fmtWhen($ev->created_at) }}</em>
                        </li>
                    @empty
                        <li><strong>No activity recorded.</strong></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    @php
        $cd = is_array($case->customer_details) ? $case->customer_details : [];
        $app = is_array($cd['applicant'] ?? null) ? $cd['applicant'] : [];
        $co = is_array($cd['co_applicant'] ?? null) ? $cd['co_applicant'] : [];
        $res = is_array($cd['residence'] ?? null) ? $cd['residence'] : [];
        $emp = is_array($cd['employment'] ?? null) ? $cd['employment'] : [];
        $refs = is_array($cd['references'] ?? null) ? $cd['references'] : [];
        $coll = is_array($case->collateral) ? $case->collateral : [];
        $existingLoans = $case->relationLoaded('existingLoans')
            ? $case->existingLoans
            : (method_exists($case, 'existingLoans') ? $case->existingLoans()->get() : collect());
        if ($existingLoans->isEmpty() && !empty($cd['existing_loans']) && is_array($cd['existing_loans'])) {
            $existingLoans = collect($cd['existing_loans']);
        }
        $fmtVal = static function ($v): string {
            if ($v === null || $v === '') return '—';
            if (is_array($v)) return implode(', ', array_filter(array_map('strval', $v))) ?: '—';
            return (string) $v;
        };
    @endphp
    <style>
        .cj-prof-card {
            background: #ffffff;
            border: 1px solid #e6edf5;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
            overflow: hidden;
            margin-top: 1.15rem;
            padding: 1.15rem 1.25rem;
        }
        .cj-prof-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem;
            padding: 0 0 .85rem 0;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 1rem;
        }
        .cj-prof-title {
            margin: 0;
            font-size: .92rem;
            font-weight: 800;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            gap: .55rem;
        }
        .cj-prof-ico {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #ecfdf5;
            color: #059669;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .9rem;
        }
        #cjProfileTabs {
            gap: .35rem;
        }
        #cjProfileTabs .nav-link {
            font-size: .76rem;
            font-weight: 600;
            color: #475569;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: .35rem .7rem;
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            transition: all .15s ease;
        }
        #cjProfileTabs .nav-link:hover {
            color: #059669;
            border-color: #a7f3d0;
            background: #f0fdf4;
        }
        #cjProfileTabs .nav-link.active {
            background: #059669;
            border-color: #059669;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(5, 150, 105, .25);
        }
        .cj-prof-body {
            padding: 0;
        }
        .cj-prof-tile {
            background: #ffffff;
            border: 1px solid #edf2f7;
            border-radius: 10px;
            padding: .6rem .8rem;
            height: 100%;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .02);
        }
        .cj-prof-lbl {
            color: #64748b;
            font-size: .67rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: 2px;
        }
        .cj-prof-val {
            font-size: .82rem;
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }
    </style>
    <div class="cj-prof-card">
        <div class="cj-prof-head">
            <h3 class="cj-prof-title">
                <span class="cj-prof-ico"><i class="bi bi-person-vcard-fill"></i></span>
                Customer &amp; Application Profile
            </h3>
            <ul class="nav nav-pills" id="cjProfileTabs" role="tablist">
                <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#cjTabApp" type="button"><i class="bi bi-person"></i> Applicant</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#cjTabCo" type="button"><i class="bi bi-people"></i> Co-Applicant</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#cjTabRes" type="button"><i class="bi bi-house"></i> Residence</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#cjTabEmp" type="button"><i class="bi bi-briefcase"></i> Employment</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#cjTabLoans" type="button"><i class="bi bi-bank"></i> Existing Loans ({{ $existingLoans->count() }})</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#cjTabRef" type="button"><i class="bi bi-journal-check"></i> References &amp; Collateral</button></li>
            </ul>
        </div>
        <div class="cj-prof-body tab-content">
            <div class="tab-pane fade show active" id="cjTabApp">
                <div class="row g-2">
                    @foreach([
                        'Full Name' => $app['name'] ?? $case->customer_name,
                        'Mobile' => $app['mobile'] ?? $case->mobile,
                        'Email' => $app['email'] ?? ($cd['email'] ?? null),
                        'Official Email' => $app['official_email'] ?? null,
                        'PAN' => $app['pan'] ?? ($cd['pan'] ?? null),
                        'DOB' => $app['dob'] ?? null,
                        'Age' => $app['age'] ?? null,
                        'Marital Status' => $app['marital_status'] ?? null,
                        'Marriage Date' => $app['marriage_date'] ?? null,
                        'Education' => $app['education'] ?? ($app['qualification'] ?? null),
                        'Father Name' => $app['father_name'] ?? null,
                        'Mother Name' => $app['mother_name'] ?? null,
                    ] as $lbl => $val)
                        <div class="col-6 col-md-3"><div class="cj-prof-tile"><div class="cj-prof-lbl">{{ $lbl }}</div><div class="cj-prof-val">{{ $fmtVal($val) }}</div></div></div>
                    @endforeach
                </div>
            </div>
            <div class="tab-pane fade" id="cjTabCo">
                @if(!empty(array_filter($co, fn($v) => $v !== null && $v !== '')))
                    <div class="row g-2">
                        @foreach([
                            'Full Name' => $co['name'] ?? null,
                            'Relationship' => $co['relationship'] ?? null,
                            'Mobile' => $co['mobile'] ?? null,
                            'Email' => $co['email'] ?? null,
                            'Official Email' => $co['official_email'] ?? null,
                            'PAN' => $co['pan'] ?? null,
                            'DOB' => $co['dob'] ?? null,
                            'Age' => $co['age'] ?? null,
                            'Marital Status' => $co['marital_status'] ?? null,
                            'Marriage Date' => $co['marriage_date'] ?? null,
                            'Education' => $co['education'] ?? ($co['qualification'] ?? null),
                        ] as $lbl => $val)
                            <div class="col-6 col-md-3"><div class="cj-prof-tile"><div class="cj-prof-lbl">{{ $lbl }}</div><div class="cj-prof-val">{{ $fmtVal($val) }}</div></div></div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted py-2">No co-applicant details recorded for this case.</div>
                @endif
            </div>
            <div class="tab-pane fade" id="cjTabRes">
                @if(!empty(array_filter($res, fn($v) => $v !== null && $v !== '')))
                    <div class="row g-2">
                        @foreach($res as $k => $v)
                            <div class="col-6 col-md-3"><div class="cj-prof-tile"><div class="cj-prof-lbl">{{ ucwords(str_replace('_', ' ', (string) $k)) }}</div><div class="cj-prof-val">{{ $fmtVal($v) }}</div></div></div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted py-2">No residence details recorded for this case.</div>
                @endif
            </div>
            <div class="tab-pane fade" id="cjTabEmp">
                @if(!empty(array_filter($emp, fn($v) => $v !== null && $v !== '')))
                    <div class="row g-2">
                        @foreach($emp as $k => $v)
                            <div class="col-6 col-md-3"><div class="cj-prof-tile"><div class="cj-prof-lbl">{{ ucwords(str_replace('_', ' ', (string) $k)) }}</div><div class="cj-prof-val">{{ $fmtVal($v) }}</div></div></div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted py-2">No employment details recorded for this case.</div>
                @endif
            </div>
            <div class="tab-pane fade" id="cjTabLoans">
                @if($existingLoans->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0" style="font-size:.8rem;">
                            <thead class="table-light">
                                <tr><th>Bank / Lender</th><th>Loan Type</th><th>Loan Amount</th><th>EMI</th><th>Tenure / Balance</th></tr>
                            </thead>
                            <tbody>
                                @foreach($existingLoans as $ln)
                                    @php $lnArr = is_array($ln) ? $ln : $ln->toArray(); @endphp
                                    <tr>
                                        <td>{{ $fmtVal($lnArr['bank_name'] ?? $lnArr['lender_name'] ?? $lnArr['lender'] ?? null) }}</td>
                                        <td>{{ $fmtVal($lnArr['loan_type'] ?? $lnArr['product'] ?? null) }}</td>
                                        <td>{{ $fmtVal($lnArr['loan_amount'] ?? $lnArr['amount'] ?? null) }}</td>
                                        <td>{{ $fmtVal($lnArr['emi'] ?? $lnArr['monthly_emi'] ?? null) }}</td>
                                        <td>{{ $fmtVal($lnArr['balance_tenure'] ?? $lnArr['outstanding'] ?? $lnArr['tenure'] ?? null) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-muted py-2">No existing loans recorded for this case.</div>
                @endif
            </div>
            <div class="tab-pane fade" id="cjTabRef">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div style="font-weight:700;color:#0f172a;margin-bottom:.5rem;font-size:.82rem;">References</div>
                        @if(!empty(array_filter($refs, fn($v) => $v !== null && $v !== '')))
                            <div class="row g-2">
                                @foreach($refs as $k => $v)
                                    <div class="col-6"><div class="cj-prof-tile"><div class="cj-prof-lbl">{{ ucwords(str_replace('_', ' ', (string) $k)) }}</div><div class="cj-prof-val">{{ $fmtVal($v) }}</div></div></div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-muted">No references recorded.</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <div style="font-weight:700;color:#0f172a;margin-bottom:.5rem;font-size:.82rem;">Collateral / Property</div>
                        @if(!empty(array_filter($coll, fn($v) => $v !== null && $v !== '')))
                            <div class="row g-2">
                                @foreach($coll as $k => $v)
                                    <div class="col-6"><div class="cj-prof-tile"><div class="cj-prof-lbl">{{ ucwords(str_replace('_', ' ', (string) $k)) }}</div><div class="cj-prof-val">{{ $fmtVal($v) }}</div></div></div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-muted">No collateral details recorded.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="cj-drawer" id="cjDrawer" hidden>
    <div class="cj-drawer-backdrop" data-cj-close></div>
    <aside class="cj-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="cjDrawerTitle">
        <header class="cj-drawer-head">
            <div class="cj-drawer-title">
                <span class="cj-drawer-mark" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                <div>
                    <h2 id="cjDrawerTitle">Journey Details</h2>
                    <p>All information and actions for this journey step.</p>
                </div>
            </div>
            <div class="cj-drawer-head-actions">
                <span class="cj-drawer-badge" id="cjDrawerBadge"><i class="bi bi-check-circle-fill"></i> Completed</span>
                <button type="button" class="cj-drawer-close" data-cj-close title="Close" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </header>
        <div class="cj-drawer-body" id="cjDrawerBody"></div>
        <footer class="cj-drawer-foot">
            <button type="button" class="cj-drawer-nav" id="cjDrawerPrev">
                <i class="bi bi-chevron-left"></i>
                Previous Journey
            </button>
            <button type="button" class="cj-drawer-nav is-next" id="cjDrawerNext">
                Next Journey
                <i class="bi bi-chevron-right"></i>
            </button>
        </footer>
    </aside>
</div>
<script type="application/json" id="cjDrawerData">@json(collect($journeyRows)->mapWithKeys(fn ($row) => [$row['key'] => $row['drawer']]))</script>
<script type="application/json" id="cjDrawerOrder">@json(collect($journeyRows)->pluck('key')->values())</script>
@endsection

@push('scripts')
<script>
(function () {
    var drawer = document.getElementById('cjDrawer');
    var body = document.getElementById('cjDrawerBody');
    var title = document.getElementById('cjDrawerTitle');
    var badge = document.getElementById('cjDrawerBadge');
    var prevBtn = document.getElementById('cjDrawerPrev');
    var nextBtn = document.getElementById('cjDrawerNext');
    var stages = {};
    var order = [];
    try { stages = JSON.parse(document.getElementById('cjDrawerData')?.textContent || '{}'); } catch (e) { stages = {}; }
    try { order = JSON.parse(document.getElementById('cjDrawerOrder')?.textContent || '[]'); } catch (e) { order = []; }
    var current = null;

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function icon(name) {
        var icons = {
            calendar: 'bi-calendar3',
            user: 'bi-person',
            clock: 'bi-clock',
            list: 'bi-list-ul',
            file: 'bi-file-earmark-text',
            folder: 'bi-folder2',
            note: 'bi-chat-left-text',
            activity: 'bi-clock-history',
            eye: 'bi-eye',
            download: 'bi-download',
            follow: 'bi-telephone',
            bank: 'bi-bank',
            query: 'bi-folder2-open',
            gear: 'bi-gear',
            check: 'bi-patch-check',
            wallet: 'bi-wallet2',
            shield: 'bi-shield-check',
            receipt: 'bi-receipt',
            cash: 'bi-cash-stack',
            trophy: 'bi-trophy'
        };
        return '<i class="bi ' + (icons[name] || icons.file) + '" aria-hidden="true"></i>';
    }
    function roleBadge(role) {
        return role ? '<span class="cj-role">' + esc(role) + '</span>' : '';
    }
    function relatedIcon(key) {
        return ({
            lead: 'file',
            login: 'bank',
            processing: 'gear',
            sanctioned: 'check',
            disbursed: 'wallet',
            pms: 'shield',
            accounts: 'receipt',
            payout: 'cash',
            completed: 'trophy'
        })[key] || 'file';
    }
    function tone(status) {
        if (status === 'rejected') return 'is-rejected';
        if (status === 'pending') return 'is-pending';
        if (status === 'na' || status === 'info') return 'is-info';
        return '';
    }
    function render(key) {
        var stage = stages[key];
        if (!stage || !drawer) return;
        current = key;
        title.textContent = 'Journey Details – ' + stage.title;
        badge.innerHTML = (stage.status === 'completed' ? '<i class="bi bi-check-circle-fill"></i> ' : '') + esc(stage.status_label || 'Completed');
        badge.className = 'cj-drawer-badge ' + tone(stage.status);
        var related = (stage.related || []).map(function (item) {
            return '<div><span>' + esc(item.label) + '</span><strong>' + esc(item.value) + '</strong></div>';
        }).join('');
        var docs = stage.documents || [];
        var docHtml = docs.length
            ? '<table class="cj-d-docs"><thead><tr><th>Document Name</th><th>Uploaded On</th><th>Size</th><th>Action</th></tr></thead><tbody>'
                + docs.map(function (doc) {
                    return '<tr><td>' + esc(doc.name) + '</td><td>' + esc(doc.uploaded_on) + '</td><td>' + esc(doc.size) + '</td><td>'
                        + '<a href="' + esc(doc.view) + '" target="_blank" rel="noopener" title="Preview" aria-label="Preview ' + esc(doc.name) + '">' + icon('eye') + '</a>'
                        + '<a href="' + esc(doc.download) + '" title="Download" aria-label="Download ' + esc(doc.name) + '">' + icon('download') + '</a>'
                        + '</td></tr>';
                }).join('')
                + '</tbody></table>'
            : '<p class="cj-d-empty">No documents recorded for this stage.</p>';
        var followups = stage.followups || [];
        var followHtml = followups.map(function (item) {
            var status = String(item.status || '');
            var toneClass = /complete|resolved/i.test(status) ? 'is-ok' : (/overdue|reject|cancel/i.test(status) ? 'is-rejected' : (/pending|open|scheduled|upcoming|due/i.test(status) ? 'is-pending' : ''));
            return '<article class="cj-d-fu">'
                + '<div class="cj-d-fu-top"><div><strong>' + esc(item.title) + '</strong><em>' + esc(item.type) + ' · ' + esc(item.scheduled) + '</em></div>'
                + '<span class="cj-d-fu-status ' + toneClass + '">' + esc(status || 'Recorded') + '</span></div>'
                + '<em>Assigned to ' + esc(item.assigned) + roleBadge(item.role) + (item.location ? ' · ' + esc(item.location) : '') + '</em>'
                + (item.completed_on && item.completed_on !== '—' ? '<em>Completed ' + esc(item.completed_on) + ' · by ' + esc(item.completed_by) + roleBadge(item.completed_role) + '</em>' : '')
                + (item.notes ? '<p>' + esc(item.notes) + '</p>' : '')
                + '</article>';
        }).join('');
        var timeline = stage.timeline || [];
        var tlHtml = timeline.length
            ? '<ul class="cj-d-tl">' + timeline.map(function (item) {
                return '<li><strong>' + esc(item.action) + '</strong><em>' + esc(item.at) + ' · by ' + esc(item.by) + roleBadge(item.role) + (item.note ? ' · ' + esc(item.note) : '') + '</em></li>';
            }).join('') + '</ul>'
            : '<p class="cj-d-empty">No activity recorded for this stage.</p>';
        body.innerHTML =
            '<div class="cj-d-meta">'
            + '<div><span><i class="bi bi-calendar3"></i> Completed On</span><strong>' + esc(stage.completed_at) + '</strong></div>'
            + '<div><span><i class="bi bi-person"></i> Completed By</span><strong>' + esc(stage.completed_by) + roleBadge(stage.completed_role) + '</strong></div>'
            + '<div><span><i class="bi bi-clock"></i> Turnaround Time</span><strong>' + esc(stage.turnaround) + '</strong></div>'
            + '</div>'
            + '<section class="cj-d-card"><h3><span class="cj-d-ico">' + icon('list') + '</span> Journey Overview</h3>'
            + '<div class="cj-d-kv"><span>Journey Stage</span><strong>' + esc(stage.title) + '</strong></div>'
            + '<div class="cj-d-kv"><span>Status</span><strong class="cj-d-status ' + tone(stage.status) + '">' + esc(stage.status_label) + '</strong></div>'
            + '<div class="cj-d-kv"><span>Description</span><strong>' + esc(stage.description) + '</strong></div></section>'
            + '<section class="cj-d-card"><h3><span class="cj-d-ico">' + icon(relatedIcon(stage.key)) + '</span> ' + esc(stage.related_title) + '</h3>'
            + '<div class="cj-d-grid">' + (related || '<p class="cj-d-empty">No related details recorded for this stage.</p>') + '</div></section>'
            + '<section class="cj-d-card"><div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px"><h3 style="margin:0"><span class="cj-d-ico">' + icon('folder') + '</span> Documents (' + docs.length + ')</h3>'
            + (docs.length ? '<button type="button" class="cj-d-all" id="cjDrawerDownloadAll">Download All</button>' : '')
            + '</div>' + docHtml + '</section>'
            + (followups.length ? '<section class="cj-d-card"><h3><span class="cj-d-ico">' + icon('follow') + '</span> Follow-ups (' + followups.length + ')</h3>' + followHtml + '</section>' : '')
            + '<section class="cj-d-card"><h3><span class="cj-d-ico">' + icon('note') + '</span> Remarks / Notes</h3>'
            + (stage.remarks ? '<p class="cj-d-note">' + esc(stage.remarks) + '</p>' : '<p class="cj-d-empty">No remarks recorded for this stage.</p>')
            + '</section>'
            + '<section class="cj-d-card"><h3><span class="cj-d-ico">' + icon('activity') + '</span> Activity Timeline (This Journey)</h3>' + tlHtml + '</section>';

        document.querySelectorAll('.cj-row').forEach(function (row) {
            row.classList.toggle('is-selected', row.getAttribute('data-stage') === key);
        });
        var index = order.indexOf(key);
        prevBtn.disabled = index <= 0;
        nextBtn.disabled = index < 0 || index >= order.length - 1;
        drawer.hidden = false;
        document.getElementById('cjDrawerDownloadAll')?.addEventListener('click', function () {
            docs.forEach(function (doc, i) {
                setTimeout(function () {
                    var link = document.createElement('a');
                    link.href = doc.download;
                    link.download = '';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                }, i * 400);
            });
        });
    }
    function closeDrawer() {
        if (!drawer) return;
        drawer.hidden = true;
        current = null;
        document.querySelectorAll('.cj-row.is-selected').forEach(function (row) { row.classList.remove('is-selected'); });
    }
    function move(step) {
        var index = order.indexOf(current);
        var next = order[index + step];
        if (next) render(next);
    }
    document.querySelectorAll('.cj-row').forEach(function (row) {
        row.addEventListener('click', function () { render(row.getAttribute('data-stage')); });
        row.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                render(row.getAttribute('data-stage'));
            }
        });
    });
    drawer?.querySelectorAll('[data-cj-close]').forEach(function (el) {
        el.addEventListener('click', closeDrawer);
    });
    prevBtn?.addEventListener('click', function () { move(-1); });
    nextBtn?.addEventListener('click', function () { move(1); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && !drawer.hidden) closeDrawer();
    });

    var docsBtn = document.getElementById('cjDocsToggle');
    docsBtn?.addEventListener('click', function () {
        var extras = document.querySelectorAll('.cj-doc-extra');
        var open = extras[0] && extras[0].hasAttribute('hidden');
        extras.forEach(function (el) { el.hidden = !open; });
        docsBtn.textContent = open ? 'Show less' : ('View All (' + (extras.length + 5) + ')');
    });

    var downloadDd = document.getElementById('cjDownloadDd');
    var downloadBtn = document.getElementById('cjDownloadBtn');
    var downloadStatus = document.getElementById('cjDownloadStatus');
    function setDownloadOpen(open) {
        if (!downloadDd || !downloadBtn) return;
        downloadDd.classList.toggle('open', open);
        downloadBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    downloadBtn?.addEventListener('click', function (e) {
        e.preventDefault();
        setDownloadOpen(!downloadDd.classList.contains('open'));
    });
    document.addEventListener('click', function (e) {
        if (!downloadDd || downloadDd.contains(e.target)) return;
        setDownloadOpen(false);
    });
    function filenameFromDisposition(header, fallback) {
        var match = /filename\*?=(?:UTF-8''|")?([^\";]+)/i.exec(header || '');
        if (!match) return fallback;
        try { return decodeURIComponent(match[1].replace(/"/g, '').trim()) || fallback; } catch (err) { return fallback; }
    }
    downloadDd?.querySelectorAll('[data-cj-download]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            setDownloadOpen(false);
            var kind = link.getAttribute('data-cj-download') || 'pdf';
            var fallback = link.getAttribute('download') || ('completed-case.' + kind);
            if (downloadStatus) {
                downloadStatus.hidden = false;
                downloadStatus.textContent = 'Preparing ' + kind.toUpperCase() + '…';
            }
            fetch(link.href, { credentials: 'same-origin' })
                .then(function (res) {
                    if (!res.ok) throw new Error('Download failed');
                    var type = (res.headers.get('content-type') || '').toLowerCase();
                    if (type.indexOf('text/html') !== -1) throw new Error('Download failed');
                    return res.blob().then(function (blob) {
                        return {
                            blob: blob,
                            name: filenameFromDisposition(res.headers.get('content-disposition'), fallback)
                        };
                    });
                })
                .then(function (file) {
                    var url = URL.createObjectURL(file.blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = file.name;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
                    if (downloadStatus) downloadStatus.textContent = file.name + ' downloaded';
                })
                .catch(function () {
                    if (downloadStatus) downloadStatus.textContent = 'Download failed. Try again.';
                });
        });
    });

    var actBtn = document.getElementById('cjActivityToggle');
    actBtn?.addEventListener('click', function () {
        var extras = document.querySelectorAll('.cj-tl-extra');
        var open = extras[0] && extras[0].hasAttribute('hidden');
        extras.forEach(function (el) { el.hidden = !open; });
        actBtn.textContent = open ? 'Show less' : 'View All';
    });
})();
</script>
@endpush
