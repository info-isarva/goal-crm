@extends('layouts.app')

@push('styles')
@include('goal.partials.pd_hub_styles')
<style>
.pms-show{
    --pms:#009B80;--pms-dark:#007F68;--pms-soft:#ecfdf5;--border:#e2e8f0;--muted:#64748b;--text:#0f172a;--bad:#dc2626;--bad-soft:#fef2f2;
    background:#F5F8FC;min-height:100%;padding-bottom:2rem
}
.pms-show .pd-hero{margin-bottom:1rem}
.pms-show .pd-title{font-size:1.45rem}
.pms-show .pd-hero-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.pms-show .pd-hero-actions .pd-link-btn{border-radius:10px;height:40px;padding:0 16px}
.pms-show .pd-hero-actions .pd-link-btn.primary{background:var(--pms);border-color:var(--pms);color:#fff}
.pms-show .pd-hero-actions .pd-link-btn.primary:hover{background:var(--pms-dark);color:#fff}

/* Download dropdown */
.pms-show .pms-dd{position:relative;display:inline-block}
.pms-show .pms-dd-menu{
    display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:230px;z-index:30;
    background:#fff;border:1px solid var(--border);border-radius:12px;padding:6px;
    box-shadow:0 12px 28px rgba(15,23,42,.14)
}
.pms-show .pms-dd.open .pms-dd-menu{display:block}
.pms-show .pms-dd-menu a{
    display:flex;align-items:center;gap:8px;padding:9px 10px;border-radius:8px;
    font-size:.8rem;font-weight:650;color:#334155;text-decoration:none
}
.pms-show .pms-dd-menu a:hover{background:var(--pms-soft);color:var(--pms-dark)}
.pms-show .pms-dd-menu a i{color:var(--pms)}
.pms-show .pms-dd-menu .dd-off{
    display:flex;align-items:center;gap:8px;padding:9px 10px;font-size:.78rem;color:#94a3b8
}

/* Summary ribbon */
.pms-show .pms-ribbon{
    display:flex;align-items:stretch;flex-wrap:wrap;
    background:#fff;border:1px solid var(--border);border-radius:16px;padding:14px 16px;margin-bottom:12px;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 10px 24px rgba(148,163,184,.12)
}
.pms-show .pms-ribbon .rb-lead{
    width:46px;height:46px;border-radius:12px;flex:0 0 auto;margin-right:8px;
    background:var(--pms);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;
    box-shadow:0 8px 16px rgba(0,155,128,.22)
}
.pms-show .pms-ribbon .rb-item{
    flex:1 1 120px;min-width:110px;padding:2px 14px;border-right:1px solid #eef2f7;
    display:flex;align-items:flex-start;gap:8px
}
.pms-show .pms-ribbon .rb-item:last-child{border-right:0}
.pms-show .pms-ribbon .rb-ico{color:var(--pms);font-size:1.05rem;margin-top:2px;flex:0 0 auto}
.pms-show .pms-ribbon .rb-label{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b;line-height:1.2}
.pms-show .pms-ribbon .rb-value{font-size:.86rem;font-weight:750;color:var(--text);margin-top:3px;line-height:1.25;word-break:break-word}

/* Pill tabs */
.pms-show .pms-jump{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.pms-show .pms-jump a{
    display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 15px;border-radius:999px;
    border:1px solid #dbe3f0;background:#fff;color:#334155;font-size:.78rem;font-weight:700;text-decoration:none;
    transition:background .15s,border-color .15s,color .15s
}
.pms-show .pms-jump a i{font-size:.9rem;color:var(--pms)}
.pms-show .pms-jump a:hover,.pms-show .pms-jump a:focus{border-color:#99f6e4;background:var(--pms-soft);color:var(--pms-dark)}
.pms-show .pms-jump a.is-active{background:var(--pms);border-color:var(--pms);color:#fff;box-shadow:0 4px 12px rgba(0,155,128,.25)}
.pms-show .pms-jump a.is-active i{color:#fff}

/* Layout */
.pms-show .pms-grid{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(280px,.85fr);gap:12px;align-items:start}
.pms-show .pms-stack{display:flex;flex-direction:column;gap:12px;min-width:0}
.pms-show .pms-side{display:flex;flex-direction:column;gap:12px;position:sticky;top:76px;min-width:0}
.pms-show [id]{scroll-margin-top:84px}

/* Cards */
.pms-show .sec-card{
    background:#fff;border:1px solid var(--border);border-radius:14px;overflow:hidden;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 8px 20px rgba(148,163,184,.1)
}
.pms-show .sec-card.is-locked{opacity:.92}
.pms-show .sec-head{
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
    padding:.85rem 1rem;border-bottom:1px solid #eef2f7;background:linear-gradient(180deg,#fbfdff,#fff)
}
.pms-show .sec-head-left{display:flex;align-items:center;gap:10px;min-width:0}
.pms-show .sec-ico{width:36px;height:36px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;flex:0 0 auto}
.pms-show .sec-ico.ico-blue{background:#dbeafe;color:#1d4ed8}
.pms-show .sec-ico.ico-teal{background:#d1fae5;color:#059669}
.pms-show .sec-ico.ico-amber{background:#ffedd5;color:#c2410c}
.pms-show .sec-ico.ico-rose{background:#ffe4e6;color:#e11d48}
.pms-show .sec-ico.ico-sky{background:#e0f2fe;color:#0369a1}
.pms-show .sec-ico.ico-slate{background:#e2e8f0;color:#475569}
.pms-show .sec-head h5{margin:0;font-size:.95rem;font-weight:800;color:var(--text);line-height:1.2}
.pms-show .sec-head p{margin:.12rem 0 0;font-size:.72rem;color:var(--muted);line-height:1.3}
.pms-show .sec-body{padding:1rem}
.pms-show .sec-note{
    display:flex;align-items:flex-start;gap:8px;padding:.65rem .8rem;border-radius:10px;
    background:#f8fafc;border:1px solid #eef2f7;font-size:.78rem;color:#475569;margin-bottom:1rem
}
.pms-show .sec-note i{color:#0ea5e9;margin-top:1px}
.pms-show .sec-ok{
    display:flex;align-items:flex-start;gap:8px;padding:.7rem .85rem;border-radius:10px;
    background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;font-size:.8rem;margin-bottom:1rem
}
.pms-show .sec-ok i{font-size:1.1rem;margin-top:1px}
.pms-show .sec-warn{
    display:flex;align-items:flex-start;gap:8px;padding:.7rem .85rem;border-radius:10px;
    background:#fff7ed;border:1px solid #fed7aa;color:#c2410c;font-size:.8rem;margin-bottom:1rem
}
.pms-show .sec-bad{
    display:flex;align-items:flex-start;gap:8px;padding:.7rem .85rem;border-radius:10px;
    background:var(--bad-soft);border:1px solid #fecaca;color:#b91c1c;font-size:.8rem;margin-bottom:1rem
}
.pms-show .sec-bad i{font-size:1.1rem;margin-top:1px}
.pms-show .sec-last{margin-bottom:0}

/* KV grid */
.pms-show .kv-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px;margin:0}
.pms-show .kv-grid.cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.pms-show .kv-item{display:flex;align-items:center;gap:8px;min-width:0}
.pms-show .kv-ico{width:26px;height:26px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;font-size:.8rem;flex:0 0 auto}
.pms-show .kv-ico.ico-teal{background:#d1fae5;color:#059669}
.pms-show .kv-ico.ico-blue{background:#dbeafe;color:#1d4ed8}
.pms-show .kv-ico.ico-amber{background:#ffedd5;color:#c2410c}
.pms-show .kv-ico.ico-sky{background:#e0f2fe;color:#0369a1}
.pms-show .kv-ico.ico-rose{background:#ffe4e6;color:#e11d48}
.pms-show .kv-ico.ico-slate{background:#e2e8f0;color:#475569}
.pms-show .kv-text{min-width:0;flex:1 1 auto}
.pms-show .kv-label{display:block;font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.03em;color:var(--muted);margin:0 0 2px;line-height:1.2}
.pms-show .kv-value{margin:0;font-size:.82rem;font-weight:750;color:var(--text);line-height:1.25;word-break:break-word}
.pms-show .kv-value.muted{color:#94a3b8;font-weight:600}
.pms-show .kv-value.amt{font-weight:800}
.pms-show .kv-split{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.4fr);gap:18px}
.pms-show .kv-split .kv-col{display:flex;flex-direction:column;gap:12px;min-width:0}
.pms-show .kv-split .kv-col + .kv-col{padding-left:18px;border-left:1px solid #eef2f7}
.pms-show .kv-col-title{font-size:.66rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--pms-dark);margin:0 0 -2px}

/* Stepper (compact) */
.pms-show .flow-card .sec-head{padding:.55rem .85rem;gap:8px}
.pms-show .flow-card .sec-ico{width:28px;height:28px;border-radius:8px;font-size:.82rem}
.pms-show .flow-card .sec-head h5{font-size:.84rem}
.pms-show .flow-card .sec-head p{font-size:.66rem;margin-top:0}
.pms-show .flow-card .sec-body{padding:.55rem .75rem .7rem}
.pms-show .flow{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;margin:0;padding:0;list-style:none}
.pms-show .flow li{position:relative;text-align:center;padding:0 4px}
.pms-show .flow li::before{
    content:'';position:absolute;top:13px;left:-50%;width:100%;height:2px;background:#e2e8f0;z-index:0
}
.pms-show .flow li:first-child::before{display:none}
.pms-show .flow li.done::before,.pms-show .flow li.current::before,.pms-show .flow li.rejected::before{background:var(--pms)}
.pms-show .flow li.rejected::before{background:var(--pms)}
.pms-show .flow .dot{
    position:relative;z-index:1;width:26px;height:26px;border-radius:50%;margin:0 auto 5px;
    display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:.72rem;
    background:#f1f5f9;color:#94a3b8;border:1.5px solid #e2e8f0
}
.pms-show .flow li.done .dot{background:var(--pms);border-color:var(--pms);color:#fff}
.pms-show .flow li.current .dot{background:#fff;border-color:var(--pms);color:var(--pms-dark);box-shadow:0 0 0 3px rgba(0,155,128,.14)}
.pms-show .flow li.rejected .dot{background:var(--bad);border-color:var(--bad);color:#fff}
.pms-show .flow .st{font-size:.72rem;font-weight:800;color:#64748b;line-height:1.2}
.pms-show .flow li.done .st,.pms-show .flow li.current .st{color:var(--text)}
.pms-show .flow li.rejected .st{color:#b91c1c}
.pms-show .flow .ss{font-size:.62rem;color:#94a3b8;margin-top:1px;line-height:1.2}
.pms-show .flow li.current .ss{color:var(--pms-dark);font-weight:700}
.pms-show .flow li.done .ss{color:#059669}
.pms-show .flow li.rejected .ss{color:#b91c1c;font-weight:700}

/* Forms */
.pms-show .form-label{font-size:.78rem;font-weight:700;color:#334155;margin-bottom:.3rem}
.pms-show .form-label .req{color:#dc2626;margin-left:2px}
.pms-show .form-control,.pms-show .form-select{border-radius:10px;border:1.5px solid #dbe3f0;font-size:.84rem;min-height:40px;box-shadow:none}
.pms-show .form-control:focus,.pms-show .form-select:focus,.pms-show .flatpickr-alt:focus{border-color:#5eead4;box-shadow:0 0 0 3px rgba(0,155,128,.12)}
.pms-show .form-control.is-invalid,.pms-show .form-select.is-invalid,.pms-show .flatpickr-alt.is-invalid{border-color:#f87171}
.pms-show .pms-date-wrap{position:relative}
.pms-show .pms-date-wrap > i{position:absolute;left:12px;top:50%;transform:translateY(-50%);z-index:2;color:#64748b;font-size:.9rem;pointer-events:none}
.pms-show .pms-date-wrap .form-control,
.pms-show .pms-date-wrap .flatpickr-input,
.pms-show .pms-date-wrap .flatpickr-alt{padding-left:2.15rem !important;cursor:pointer;background:#fff;width:100%}
.pms-show .pms-date-wrap .flatpickr-wrapper{display:block;width:100%}
.pms-show .fu-acts .pms-date-wrap{min-width:140px}
.pms-show .fu-acts .pms-date-wrap .form-control,
.pms-show .fu-acts .pms-date-wrap .flatpickr-alt{min-height:32px;font-size:.74rem;padding-left:1.85rem !important}
.pms-show .invalid-feedback{font-size:.74rem;font-weight:600}
.pms-show .field-hint{font-size:.7rem;color:#94a3b8;margin-top:.25rem}
.pms-show .pms-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.pms-show .pd-btn{height:38px;padding:0 16px;border-radius:10px;font-size:.8rem}
.pms-show .pd-btn-ghost{height:38px;padding:0 14px;border-radius:10px;font-size:.8rem;display:inline-flex;align-items:center;gap:4px;text-decoration:none}
.pms-show .pd-btn-danger{height:34px;padding:0 12px;border-radius:8px;font-size:.74rem}
/* Email to Bank compact card */
.pms-show .mail-step{padding:.15rem 0}
.pms-show .mail-step-head{
    display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:.85rem
}
.pms-show .mail-step-title{display:flex;align-items:center;gap:10px;min-width:0}
.pms-show .mail-step-title .check{
    width:28px;height:28px;border-radius:999px;background:#009B80;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:.9rem;flex:0 0 auto
}
.pms-show .mail-step-title .pending-dot{
    width:28px;height:28px;border-radius:999px;background:#fff;border:2px solid #009B80;color:#009B80;
    display:inline-flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:800;flex:0 0 auto
}
.pms-show .mail-step-title h5{margin:0;font-size:.95rem;font-weight:800;color:var(--text);line-height:1.25}
.pms-show .mail-step-title h5 .done{color:#059669;font-weight:800}
.pms-show .mail-step-meta{font-size:.75rem;color:#64748b;font-weight:600;white-space:nowrap}
.pms-show .mail-step-body{
    display:flex;align-items:center;justify-content:space-between;gap:12px 16px;flex-wrap:wrap;
    padding:.7rem .85rem;border:1px solid #e8eef5;border-radius:12px;background:#fafbfc
}
.pms-show .mail-step-copy{display:flex;align-items:center;gap:10px;min-width:0;flex:1 1 240px}
.pms-show .mail-step-copy .ico{
    width:34px;height:34px;border-radius:9px;background:#ecfdf5;color:#059669;
    display:inline-flex;align-items:center;justify-content:center;font-size:.95rem;flex:0 0 auto;line-height:1
}
.pms-show .mail-step-copy .ico i{display:block;line-height:1}
.pms-show .mail-step-copy p{margin:0;font-size:.8rem;color:#334155;line-height:1.35;font-weight:600}
.pms-show .mail-step-acts{display:flex;flex-wrap:nowrap;gap:8px;align-items:center;margin-left:auto;flex:0 0 auto}
.pms-show .mail-ghost{
    display:inline-flex;align-items:center;justify-content:center;gap:6px;height:34px;padding:0 12px;border-radius:10px;
    border:1.5px solid #dbe3f0;background:#fff;color:#334155;font-size:.78rem;font-weight:750;
    text-decoration:none;cursor:pointer;line-height:1;white-space:nowrap
}
.pms-show .mail-ghost i{display:inline-flex;align-items:center;line-height:1;font-size:.9rem}
.pms-show .mail-ghost:hover{border-color:#99f6e4;background:#ecfdf5;color:#0f766e}
.pms-show .mail-ghost.primary{border-color:#009B80;color:#009B80}
.pms-show .mail-ghost.primary:hover{background:#009B80;color:#fff}

/* Side drawer for mail compose / view (compact) */
.pms-drawer-backdrop{
    position:fixed;inset:0;z-index:12040;background:rgba(15,23,42,.4);
    opacity:0;visibility:hidden;transition:opacity .2s ease,visibility .2s ease
}
.pms-drawer-backdrop.open{opacity:1;visibility:visible}
.pms-drawer{
    position:fixed;top:0;right:0;bottom:0;z-index:12050;width:min(400px,100vw);
    background:#fff;box-shadow:-10px 0 28px rgba(15,23,42,.14);
    display:flex;flex-direction:column;transform:translateX(104%);transition:transform .22s ease;
    padding-top:env(safe-area-inset-top,0);padding-bottom:env(safe-area-inset-bottom,0)
}
.pms-drawer.is-wide{width:min(720px,100vw)}
.pms-drawer.open{transform:translateX(0)}
.pms-drawer .pdw-head{
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    padding:12px 14px;border-bottom:1px solid #e8eef5;background:#f8fafc;flex-shrink:0
}
.pms-drawer .pdw-title-wrap{display:flex;align-items:center;gap:10px;min-width:0;flex:1}
.pms-drawer .pdw-ico{
    width:32px;height:32px;border-radius:9px;background:#ecfdf5;color:#0f766e;
    display:inline-flex;align-items:center;justify-content:center;font-size:.95rem;flex-shrink:0
}
.pms-drawer .pdw-ico.is-view{background:#eff6ff;color:#2563eb}
.pms-drawer .pdw-ico.is-prior{background:#eef2ff;color:#4338ca}
.pms-drawer .pdw-ico.is-excel{background:#ecfdf5;color:#047857}
.pms-drawer .pdw-title{margin:0;font-size:.92rem;font-weight:800;color:#0f172a;line-height:1.2}
.pms-drawer .pdw-sub{margin-top:1px;font-size:.7rem;color:#64748b;line-height:1.3}
.pms-drawer .pdw-close{
    width:30px;height:30px;border:0;border-radius:8px;background:#fff;color:#64748b;border:1px solid #e2e8f0;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;font-size:.8rem
}
.pms-drawer .pdw-close:hover{background:#f1f5f9;color:#0f172a}
.pms-drawer .pdw-body{flex:1 1 auto;overflow:auto;padding:12px 14px;-webkit-overflow-scrolling:touch}
.pms-drawer .pdw-foot{
    display:flex;justify-content:stretch;align-items:center;gap:8px;flex-shrink:0;
    padding:10px 14px calc(10px + env(safe-area-inset-bottom,0));
    border-top:1px solid #e8eef5;background:#fff
}
.pms-drawer .pdw-foot .btn-cancel,
.pms-drawer .pdw-foot .pd-btn{
    flex:1 1 0;height:36px;padding:0 12px;border-radius:9px;font-size:.78rem;font-weight:750;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;line-height:1
}
.pms-drawer .pdw-foot .btn-cancel{
    border:1.5px solid #dbe3f0;background:#fff;color:#334155
}
.pms-drawer .pdw-foot .btn-cancel:hover{background:#f8fafc;border-color:#cbd5e1}
.pms-drawer .pdw-foot .pd-btn{
    border:0;background:#009B80;color:#fff;box-shadow:0 4px 10px rgba(0,155,128,.2)
}
.pms-drawer .pdw-foot .pd-btn:hover{background:#007F68;color:#fff}
.pms-drawer .form-label{font-size:.68rem;font-weight:750;color:#64748b;text-transform:uppercase;letter-spacing:.02em;margin-bottom:.28rem}
.pms-drawer .form-control,.pms-drawer .form-select{
    border-radius:8px;border:1.5px solid #dbe3f0;font-size:.8rem;min-height:34px;padding:.4rem .65rem
}
.pms-drawer textarea.form-control{min-height:0;padding:.5rem .65rem}
.pms-drawer .kv-mail{display:flex;flex-direction:column;gap:8px}
.pms-drawer .kv-mail-grid{
    display:grid;grid-template-columns:1fr 1fr;gap:6px
}
.pms-drawer .kv-mail .row-m{
    padding:7px 9px;border:1px solid #eef2f7;border-radius:8px;background:#f8fafc;min-width:0
}
.pms-drawer .kv-mail .row-m.span-2{grid-column:1 / -1}
.pms-drawer .kv-mail .k{
    font-size:.6rem;font-weight:750;text-transform:uppercase;letter-spacing:.03em;color:#64748b;
    margin:0 0 3px;display:inline-flex;align-items:center;gap:4px;line-height:1
}
.pms-drawer .kv-mail .k i{font-size:.68rem;color:#64748b}
.pms-drawer .kv-mail .v{
    font-size:.76rem;font-weight:650;color:#0f172a;margin:0;
    white-space:pre-wrap;word-break:break-word;line-height:1.35
}
.pms-drawer .kv-mail .v.is-msg{max-height:140px;overflow:auto;font-size:.74rem;line-height:1.4}
.pms-drawer .mail-attach{
    display:flex;align-items:center;gap:8px;padding:8px 10px;margin-top:0;
    border:1px solid #d1fae5;border-radius:8px;background:#f0fdf9
}
.pms-drawer .mail-attach.is-prior{border-color:#e2e8f0;background:#f8fafc}
.pms-drawer .mail-attach .ma-ico{
    width:28px;height:28px;border-radius:7px;background:#009B80;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:.85rem;flex:0 0 auto
}
.pms-drawer .mail-attach.is-prior .ma-ico{background:#64748b}
.pms-drawer .mail-attach .ma-meta{flex:1 1 auto;min-width:0}
.pms-drawer .mail-attach .ma-name{font-size:.72rem;font-weight:750;color:#0f172a;line-height:1.2;word-break:break-word}
.pms-drawer .mail-attach .ma-sub{font-size:.62rem;color:#64748b;margin-top:1px;font-weight:600}
.pms-drawer .mail-attach .ma-dl{
    display:inline-flex;align-items:center;justify-content:center;gap:4px;height:30px;padding:0 10px;border-radius:8px;
    border:0;background:#009B80;color:#fff;font-size:.68rem;font-weight:750;
    text-decoration:none;flex:0 0 auto;white-space:nowrap
}
.pms-drawer .mail-attach .ma-dl:hover{background:#007F68;color:#fff}
.pms-drawer .mail-attach .ma-badge{
    font-size:.58rem;font-weight:800;text-transform:uppercase;letter-spacing:.03em;
    color:#059669;background:#d1fae5;border-radius:999px;padding:2px 6px;flex:0 0 auto
}
@media (max-width:419.98px){
    .pms-drawer .kv-mail-grid{grid-template-columns:1fr}
}
.pms-drawer .mail-chip{
    display:flex;align-items:center;gap:8px;padding:7px 9px;margin-bottom:10px;
    border:1px solid #dbeafe;border-radius:8px;background:#eff6ff
}
.pms-drawer .mail-chip .mc-ico{
    width:28px;height:28px;border-radius:7px;background:#2563eb;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:.8rem;flex:0 0 auto
}
.pms-drawer .mail-chip .mc-name{font-size:.74rem;font-weight:750;color:#0f172a;line-height:1.2}
.pms-drawer .mail-chip .mc-sub{font-size:.64rem;color:#64748b;margin-top:1px;font-weight:600}
.pms-drawer .pdw-hint{
    display:flex;align-items:flex-start;gap:7px;padding:7px 9px;margin-bottom:10px;
    border-radius:8px;border:1px solid #bae6fd;background:#f0f9ff;font-size:.7rem;color:#0369a1;line-height:1.35;font-weight:600
}
.pms-drawer .pdw-hint i{color:#0284c7;margin-top:1px;flex:0 0 auto}
.pms-drawer .pdw-hint.warn{border-color:#c7d2fe;background:#eef2ff;color:#3730a3}
.pms-drawer .pdw-hint.warn i{color:#4338ca}
body.pms-drawer-open{overflow:hidden}

/* Section 2 · Bank Reply (mockup layout) */
.pms-show .reply-step{padding:.1rem 0}
.pms-show .reply-step-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:.9rem
}
.pms-show .reply-step-title{display:flex;align-items:flex-start;gap:10px;min-width:0}
.pms-show .reply-step-title .step-num{
    width:28px;height:28px;border-radius:999px;background:#009B80;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:800;flex:0 0 auto;margin-top:1px
}
.pms-show .reply-step-title .step-num.is-pending{
    background:#fff;border:2px solid #009B80;color:#009B80
}
.pms-show .reply-step-title .step-num.is-locked{
    background:#f1f5f9;border:2px solid #cbd5e1;color:#94a3b8
}
.pms-show .reply-step-title h5{margin:0;font-size:.95rem;font-weight:800;color:var(--text);line-height:1.25}
.pms-show .reply-step-title p{margin:.2rem 0 0;font-size:.76rem;color:#64748b;line-height:1.35;font-weight:600}
.pms-show .reply-grid{
    display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:14px 16px;align-items:stretch
}
.pms-show .reply-col{display:flex;flex-direction:column;gap:12px;min-width:0}
.pms-show .reply-col.msg{min-height:100%}
.pms-show .reply-field .form-label{margin-bottom:.35rem}
.pms-show .reply-file-box{
    display:flex;align-items:center;gap:10px;min-height:46px;padding:8px 10px;
    border:1.5px solid #dbe3f0;border-radius:10px;background:#fff;cursor:pointer;transition:border-color .15s,background .15s
}
.pms-show .reply-file-box:hover{border-color:#99f6e4;background:#f0fdf9}
.pms-show .reply-file-box.has-file{border-color:#a7f3d0;background:#f0fdf9}
.pms-show .reply-file-box.is-invalid{border-color:#f87171}
.pms-show .reply-file-box .rf-ico{
    width:32px;height:32px;border-radius:8px;background:#009B80;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:1rem;flex:0 0 auto
}
.pms-show .reply-file-box .rf-meta{flex:1 1 auto;min-width:0}
.pms-show .reply-file-box .rf-name{font-size:.78rem;font-weight:750;color:#0f172a;line-height:1.2;word-break:break-all}
.pms-show .reply-file-box .rf-sub{font-size:.66rem;color:#64748b;margin-top:1px;font-weight:600}
.pms-show .reply-file-box .rf-clear{
    width:28px;height:28px;border:0;border-radius:8px;background:#fee2e2;color:#b91c1c;
    display:none;align-items:center;justify-content:center;cursor:pointer;flex:0 0 auto
}
.pms-show .reply-file-box.has-file .rf-clear{display:inline-flex}
.pms-show .reply-file-box input[type=file]{display:none}
.pms-show .reply-dt{
    display:grid;grid-template-columns:1fr 1fr;gap:8px
}
.pms-show .reply-dt .pms-date-wrap .form-control,
.pms-show .reply-dt .pms-date-wrap .flatpickr-alt{
    min-height:40px;height:40px;font-size:.8rem;border-radius:10px
}
.pms-show .reply-msg-box{
    display:flex;flex-direction:column;height:100%;min-height:148px
}
.pms-show .reply-msg-box textarea{
    flex:1 1 auto;min-height:148px;resize:vertical;border-radius:10px
}
.pms-show .reply-foot{
    display:flex;justify-content:flex-end;margin-top:14px
}
.pms-show .reply-foot .pd-btn{
    height:38px;padding:0 16px;border-radius:10px;font-size:.8rem;font-weight:750;
    display:inline-flex;align-items:center;gap:7px;background:#009B80;border:0;color:#fff
}
.pms-show .reply-foot .pd-btn:hover{background:#007F68;color:#fff}
.pms-show .reply-current{
    display:flex;align-items:center;gap:10px;padding:8px 10px;margin-bottom:12px;
    border:1px solid #a7f3d0;border-radius:10px;background:#ecfdf5
}
.pms-show .reply-current .rc-ico{
    width:30px;height:30px;border-radius:8px;background:#059669;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto
}
.pms-show .reply-current .rc-meta{flex:1 1 auto;min-width:0}
.pms-show .reply-current .rc-name{font-size:.76rem;font-weight:750;color:#0f172a;word-break:break-all}
.pms-show .reply-current .rc-sub{font-size:.66rem;color:#047857;font-weight:600;margin-top:1px}
.pms-show .reply-current a{
    height:30px;padding:0 10px;border-radius:8px;border:0;background:#009B80;color:#fff;
    display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:750;text-decoration:none;flex:0 0 auto
}
.pms-show .reply-current a:hover{background:#007F68;color:#fff}
@media (max-width:767.98px){
    .pms-show .reply-grid{grid-template-columns:1fr}
    .pms-show .reply-dt{grid-template-columns:1fr}
}

/* Section 3 · Review metric cards */
.pms-show .review-metrics{
    display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:0 0 14px
}
.pms-show .rv-card{
    display:flex;align-items:center;gap:10px;min-width:0;padding:10px 12px;
    border:1px solid transparent;border-radius:12px;background:#f8fafc
}
.pms-show .rv-card .rv-ico{
    width:34px;height:34px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;
    font-size:.95rem;flex:0 0 auto
}
.pms-show .rv-card .rv-meta{min-width:0;flex:1 1 auto}
.pms-show .rv-card .rv-lbl{
    display:block;font-size:.66rem;font-weight:750;line-height:1.2;margin:0 0 2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis
}
.pms-show .rv-card .rv-val{
    display:block;font-size:.84rem;font-weight:800;color:#0f172a;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis
}
.pms-show .rv-card.tone-green{background:#ecfdf5;border-color:#bbf7d0}
.pms-show .rv-card.tone-green .rv-ico{background:#d1fae5;color:#059669}
.pms-show .rv-card.tone-green .rv-lbl{color:#047857}
.pms-show .rv-card.tone-blue{background:#eff6ff;border-color:#bfdbfe}
.pms-show .rv-card.tone-blue .rv-ico{background:#dbeafe;color:#2563eb}
.pms-show .rv-card.tone-blue .rv-lbl{color:#1d4ed8}
.pms-show .rv-card.tone-rose{background:#fff1f2;border-color:#fecdd3}
.pms-show .rv-card.tone-rose .rv-ico{background:#ffe4e6;color:#e11d48}
.pms-show .rv-card.tone-rose .rv-lbl{color:#be123c}
.pms-show .rv-card.tone-rose .rv-val{color:#9f1239}
.pms-show .review-excel-foot{
    display:flex;justify-content:center;align-items:center;width:100%;margin:10px 0 0;padding:0
}
.pms-show .review-excel-btn{
    box-sizing:border-box;appearance:none;-webkit-appearance:none;
    display:inline-flex;align-items:center;justify-content:center;gap:7px;
    width:auto;max-width:100%;min-height:36px;height:36px;margin:0;padding:0 18px;
    border:1px solid #cbd5e1;border-radius:999px;
    background:#fff;color:#1e3a5f;
    font-size:.78rem;font-weight:700;line-height:1;letter-spacing:0;
    text-align:center;white-space:nowrap;cursor:pointer;
    box-shadow:0 1px 2px rgba(15,23,42,.04);
    transition:background .15s,color .15s,border-color .15s,box-shadow .15s
}
.pms-show .review-excel-btn i{
    font-size:.86rem;line-height:1;display:inline-flex;align-items:center;flex:0 0 auto;color:inherit
}
.pms-show .review-excel-btn:hover{
    background:#f8fafc;border-color:#94a3b8;color:#0f172a;box-shadow:0 2px 6px rgba(15,23,42,.06)
}
.pms-show .review-excel-btn:focus-visible{
    outline:0;box-shadow:0 0 0 3px rgba(148,163,184,.35)
}
.pms-show .review-excel-btn:disabled{opacity:.55;cursor:not-allowed;box-shadow:none}
.pms-show .review-excel-btn:disabled:hover{background:#fff;border-color:#cbd5e1;color:#1e3a5f}
@media (max-width:1199.98px){
    .pms-show .review-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media (max-width:767.98px){
    .pms-show .review-metrics{grid-template-columns:1fr 1fr}
}

/* Compare — drawer table */
.pms-drawer .cmp-summary,
.pms-show .cmp-summary{
    display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 .75rem
}
.pms-drawer .cmp-chip,
.pms-show .cmp-chip{
    display:inline-flex;align-items:center;gap:5px;height:26px;padding:0 10px;border-radius:999px;
    font-size:.68rem;font-weight:750;border:1px solid transparent
}
.pms-drawer .cmp-chip.ok,.pms-show .cmp-chip.ok{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.pms-drawer .cmp-chip.bad,.pms-show .cmp-chip.bad{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
.pms-drawer .cmp-chip.na,.pms-show .cmp-chip.na{background:#f8fafc;border-color:#e2e8f0;color:#64748b}
.pms-drawer .cmp-wrap,
.pms-show .cmp-wrap{
    border:1px solid #e8eef5;border-radius:10px;overflow:auto;background:#fff
}
.pms-drawer .cmp-table,
.pms-show .cmp-table{width:100%;border-collapse:separate;border-spacing:0;margin:0;min-width:520px}
.pms-drawer .cmp-table thead th,
.pms-show .cmp-table thead th{
    font-size:.62rem;font-weight:750;text-transform:uppercase;letter-spacing:.03em;
    color:#64748b;background:#f8fafc;padding:.5rem .7rem;border-bottom:1px solid #eef2f7;
    text-align:left;white-space:nowrap
}
.pms-drawer .cmp-table thead th.col-st,
.pms-show .cmp-table thead th.col-st{width:88px;text-align:center}
.pms-drawer .cmp-table tbody td,
.pms-show .cmp-table tbody td{
    padding:.48rem .7rem;font-size:.76rem;vertical-align:middle;border-bottom:1px solid #f1f5f9;
    color:#0f172a;line-height:1.3
}
.pms-drawer .cmp-table tbody tr:last-child td,
.pms-show .cmp-table tbody tr:last-child td{border-bottom:0}
.pms-drawer .cmp-table tbody tr.is-bad,
.pms-show .cmp-table tbody tr.is-bad{background:#fff7f7}
.pms-drawer .cmp-table tbody tr.is-ok,
.pms-show .cmp-table tbody tr.is-ok{background:#f7fefb}
.pms-drawer .cmp-table .fld,
.pms-show .cmp-table .fld{font-weight:750;color:#334155;font-size:.74rem;white-space:nowrap}
.pms-drawer .cmp-table .src,
.pms-show .cmp-table .src{
    display:block;font-size:.58rem;font-weight:750;text-transform:uppercase;letter-spacing:.03em;
    color:#94a3b8;line-height:1;margin-bottom:2px
}
.pms-drawer .cmp-table .val,
.pms-show .cmp-table .val{font-weight:650;color:#0f172a;word-break:break-word}
.pms-drawer .cmp-table .val.is-empty,
.pms-show .cmp-table .val.is-empty{color:#94a3b8;font-weight:600}
.pms-drawer .cmp-table tr.is-bad .val.bank,
.pms-show .cmp-table tr.is-bad .val.bank{color:#b91c1c;font-weight:750}
.pms-drawer .cmp-table .st,
.pms-show .cmp-table .st{
    display:inline-flex;align-items:center;justify-content:center;gap:3px;
    min-width:68px;height:22px;padding:0 7px;border-radius:999px;
    font-size:.62rem;font-weight:750;line-height:1
}
.pms-drawer .cmp-table .st.ok,.pms-show .cmp-table .st.ok{background:#d1fae5;color:#047857}
.pms-drawer .cmp-table .st.bad,.pms-show .cmp-table .st.bad{background:#fee2e2;color:#b91c1c}
.pms-drawer .cmp-table .st.na,.pms-show .cmp-table .st.na{background:#e2e8f0;color:#64748b}
.pms-drawer .cmp-file{
    display:flex;align-items:center;gap:10px;padding:8px 10px;margin-bottom:12px;
    border:1px solid #a7f3d0;border-radius:10px;background:#ecfdf5
}
.pms-drawer .cmp-file .cf-ico{
    width:30px;height:30px;border-radius:8px;background:#059669;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto
}
.pms-drawer .cmp-file .cf-meta{flex:1 1 auto;min-width:0}
.pms-drawer .cmp-file .cf-name{font-size:.76rem;font-weight:750;color:#0f172a;word-break:break-all}
.pms-drawer .cmp-file .cf-sub{font-size:.66rem;color:#047857;font-weight:600;margin-top:1px}

/* Excel sheet preview (Mail-to-Bank template look) */
.pms-drawer .xls-sheet{
    border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;background:#fff;margin-top:2px
}
.pms-drawer .xls-table{
    width:100%;border-collapse:collapse;margin:0;table-layout:fixed
}
.pms-drawer .xls-table col.xls-lab{width:46%}
.pms-drawer .xls-table col.xls-val{width:54%}
.pms-drawer .xls-table tr.is-head td{
    background:#9f1239;color:#fff;font-weight:800;font-size:.78rem;
    padding:.55rem .7rem;border:1px solid #7f1d1d;line-height:1.25
}
.pms-drawer .xls-table tr.is-head td.xls-k{letter-spacing:.01em}
.pms-drawer .xls-table tr.is-head td.xls-v{font-weight:750}
.pms-drawer .xls-table td{
    padding:.42rem .65rem;font-size:.74rem;vertical-align:middle;
    border:1px solid #cbd5e1;line-height:1.3;word-break:break-word
}
.pms-drawer .xls-table td.xls-k{
    background:#e8eef5;color:#0f172a;font-weight:750
}
.pms-drawer .xls-table td.xls-v{
    background:#fff;color:#0f172a;font-weight:650
}
.pms-drawer .xls-table td.xls-v.is-empty{color:#94a3b8;font-weight:600;font-style:normal}
.pms-drawer .xls-meta{
    display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 .75rem
}

/* Decision — compact horizontal (Section 4) */
.pms-show .dec-step{padding:.1rem 0}
.pms-show .dec-row{
    display:flex;align-items:center;justify-content:space-between;gap:14px 18px;flex-wrap:wrap
}
.pms-show .dec-title{display:flex;align-items:flex-start;gap:10px;min-width:0;flex:1 1 240px}
.pms-show .dec-title .step-num{
    width:28px;height:28px;border-radius:999px;background:#334155;color:#fff;
    display:inline-flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:800;flex:0 0 auto;margin-top:1px
}
.pms-show .dec-title .step-num.is-pending{
    background:#fff;border:2px solid #009B80;color:#009B80
}
.pms-show .dec-title .step-num.is-locked{
    background:#f1f5f9;border:2px solid #cbd5e1;color:#94a3b8
}
.pms-show .dec-title .step-num.is-done{background:#009B80;border:0;color:#fff}
.pms-show .dec-title h5{margin:0;font-size:.95rem;font-weight:800;color:var(--text);line-height:1.25}
.pms-show .dec-title p{margin:.2rem 0 0;font-size:.76rem;color:#64748b;line-height:1.35;font-weight:600}
.pms-show .dec-acts{
    display:inline-flex;align-items:center;justify-content:flex-end;gap:8px;flex:0 0 auto;flex-wrap:wrap
}
.pms-show .dec-btn{
    display:inline-flex;align-items:center;justify-content:center;gap:6px;
    height:36px;min-width:0;width:auto;padding:0 14px;border-radius:10px;
    font-size:.78rem;font-weight:750;border:1.5px solid transparent;cursor:pointer;
    background:#fff;white-space:nowrap;transition:background .15s,border-color .15s,color .15s,box-shadow .15s
}
.pms-show .dec-btn.approve{
    background:#ecfdf5;color:#047857;border-color:#86efac
}
.pms-show .dec-btn.approve:hover{background:#d1fae5;border-color:#34d399;color:#065f46}
.pms-show .dec-btn.reject{
    background:#fff;color:#b91c1c;border-color:#fecaca
}
.pms-show .dec-btn.reject:hover{background:#fef2f2;border-color:#f87171}
.pms-show .dec-btn:disabled{opacity:.55;cursor:not-allowed}
.pms-show .dec-extra{margin-top:12px}
@media (max-width:575.98px){
    .pms-show .dec-acts{width:100%;justify-content:stretch}
    .pms-show .dec-btn{flex:1 1 auto}
}

/* Modal */
.pms-modal{
    position:fixed;inset:0;z-index:2000;display:none;align-items:center;justify-content:center;padding:16px;
    background:rgba(15,23,42,.5)
}
.pms-modal.open{display:flex}
.pms-modal .pm-box{background:#fff;border-radius:16px;width:100%;max-width:520px;max-height:92vh;overflow:auto;box-shadow:0 24px 60px rgba(15,23,42,.3)}
.pms-modal .pm-head{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.1rem;border-bottom:1px solid #eef2f7}
.pms-modal .pm-head h5{margin:0;font-size:1rem;font-weight:800;color:#b91c1c;display:flex;align-items:center;gap:8px}
.pms-modal .pm-close{border:0;background:#f1f5f9;width:32px;height:32px;border-radius:8px;color:#475569;font-size:1rem;line-height:1}
.pms-modal .pm-body{padding:1.1rem}
.pms-modal .pm-foot{padding:.8rem 1.1rem;border-top:1px solid #eef2f7;display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap}
.pms-modal .form-label{font-size:.78rem;font-weight:700;color:#334155;margin-bottom:.3rem}
.pms-modal .form-label .req{color:#dc2626;margin-left:2px}
.pms-modal .form-control{border-radius:10px;border:1.5px solid #dbe3f0;font-size:.84rem}
.pms-modal .form-control.is-invalid{border-color:#f87171}
.pms-modal .invalid-feedback{font-size:.74rem;font-weight:600}
.pms-modal .btn-rej{background:#dc2626;border:0;color:#fff;border-radius:10px;height:38px;padding:0 16px;font-weight:700;font-size:.8rem}
.pms-modal .btn-rej:hover{background:#b91c1c}
.pms-modal .btn-cancel{background:#fff;border:1px solid #dbe3f0;color:#334155;border-radius:10px;height:38px;padding:0 16px;font-weight:700;font-size:.8rem}

/* Timeline */
.pms-show .pms-tl{list-style:none;margin:0;padding:0}
.pms-show .pms-tl li{position:relative;padding:0 0 .95rem 18px;border-left:2px solid #e2e8f0;font-size:.78rem}
.pms-show .pms-tl li:last-child{border-left-color:transparent;padding-bottom:0}
.pms-show .pms-tl li::before{content:'';position:absolute;left:-5px;top:4px;width:8px;height:8px;border-radius:50%;background:#cbd5e1;border:2px solid #fff;box-shadow:0 0 0 1px #e2e8f0}
.pms-show .pms-tl li.done::before{background:#009B80;box-shadow:0 0 0 1px #a7f3d0}
.pms-show .pms-tl li.hold::before{background:#f59e0b;box-shadow:0 0 0 1px #fde68a}
.pms-show .pms-tl li.info::before{background:#2563eb;box-shadow:0 0 0 1px #bfdbfe}
.pms-show .pms-tl li.bad::before{background:#dc2626;box-shadow:0 0 0 1px #fecaca}
.pms-show .pms-tl li.bad{border-left-color:#fecaca}
.pms-show .pms-tl li.bad .t{color:#b91c1c}
.pms-show .pms-tl li.hold .t{color:#b45309}
.pms-show .pms-tl .t{font-weight:750;color:var(--text);line-height:1.35}
.pms-show .pms-tl .d{color:var(--muted);margin-top:2px;font-size:.74rem}
.pms-show .pms-tl .m{color:#94a3b8;margin-top:2px;font-size:.7rem}
.pms-show .pms-tl .tag{
    display:inline-block;margin-left:4px;padding:1px 6px;border-radius:999px;
    font-size:.62rem;font-weight:750;line-height:1.2;vertical-align:1px
}
.pms-show .pms-tl .tag.ok{background:#d1fae5;color:#047857}
.pms-show .pms-tl .tag.bad{background:#fee2e2;color:#b91c1c}
.pms-show .pms-tl .tag.warn{background:#ffedd5;color:#c2410c}
.pms-show .pms-tl .tag.info{background:#dbeafe;color:#1d4ed8}
.pms-show .pms-tl .tag.slate{background:#e2e8f0;color:#475569}
.pms-show .pms-wf{list-style:none;margin:0;padding:0}
.pms-show .pms-wf li{
    display:grid;grid-template-columns:18px minmax(0,1fr) auto;gap:8px;align-items:start;
    position:relative;padding:0 0 .85rem
}
.pms-show .pms-wf li:last-child{padding-bottom:0}
.pms-show .pms-wf li:not(:last-child)::after{
    content:'';position:absolute;left:8px;top:18px;bottom:0;width:2px;background:#e2e8f0
}
.pms-show .pms-wf-dot{
    width:18px;height:18px;border-radius:999px;border:2px solid #cbd5e1;background:#fff;
    display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:.65rem;z-index:1;position:relative
}
.pms-show .pms-wf li.done .pms-wf-dot{background:#10b981;border-color:#10b981}
.pms-show .pms-wf li.hold .pms-wf-dot{background:#fff;border-color:#f97316;color:#f97316}
.pms-show .pms-wf li.pending .pms-wf-dot{background:#fff;border-color:#cbd5e1}
.pms-show .pms-wf li.bad .pms-wf-dot{background:#dc2626;border-color:#dc2626;color:#fff}
.pms-show .pms-wf-title{font-size:.78rem;font-weight:750;color:#0f172a;margin:0;line-height:1.25}
.pms-show .pms-wf-detail{font-size:.7rem;color:#64748b;margin:.15rem 0 0}
.pms-show .pms-wf-meta{text-align:right;white-space:nowrap}
.pms-show .pms-wf-time{font-size:.68rem;color:#94a3b8;display:block}
.pms-show .pms-wf-badge{
    display:inline-block;margin-top:3px;padding:2px 7px;border-radius:999px;font-size:.65rem;font-weight:750;
    background:#f1f5f9;color:#475569
}
.pms-show .pms-wf-badge.ok{background:#dcfce7;color:#15803d}
.pms-show .pms-wf-badge.info{background:#e0f2fe;color:#0369a1}
.pms-show .pms-wf-badge.bad{background:#fee2e2;color:#b91c1c}
.pms-show .pms-wf-badge.resub{background:#eef2ff;color:#4338ca}
.pms-show .wf-track{margin:0 0 .85rem}
.pms-show .wf-track:last-child{margin-bottom:0}
.pms-show .wf-track-label{
    display:flex;align-items:center;gap:6px;margin:0 0 .55rem;
    font-size:.66rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#64748b
}
.pms-show .wf-track-label i{font-size:.75rem;color:#009B80}
.pms-show .wf-track.is-parallel .wf-track-label i{color:#2563eb}
.pms-show .wf-track-hint{font-size:.64rem;font-weight:600;text-transform:none;letter-spacing:0;color:#94a3b8;margin-left:auto}

/* Follow-up table */
.pms-show .fu-table{width:100%;margin:0;border-collapse:separate;border-spacing:0}
.pms-show .fu-table thead th{font-size:.66rem;font-weight:750;letter-spacing:.03em;text-transform:uppercase;padding:.65rem .75rem;background:#f1f5f9;color:#475569;border-bottom:1px solid #e2e8f0;white-space:nowrap}
.pms-show .fu-table tbody td{padding:.75rem .75rem;font-size:.82rem;vertical-align:middle;border-bottom:1px solid #f1f5f9;color:#334155}
.pms-show .fu-table tbody tr:last-child td{border-bottom:0}
.pms-show .fu-type{display:inline-flex;align-items:center;gap:7px;font-weight:700;color:#0f172a}
.pms-show .fu-type .ico{width:26px;height:26px;border-radius:8px;background:#ecfdf5;color:#009B80;display:inline-flex;align-items:center;justify-content:center;font-size:.78rem;flex:0 0 auto}
.pms-show .fu-subject{font-weight:750;color:#0f172a}
.pms-show .fu-ico-btn{
    width:32px;height:32px;border-radius:999px;border:0;display:inline-flex;align-items:center;justify-content:center;
    font-size:.85rem;cursor:pointer;transition:background .15s,color .15s
}
.pms-show .fu-ico-btn.edit{background:#eef2ff;color:#4338ca}
.pms-show .fu-ico-btn.edit:hover{background:#e0e7ff}
.pms-show .fu-ico-btn.del{background:#fee2e2;color:#b91c1c}
.pms-show .fu-ico-btn.del:hover{background:#fecaca}
.pms-show .fu-ico-btn.done{background:#ecfdf5;color:#047857}
.pms-show .fu-ico-btn.done:hover{background:#d1fae5}
.pms-show .btn-add-fu{
    display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border-radius:10px;
    border:1.5px solid #009B80;background:#fff;color:#009B80;font-size:.8rem;font-weight:750;cursor:pointer
}
.pms-show .btn-add-fu:hover{background:#ecfdf5}
.pms-show .pd-pill.open-st{background:#ffedd5;color:#c2410c;border:1px solid #fed7aa}
.pms-show .pd-pill.resub{background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe}
.pms-show .pd-sub .pd-pill{
    margin-left:2px;vertical-align:middle;
    display:inline-flex;align-items:center;gap:4px;line-height:1.15;height:22px;box-sizing:border-box
}
.pms-show .pd-pill.resub i{font-size:.72rem;line-height:1}
.pms-show .resub-banner{
    display:flex;align-items:flex-start;gap:10px;margin:0 0 12px;padding:.75rem .9rem;
    border:1px solid #c7d2fe;border-radius:12px;background:#eef2ff;color:#312e81;font-size:.82rem;line-height:1.4
}
.pms-show .resub-banner i{color:#4338ca;font-size:1.05rem;margin-top:1px;flex:0 0 auto}
.pms-show .resub-banner strong{font-weight:800}
.pms-show .resub-banner .rb-meta{margin-top:4px;font-size:.75rem;color:#4338ca;font-weight:650}
.pms-modal .pm-head h5.is-teal{color:#0f766e}
.pms-modal .btn-save-fu{background:#009B80;border:0;color:#fff;border-radius:10px;height:38px;padding:0 16px;font-weight:700;font-size:.8rem}
.pms-modal .btn-save-fu:hover{background:#007F68}

/* Snapshot */
.pms-show .snap-card .sec-head{padding:.6rem .75rem}
.pms-show .snap-card .sec-ico{width:28px;height:28px;border-radius:8px;font-size:.82rem}
.pms-show .snap-card .sec-head h5{font-size:.84rem}
.pms-show .snap-card .sec-head p{font-size:.66rem;margin-top:0}
.pms-show .snap-card .sec-body{padding:.6rem .7rem .7rem}
.pms-show .snap-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px}
.pms-show .snap-tile{display:flex;align-items:flex-start;gap:7px;padding:.5rem .55rem;border-radius:9px;border:1px solid transparent;min-width:0}
.pms-show .snap-tile .ico{width:24px;height:24px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;flex:0 0 auto;margin-top:1px}
.pms-show .snap-tile .meta{min-width:0;flex:1 1 auto}
.pms-show .snap-tile .lbl{font-size:.58rem;font-weight:700;text-transform:uppercase;letter-spacing:.03em;color:#64748b;line-height:1.15;margin:0}
.pms-show .snap-tile .val{font-size:.74rem;font-weight:750;color:var(--text);line-height:1.25;margin:.1rem 0 0;word-break:break-word}
.pms-show .snap-tile .val .pd-pill{font-size:.62rem;padding:.1rem .4rem;line-height:1.2;display:inline-flex;align-items:center;gap:3px}
.pms-show .snap-tile.tone-teal{background:#ecfdf5;border-color:#a7f3d0}
.pms-show .snap-tile.tone-teal .ico{background:#059669;color:#fff}
.pms-show .snap-tile.tone-blue{background:#eff6ff;border-color:#bfdbfe}
.pms-show .snap-tile.tone-blue .ico{background:#2563eb;color:#fff}
.pms-show .snap-tile.tone-amber{background:#fff7ed;border-color:#fed7aa}
.pms-show .snap-tile.tone-amber .ico{background:#ea580c;color:#fff}
.pms-show .snap-tile.tone-slate{background:#f8fafc;border-color:#e2e8f0}
.pms-show .snap-tile.tone-slate .ico{background:#64748b;color:#fff}
.pms-show .snap-tile.tone-bad{background:var(--bad-soft);border-color:#fecaca}
.pms-show .snap-tile.tone-bad .ico{background:#dc2626;color:#fff}
.pms-show .snap-tile.span-2{grid-column:1 / -1}

/* Attachments */
.pms-show .att-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px}
.pms-show .att-list li{display:flex;align-items:center;gap:10px;padding:.55rem .65rem;border:1px solid #eef2f7;border-radius:10px;background:#fbfdff;min-width:0}
.pms-show .att-list .a-ico{width:30px;height:30px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:#d1fae5;color:#059669;flex:0 0 auto}
.pms-show .att-list .a-ico.bad{background:#fee2e2;color:#dc2626}
.pms-show .att-list .a-ico.off{background:#f1f5f9;color:#94a3b8}
.pms-show .att-list .a-meta{flex:1 1 auto;min-width:0}
.pms-show .att-list .a-name{font-size:.78rem;font-weight:750;color:var(--text);word-break:break-all;line-height:1.25}
.pms-show .att-list .a-sub{font-size:.68rem;color:var(--muted)}
.pms-show .att-list a.a-dl{color:var(--pms-dark);font-size:1.05rem;text-decoration:none}

@media (max-width:1199.98px){
    .pms-show .pms-side{position:static}
}
@media (max-width:991.98px){
    .pms-show .pms-grid{grid-template-columns:1fr}
    .pms-show .pms-ribbon .rb-item{border-right:0;border-bottom:1px solid #eef2f7;padding:8px 4px;flex:1 1 45%}
    .pms-show .pms-ribbon .rb-lead{margin:4px 8px 4px 0}
    .pms-show .pms-jump{flex-wrap:nowrap;overflow-x:auto;padding-bottom:4px}
    .pms-show .pms-jump a{white-space:nowrap}
}
@media (max-width:767.98px){
    .pms-show .kv-split{grid-template-columns:1fr}
    .pms-show .kv-split .kv-col + .kv-col{padding-left:0;border-left:0;border-top:1px solid #eef2f7;padding-top:12px}
    .pms-show .cmp-table thead th:nth-child(2),
    .pms-show .cmp-table thead th:nth-child(3),
    .pms-show .cmp-table tbody td:nth-child(2),
    .pms-show .cmp-table tbody td:nth-child(3){min-width:110px}
    .pms-show .flow .ss{display:none}
    .pms-show .flow .dot{width:24px;height:24px;font-size:.68rem}
    .pms-show .flow li::before{top:12px}
    .pms-show .pms-dd-menu{right:auto;left:0}
}
@media (max-width:575.98px){
    .pms-show .kv-grid,.pms-show .kv-grid.cols-3{grid-template-columns:1fr}
    .pms-show .flow .st{font-size:.68rem}
    .pms-show .mail-step-body{align-items:stretch}
    .pms-show .mail-step-acts{margin-left:0;flex-wrap:wrap;width:100%}
    .pms-show .mail-step-acts .mail-ghost{flex:1 1 auto}
}
</style>
@endpush

@section('content')
@php
    $case = $item->loanCase;
    $disb = $item->disbursement;
    $inr = fn ($n) => '₹ '.number_format((float) $n, 0);
    $pctLabel = function ($v) {
        if ($v === null || $v === '') {
            return null;
        }

        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.').'%';
    };
    $misSnap = is_array($case?->branch_mis) ? $case->branch_mis : [];
    $disbApp = $case?->bankApplications
        ?->sortByDesc('id')
        ->first(fn ($ba) => ($ba->normalizedDisbursementDetails()['amount'] ?? null) !== null)
        ?? $case?->bankApplications?->sortByDesc('id')->first();
    $bankLoginApp = $case?->bankApplications
        ?->sortByDesc('id')
        ->first(fn ($ba) => filled($ba->application_ref))
        ?? $disbApp;
    $bankLoginId = filled($bankLoginApp?->application_ref)
        ? (string) $bankLoginApp->application_ref
        : null;
    $disbDetails = $disbApp ? $disbApp->normalizedDisbursementDetails() : [];
    $reviewAmt = $disb?->amount
        ?? ($disbDetails['amount'] ?? null)
        ?? ($misSnap['disb_amount'] ?? $misSnap['disb_amt'] ?? null);
    $reviewDateRaw = $disb?->disbursed_on
        ?? ($disbDetails['disbursed_on'] ?? null)
        ?? ($misSnap['disb_date'] ?? null);
    $reviewDateLabel = '—';
    if ($reviewDateRaw) {
        try {
            $reviewDateLabel = \Illuminate\Support\Carbon::parse($reviewDateRaw)->format('d M Y');
        } catch (\Throwable) {
            $reviewDateLabel = (string) $reviewDateRaw;
        }
    }
    $reviewPayinPct = $disbDetails['payin_pct'] ?? ($misSnap['payin_pct'] ?? null);
    $reviewPayinAmt = $disbDetails['payin_amt'] ?? null;
    if ($reviewPayinAmt === null && $reviewAmt !== null && $reviewPayinPct !== null) {
        $reviewPayinAmt = round((float) $reviewAmt * ((float) $reviewPayinPct / 100), 2);
    }
    $reviewPayoutPct = $disbDetails['payout_pct'] ?? ($misSnap['payout_pct'] ?? null);
    $reviewPayoutAmt = $disbDetails['payout_amt'] ?? null;
    if ($reviewPayoutAmt === null && $reviewAmt !== null && $reviewPayoutPct !== null) {
        $reviewPayoutAmt = round((float) $reviewAmt * ((float) $reviewPayoutPct / 100), 2);
    }
    $reviewNet = $disbDetails['net_revenue'] ?? ($misSnap['net_revenue'] ?? null);
    if ($reviewNet === null && $reviewPayinAmt !== null && $reviewPayoutAmt !== null) {
        $reviewNet = round((float) $reviewPayinAmt - (float) $reviewPayoutAmt, 2);
    }
    $reviewPayinLabel = ($reviewPayinPct !== null || $reviewPayinAmt !== null)
        ? trim(($pctLabel($reviewPayinPct) ?: '—').($reviewPayinAmt !== null ? ' · '.$inr($reviewPayinAmt) : ''))
        : '—';
    $reviewPayoutLabel = ($reviewPayoutPct !== null || $reviewPayoutAmt !== null)
        ? trim(($pctLabel($reviewPayoutPct) ?: '—').($reviewPayoutAmt !== null ? ' · '.$inr($reviewPayoutAmt) : ''))
        : '—';
    $fmtPill = function (?string $status) {
        $s = (string) $status;
        return match (true) {
            in_array($s, ['Verified', 'Completed'], true) => 'ok',
            in_array($s, ['Pending Verification', 'Pending', 'In Progress', 'On Hold', 'Due', 'Scheduled', 'Awaiting Bank Reply'], true) => 'warn',
            in_array($s, ['Rejected', 'Overdue', 'Closed', 'Cancelled'], true) => 'bad',
            default => 'info',
        };
    };

    $email = data_get($case?->customer_details, 'email')
        ?: data_get($case?->customer_details, 'applicant.email')
        ?: null;

    $bankerEmailDefault = $bankerEmailDefault ?? '';
    $bankReplyCompare = $bankReplyCompare ?? [];
    $processingStep = (int) ($processingStep ?? $item->processingStep());
    $branches = $branches ?? collect();
    $pmsUsers = $pmsUsers ?? collect();

    $mailSent = $item->hasBankMailBeenSent(); // current cycle only
    $hasPriorMail = $item->hasStoredBankMail(); // any previous snapshot (for View Email)
    $needsRemail = $item->wasResubmitted() && ! $mailSent;
    $hasReply = $item->hasBankReply();
    $canMail = $item->canMailBanker();
    $canUpload = $item->canUploadBankReply();
    $canDecide = $item->canCompleteVerification();
    $isVerified = $item->status === 'Verified';
    $isRejected = $item->status === 'Rejected';
    $rejectReason = $item->bank_reject_reason ?: ($isRejected ? $item->verification_remarks : null);

    $templateUrl = $case ? route('goal.pms.mail-to-bank', ['item' => $item, 'format' => 'xlsx']) : null;
    $replyUrl = route('goal.pms.bank-reply.download', $item);

    $mailOld = old('to') !== null;
    $defaultMailSubject = 'Mail to Bank — '.($case?->case_no ?: 'Case').' — '.($case?->customer_name ?: 'Customer');
    $defaultMailBody = $defaultMailBody ?? '';
    if ($defaultMailBody === '') {
        $defaultMailBody = app(\App\Services\Goal\GoalPmsQueueService::class)->defaultBankMailBody($item);
    }
    $mailCustomerSnapshot = $mailCustomerSnapshot ?? app(\App\Services\Goal\GoalPmsQueueService::class)->bankMailCustomerSnapshot($item);
    $mailFormOpen = $errors->has('to') || $errors->has('cc') || $errors->has('body') || $errors->has('subject');
    $sentMailTo = (string) ($item->bank_mail_to ?? '');
    $sentMailCc = (string) ($item->bank_mail_cc ?? '');
    $sentMailSubject = (string) ($item->bank_mail_subject ?? $defaultMailSubject);
    $sentMailBody = (string) ($item->bank_mail_body ?? $defaultMailBody);

    $fuOld = old('followup_type') !== null;
    $openReject = old('verification_result') === 'Rejected' && ($errors->has('verification_remarks') || $errors->has('reject_attachment'));

    // Stepper / compare summary
    $mismatchCount = collect($bankReplyCompare)->filter(fn ($r) => ($r['match'] ?? null) === false)->count();
    $matchCount = collect($bankReplyCompare)->filter(fn ($r) => ($r['match'] ?? null) === true)->count();
    $incompleteCount = collect($bankReplyCompare)->filter(fn ($r) => ($r['match'] ?? null) === null)->count();

    // Full bank Excel sheet rows (all template fields, Excel order)
    $bankReplyPairs = is_array($item->bank_reply_data) ? $item->bank_reply_data : [];
    $bankReplyLookup = [];
    foreach ($bankReplyPairs as $k => $v) {
        $bankReplyLookup[mb_strtolower(trim((string) $k))] = trim((string) $v);
    }
    $sheetValue = static function (array $lookup, string $label): string {
        $want = mb_strtolower(trim($label));
        if (array_key_exists($want, $lookup)) {
            return (string) $lookup[$want];
        }
        foreach ($lookup as $k => $v) {
            if ($k === '' || $want === '') {
                continue;
            }
            if (str_starts_with($k, $want) || str_contains($k, $want) || str_contains($want, $k)) {
                return (string) $v;
            }
        }

        return '';
    };
    $bankReplySheetRows = [];
    foreach (\App\Services\Goal\GoalBranchMisService::bankMailHeadings() as $heading) {
        $val = $sheetValue($bankReplyLookup, $heading);
        if ($heading === 'Code' && $val === '') {
            $val = \App\Exports\GoalPmsBankMailExport::companyHeaderTitle();
        }
        $bankReplySheetRows[] = [
            'label' => $heading,
            'value' => $val,
            'is_header' => $heading === 'Code',
        ];
    }
    $bankReplyFilledCount = collect($bankReplySheetRows)
        ->reject(fn ($r) => ($r['is_header'] ?? false) || trim((string) ($r['value'] ?? '')) === '')
        ->count();
    $bankReplyEmptyCount = max(0, count($bankReplySheetRows) - 1 - $bankReplyFilledCount);
    $steps = [
        [
            'label' => 'Send Email',
            'state' => $mailSent ? 'done' : 'current',
            'sub' => $mailSent
                ? 'Sent '.optional($item->bank_mail_sent_at)->format('d M')
                : ($needsRemail ? 'Re-mail after resubmit' : 'Email the bank'),
        ],
        [
            'label' => 'Receive Reply',
            'state' => $hasReply ? 'done' : ($processingStep === 2 ? 'current' : 'pending'),
            'sub' => $hasReply ? 'Received '.optional($item->bank_reply_received_at)->format('d M') : ($mailSent ? 'Awaiting bank Excel' : 'Locked'),
        ],
        [
            'label' => 'Review & Verify',
            'state' => $processingStep >= 4 ? 'done' : ($processingStep === 3 ? 'current' : 'pending'),
            'sub' => $processingStep >= 4 ? 'Reviewed' : ($processingStep === 3 ? 'Compare CRM vs Bank' : 'Pending reply'),
        ],
        [
            'label' => 'Decision',
            'state' => $isVerified ? 'done' : ($isRejected && $hasReply ? 'rejected' : 'pending'),
            'sub' => $isVerified ? 'Verified' : ($isRejected && $hasReply ? 'Rejected' : ($processingStep === 3 ? 'Approve or reject' : 'Pending')),
        ],
    ];
    if ($processingStep === 3 && ! $isVerified && ! ($isRejected && $hasReply)) {
        $steps[3]['state'] = 'pending';
    }
@endphp

<div class="container-fluid p-4 pd-page pms-show">
    {{-- Hero --}}
    <div class="pd-hero">
        <div>
            <ul class="pd-crumbs">
                <li><a href="{{ url('/') }}">Home</a></li>
                <li class="sep">›</li>
                <li><a href="{{ route('goal.pms.index') }}">PMS Queue</a></li>
                <li class="sep">›</li>
                <li>{{ $case?->case_no ?: 'Details' }}</li>
            </ul>
            <h1 class="pd-title">{{ $case?->case_no ?: 'PMS Case' }}</h1>
            <p class="pd-sub mb-0">
                {{ $case?->customer_name ?: 'Customer' }}
                · {{ $case?->product ?: 'Loan' }}
                · <span class="pd-pill {{ $fmtPill($item->statusLabel()) }}">{{ $item->statusLabel() }}</span>
                @if($item->wasResubmitted())
                    <span class="pd-pill resub" title="Resubmitted on {{ optional($item->resubmitted_at)->format('d M Y, h:i A') }}">
                        <i class="bi bi-arrow-repeat"></i> Resubmitted
                    </span>
                @endif
            </p>
        </div>
        <div class="pd-hero-actions">
            <a href="{{ route('goal.pms.index') }}" class="pd-link-btn">
                <i class="bi bi-arrow-left"></i> Back to Queue
            </a>
            @if($case)
                <a href="{{ route('goal.cases.show', $case) }}" class="pd-link-btn">
                    <i class="bi bi-folder2-open"></i> Loan Case
                </a>
            @endif
            <div class="pms-dd" id="pmsDownloadDd">
                <button type="button" class="pd-link-btn" id="pmsDownloadBtn" aria-haspopup="true" aria-expanded="false">
                    <i class="bi bi-download"></i> Download Case <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
                </button>
                <div class="pms-dd-menu" role="menu">
                    @if($templateUrl)
                        <a href="{{ $templateUrl }}" role="menuitem"><i class="bi bi-file-earmark-excel"></i> Empty Excel Template</a>
                    @else
                        <span class="dd-off"><i class="bi bi-file-earmark-excel"></i> Template unavailable</span>
                    @endif
                    @if($hasReply)
                        <a href="{{ $replyUrl }}" role="menuitem"><i class="bi bi-file-earmark-check"></i> Bank Reply Excel</a>
                    @endif
                </div>
            </div>
            @if($canMail)
                <a href="#mail-bank" class="pd-link-btn primary" data-open-mail="1">
                    <i class="bi bi-send"></i> {{ $mailSent ? 'Resend to Banker' : 'Send to Banker' }}
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill"></i><span>{{ session('success') }}</span></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle-fill"></i><span>{{ session('error') }}</span></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger py-2">
            <div class="fw-bold mb-1"><i class="bi bi-x-circle-fill me-1"></i> Please fix the highlighted fields</div>
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Quick ribbon --}}
    <div class="pms-ribbon">
        <div class="rb-lead" aria-hidden="true"><i class="bi bi-layers-fill"></i></div>
        <div class="rb-item">
            <i class="bi bi-hash rb-ico"></i>
            <div><div class="rb-label">Case Ref</div><div class="rb-value">{{ $case?->case_no ?: '—' }}</div></div>
        </div>
        <div class="rb-item">
            <i class="bi bi-person rb-ico"></i>
            <div><div class="rb-label">Customer</div><div class="rb-value">{{ $case?->customer_name ?: '—' }}</div></div>
        </div>
        <div class="rb-item">
            <i class="bi bi-tag rb-ico"></i>
            <div><div class="rb-label">Product</div><div class="rb-value">{{ $case?->product ?: '—' }}</div></div>
        </div>
        <div class="rb-item">
            <i class="bi bi-cash-stack rb-ico"></i>
            <div><div class="rb-label">Loan Amount</div><div class="rb-value">{{ $case?->loan_amount ? $inr($case->loan_amount) : '—' }}</div></div>
        </div>
        <div class="rb-item">
            <i class="bi bi-building rb-ico"></i>
            <div><div class="rb-label">Branch</div><div class="rb-value">{{ $case?->orgUnit?->name ?: '—' }}</div></div>
        </div>
        <div class="rb-item">
            <i class="bi bi-shield-check rb-ico"></i>
            <div>
                <div class="rb-label">PMS Status</div>
                <div class="rb-value" style="display:flex;flex-wrap:wrap;gap:4px;align-items:center">
                    <span class="pd-pill {{ $fmtPill($item->statusLabel()) }}">{{ $item->statusLabel() }}</span>
                    @if($item->wasResubmitted())
                        <span class="pd-pill resub"><i class="bi bi-arrow-repeat"></i> Resubmitted</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($item->wasResubmitted() && ! $isRejected)
        <div class="resub-banner" role="status">
            <i class="bi bi-arrow-repeat"></i>
            <div>
                <strong>This case was resubmitted after a prior reject.</strong>
                Re-mail the banker and complete a fresh bank-reply cycle.
                <div class="rb-meta">
                    Resubmitted on {{ optional($item->resubmitted_at)->format('d M Y, h:i A') }}
                    @if($rejectReason)
                        · Prior reject reason: {{ $rejectReason }}
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Pill tabs --}}
    <nav class="pms-jump" id="pmsTabs" aria-label="Page sections">
        <a href="#overview" class="is-active"><i class="bi bi-grid-1x2"></i> Overview</a>
        <a href="#mail-bank"><i class="bi bi-envelope-paper"></i> Mail to Bank</a>
        <a href="#review"><i class="bi bi-shield-check"></i> Verification &amp; Review</a>
        <a href="#followups"><i class="bi bi-calendar2-check"></i> Follow-ups</a>
        <a href="#activity"><i class="bi bi-clock-history"></i> Activity</a>
    </nav>

    <div class="pms-grid">
        {{-- ============ MAIN STACK ============ --}}
        <div class="pms-stack">

            {{-- A. Customer & Loan Details --}}
            <section class="sec-card" id="overview">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico ico-blue"><i class="bi bi-person-vcard"></i></span>
                        <div>
                            <h5>Customer &amp; Loan Details</h5>
                            <p>Contact and loan context for this PMS case</p>
                        </div>
                    </div>
                </div>
                <div class="sec-body">
                    <div class="kv-split">
                        <dl class="kv-col mb-0">
                            <div class="kv-col-title">Customer</div>
                            <div class="kv-item">
                                <i class="kv-ico bi bi-person-fill ico-blue" aria-hidden="true"></i>
                                <div class="kv-text">
                                    <dt class="kv-label">Name</dt>
                                    <dd class="kv-value">{{ $case?->customer_name ?: '—' }}</dd>
                                </div>
                            </div>
                            <div class="kv-item">
                                <i class="kv-ico bi bi-telephone ico-teal" aria-hidden="true"></i>
                                <div class="kv-text">
                                    <dt class="kv-label">Phone</dt>
                                    <dd class="kv-value {{ $case?->mobile ? '' : 'muted' }}">{{ $case?->mobile ?: '—' }}</dd>
                                </div>
                            </div>
                            <div class="kv-item">
                                <i class="kv-ico bi bi-envelope ico-amber" aria-hidden="true"></i>
                                <div class="kv-text">
                                    <dt class="kv-label">Email</dt>
                                    <dd class="kv-value {{ $email ? '' : 'muted' }}">{{ $email ?: '—' }}</dd>
                                </div>
                            </div>
                        </dl>
                        <dl class="kv-col mb-0">
                            <div class="kv-col-title">Loan</div>
                            <div class="kv-grid">
                                <div class="kv-item">
                                    <i class="kv-ico bi bi-tag ico-teal" aria-hidden="true"></i>
                                    <div class="kv-text">
                                        <dt class="kv-label">Product</dt>
                                        <dd class="kv-value">{{ $case?->product ?: '—' }}</dd>
                                    </div>
                                </div>
                                <div class="kv-item">
                                    <i class="kv-ico bi bi-hash ico-slate" aria-hidden="true"></i>
                                    <div class="kv-text">
                                        <dt class="kv-label">Case Ref</dt>
                                        <dd class="kv-value">{{ $case?->case_no ?: '—' }}</dd>
                                    </div>
                                </div>
                                <div class="kv-item">
                                    <i class="kv-ico bi bi-currency-rupee ico-teal" aria-hidden="true"></i>
                                    <div class="kv-text">
                                        <dt class="kv-label">Loan Amount</dt>
                                        <dd class="kv-value amt">{{ $case?->loan_amount ? $inr($case->loan_amount) : '—' }}</dd>
                                    </div>
                                </div>
                                <div class="kv-item">
                                    <i class="kv-ico bi bi-building ico-blue" aria-hidden="true"></i>
                                    <div class="kv-text">
                                        <dt class="kv-label">Branch</dt>
                                        <dd class="kv-value">{{ $case?->orgUnit?->name ?: '—' }}</dd>
                                    </div>
                                </div>
                                <div class="kv-item">
                                    <i class="kv-ico bi bi-bank ico-sky" aria-hidden="true"></i>
                                    <div class="kv-text">
                                        <dt class="kv-label">Lender</dt>
                                        <dd class="kv-value">{{ $case?->lender_name ?: ($bankLoginApp?->lender_name ?: '—') }}</dd>
                                    </div>
                                </div>
                                <div class="kv-item">
                                    <i class="kv-ico bi bi-key ico-amber" aria-hidden="true"></i>
                                    <div class="kv-text">
                                        <dt class="kv-label">Bank Login ID</dt>
                                        <dd class="kv-value {{ $bankLoginId ? '' : 'muted' }}">{{ $bankLoginId ?: '—' }}</dd>
                                    </div>
                                </div>
                                <div class="kv-item">
                                    <i class="kv-ico bi bi-person-badge ico-rose" aria-hidden="true"></i>
                                    <div class="kv-text">
                                        <dt class="kv-label">Assigned To</dt>
                                        <dd class="kv-value">{{ $item->assignee?->name ?: 'Unassigned' }}</dd>
                                    </div>
                                </div>
                            </div>
                        </dl>
                    </div>
                </div>
            </section>

            {{-- B. PMS Processing Flow --}}
            <section class="sec-card flow-card" id="flow">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico ico-teal"><i class="bi bi-diagram-3"></i></span>
                        <div>
                            <h5>PMS Processing Flow</h5>
                            <p>Send → reply → review → decide</p>
                        </div>
                    </div>
                </div>
                <div class="sec-body">
                    <ol class="flow">
                        @foreach($steps as $i => $st)
                            <li class="{{ $st['state'] }}">
                                <span class="dot">
                                    @if($st['state'] === 'done')
                                        <i class="bi bi-check-lg"></i>
                                    @elseif($st['state'] === 'rejected')
                                        <i class="bi bi-x-lg"></i>
                                    @else
                                        {{ $i + 1 }}
                                    @endif
                                </span>
                                <div class="st">{{ $st['label'] }}</div>
                                <div class="ss">{{ $st['sub'] }}</div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            {{-- C. Section 1: Email to Bank --}}
            <section class="sec-card" id="mail-bank">
                <div class="sec-body">
                    <div class="mail-step">
                        <div class="mail-step-head">
                            <div class="mail-step-title">
                                @if($mailSent)
                                    <span class="check"><i class="bi bi-check-lg"></i></span>
                                    <h5>1. Email to Bank <span class="done">(Completed)</span></h5>
                                @else
                                    <span class="pending-dot">1</span>
                                    <h5>1. Email to Bank @if($needsRemail)<span class="done" style="color:#4338ca">(Re-mail required)</span>@endif</h5>
                                @endif
                            </div>
                            @if($mailSent)
                                <div class="mail-step-meta">Sent on: {{ optional($item->bank_mail_sent_at)->format('d M Y, h:i A') }}</div>
                            @elseif($needsRemail && $hasPriorMail)
                                <div class="mail-step-meta">Prior mail: {{ optional($item->bank_mail_sent_at)->format('d M Y, h:i A') }} · send a new mail for this cycle</div>
                            @endif
                        </div>

                        <div class="mail-step-body">
                            <div class="mail-step-copy">
                                <span class="ico"><i class="bi bi-envelope"></i></span>
                                <p>
                                    @if($mailSent)
                                        Customer details and empty Excel template were emailed to the bank.
                                    @elseif($needsRemail)
                                        Case was resubmitted — send a new mail to the bank before uploading a reply.
                                    @else
                                        Send customer details and an empty Excel template to the bank.
                                    @endif
                                </p>
                            </div>
                            <div class="mail-step-acts">
                                @if($hasPriorMail)
                                    <button type="button" class="mail-ghost" id="pmsViewMailBtn">
                                        <i class="bi bi-eye"></i> {{ $mailSent ? 'View Email' : 'View Prior Email' }}
                                    </button>
                                @endif
                                @if($templateUrl)
                                    <a href="{{ $templateUrl }}" class="mail-ghost">
                                        <i class="bi bi-file-earmark-text"></i> Download Template
                                    </a>
                                @endif
                                @if($canMail)
                                    @if($mailSent)
                                        <button type="button" class="mail-ghost primary" id="pmsComposeMailBtn" data-mode="resend">
                                            <i class="bi bi-send"></i> Resend Email
                                        </button>
                                    @else
                                        <button type="button" class="mail-ghost primary" id="pmsComposeMailBtn" data-mode="send">
                                            <i class="bi bi-send"></i> {{ $needsRemail ? 'Send Mail Again' : 'Send Mail' }}
                                        </button>
                                    @endif
                                @elseif(! $mailSent)
                                    <span class="pd-muted" style="font-size:.78rem">Mail locked for {{ $item->statusLabel() }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- D. Section 2: Bank Reply --}}
            @php
                $replyDt = old('received_at', optional($item->bank_reply_received_at)->format('Y-m-d H:i') ?: now()->format('Y-m-d H:i'));
                try {
                    $replyCarbon = \Carbon\Carbon::parse($replyDt);
                    $replyDateVal = $replyCarbon->format('Y-m-d');
                    $replyTimeVal = $replyCarbon->format('H:i');
                } catch (\Throwable $e) {
                    $replyDateVal = now()->format('Y-m-d');
                    $replyTimeVal = now()->format('H:i');
                }
                $replyStatusPill = ! $mailSent
                    ? ['Locked', 'slate']
                    : ($hasReply ? ['Received', 'ok'] : ['In Progress', 'processing']);
            @endphp
            <section class="sec-card {{ $mailSent ? '' : 'is-locked' }}" id="bank-reply">
                <div class="sec-body">
                    <div class="reply-step">
                        <div class="reply-step-head">
                            <div class="reply-step-title">
                                <span class="step-num {{ ! $mailSent ? 'is-locked' : ($hasReply ? '' : 'is-pending') }}">
                                    @if($hasReply && $mailSent)
                                        <i class="bi bi-check-lg"></i>
                                    @else
                                        2
                                    @endif
                                </span>
                                <div>
                                    <h5>2. Bank Reply – Upload Filled Excel</h5>
                                    <p>Upload the completed Excel received from the bank, and add the bank’s response.</p>
                                </div>
                            </div>
                            <span class="pd-pill {{ $replyStatusPill[1] }}">{{ $replyStatusPill[0] }}</span>
                        </div>

                        @if(! $mailSent)
                            <div class="sec-note sec-last">
                                <i class="bi bi-lock-fill"></i>
                                <div>
                                    @if($needsRemail)
                                        Locked — after resubmit, send a <strong>new</strong> email to the bank (Section 1), then upload the fresh bank reply here.
                                    @else
                                        Locked — send the email to the bank first (Section 1), then upload the reply here.
                                    @endif
                                </div>
                            </div>
                        @elseif(! $canUpload && ! $hasReply)
                            <div class="sec-note sec-last">
                                <i class="bi bi-lock-fill"></i>
                                <div>Bank reply upload is locked for status <strong>{{ $item->statusLabel() }}</strong>.</div>
                            </div>
                        @else
                            @if($hasReply)
                                <div class="reply-current">
                                    <span class="rc-ico"><i class="bi bi-file-earmark-excel"></i></span>
                                    <div class="rc-meta">
                                        <div class="rc-name">{{ $item->bank_reply_file_name ?: 'bank-reply.xlsx' }}</div>
                                        <div class="rc-sub">
                                            Received {{ optional($item->bank_reply_received_at)->format('d M Y, h:i A') }}
                                            · {{ $item->bankReplyUploader?->name ?: '—' }}
                                        </div>
                                    </div>
                                    <a href="{{ $replyUrl }}"><i class="bi bi-download"></i> Download</a>
                                </div>
                            @endif

                            @if($canUpload)
                                <form method="POST" action="{{ route('goal.pms.bank-reply', $item) }}" enctype="multipart/form-data" id="pmsBankReplyForm" novalidate>
                                    @csrf
                                    <input type="hidden" name="received_at" id="received_at" value="{{ $replyDt }}">
                                    <div class="reply-grid">
                                        <div class="reply-col">
                                            <div class="reply-field">
                                                <label class="form-label" for="bank_reply_file">Bank Reply Excel <span class="req">*</span></label>
                                                <label class="reply-file-box {{ $errors->has('bank_reply_file') ? 'is-invalid' : '' }}" id="pmsReplyFileBox" for="bank_reply_file">
                                                    <span class="rf-ico"><i class="bi bi-file-earmark-excel"></i></span>
                                                    <span class="rf-meta">
                                                        <span class="rf-name" id="pmsReplyFileName">Choose Excel file…</span>
                                                        <span class="rf-sub" id="pmsReplyFileSub">.xlsx / .xls / .csv · max 10 MB</span>
                                                    </span>
                                                    <button type="button" class="rf-clear" id="pmsReplyFileClear" title="Clear" aria-label="Clear file">
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                    <input type="file" name="bank_reply_file" id="bank_reply_file" accept=".xlsx,.xls,.csv" required>
                                                </label>
                                                @error('bank_reply_file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="reply-field">
                                                <label class="form-label">Received On <span class="req">*</span></label>
                                                <div class="reply-dt">
                                                    <div class="pms-date-wrap">
                                                        <i class="bi bi-calendar3"></i>
                                                        <input type="text" id="reply_date" required
                                                               class="form-control js-datepicker @error('received_at') is-invalid @enderror"
                                                               placeholder="Select date"
                                                               value="{{ $replyDateVal }}" autocomplete="off">
                                                    </div>
                                                    <div class="pms-date-wrap">
                                                        <i class="bi bi-clock"></i>
                                                        <input type="text" id="reply_time" required
                                                               class="form-control js-timepicker @error('received_at') is-invalid @enderror"
                                                               placeholder="Select time" data-minute-increment="5"
                                                               value="{{ $replyTimeVal }}" autocomplete="off">
                                                    </div>
                                                </div>
                                                @error('received_at')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            </div>
                                        </div>
                                        <div class="reply-col msg">
                                            <div class="reply-field reply-msg-box">
                                                <label class="form-label" for="bank_reply_message">Bank Message (Email Body)</label>
                                                <textarea name="bank_reply_message" id="bank_reply_message" maxlength="4000"
                                                          class="form-control @error('bank_reply_message') is-invalid @enderror"
                                                          placeholder="Disbursement confirmed. Please verify the details and update the status.">{{ old('bank_reply_message', $item->bank_reply_message) }}</textarea>
                                                @error('bank_reply_message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="reply-foot">
                                        <button type="submit" class="pd-btn">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                            {{ $hasReply ? 'Replace & Continue' : 'Upload & Continue' }}
                                        </button>
                                    </div>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            </section>

            {{-- E. Section 3: Review & Verify --}}
            @php
                $reviewStatusPill = ! $hasReply
                    ? ['Locked', 'slate']
                    : ($isVerified ? ['Verified', 'ok'] : ($isRejected ? ['Rejected', 'bad'] : ['Pending', 'slate']));
            @endphp
            <section class="sec-card {{ $hasReply ? '' : 'is-locked' }}" id="review">
                <div class="sec-body">
                    <div class="reply-step">
                        <div class="reply-step-head">
                            <div class="reply-step-title">
                                <span class="step-num {{ ! $hasReply ? 'is-locked' : ($isVerified ? '' : 'is-pending') }}">
                                    @if($isVerified)
                                        <i class="bi bi-check-lg"></i>
                                    @else
                                        3
                                    @endif
                                </span>
                                <div>
                                    <h5>3. Review &amp; Verify Bank Data</h5>
                                    <p>Review the bank-provided data with loan details and take a decision.</p>
                                </div>
                            </div>
                            <span class="pd-pill {{ $reviewStatusPill[1] }}">{{ $reviewStatusPill[0] }}</span>
                        </div>

                        @if(! $hasReply)
                            <div class="sec-note sec-last">
                                <i class="bi bi-hourglass-split"></i>
                                <div>Pending — review unlocks after the bank reply Excel is uploaded.</div>
                            </div>
                        @else
                            <div class="review-metrics">
                                <div class="rv-card tone-green">
                                    <span class="rv-ico"><i class="bi bi-check-circle"></i></span>
                                    <div class="rv-meta">
                                        <span class="rv-lbl">Disbursed Amount</span>
                                        <span class="rv-val">{{ $reviewAmt !== null ? $inr($reviewAmt) : '—' }}</span>
                                    </div>
                                </div>
                                <div class="rv-card tone-blue">
                                    <span class="rv-ico"><i class="bi bi-calendar3"></i></span>
                                    <div class="rv-meta">
                                        <span class="rv-lbl">Disbursement Date</span>
                                        <span class="rv-val">{{ $reviewDateLabel }}</span>
                                    </div>
                                </div>
                                <div class="rv-card tone-green">
                                    <span class="rv-ico"><i class="bi bi-percent"></i></span>
                                    <div class="rv-meta">
                                        <span class="rv-lbl">Pay-in</span>
                                        <span class="rv-val">{{ $reviewPayinLabel }}</span>
                                    </div>
                                </div>
                                <div class="rv-card tone-rose">
                                    <span class="rv-ico"><i class="bi bi-percent"></i></span>
                                    <div class="rv-meta">
                                        <span class="rv-lbl">Payout</span>
                                        <span class="rv-val">{{ $reviewPayoutLabel }}</span>
                                    </div>
                                </div>
                                <div class="rv-card tone-green">
                                    <span class="rv-ico"><i class="bi bi-graph-up-arrow"></i></span>
                                    <div class="rv-meta">
                                        <span class="rv-lbl">Net Revenue</span>
                                        <span class="rv-val">{{ $reviewNet !== null ? $inr($reviewNet) : '—' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="review-excel-foot">
                                <button type="button" class="review-excel-btn" id="pmsViewExcelBtn">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                    <span>View Excel Data (Bank Reply)</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- F. Section 4: Decision --}}
            <section class="sec-card {{ $canDecide || $isVerified ? '' : 'is-locked' }}" id="decision">
                <div class="sec-body">
                    <div class="dec-step">
                        <div class="dec-row">
                            <div class="dec-title">
                                <span class="step-num {{ $isVerified ? 'is-done' : (! $canDecide ? 'is-locked' : 'is-pending') }}">
                                    @if($isVerified)
                                        <i class="bi bi-check-lg"></i>
                                    @else
                                        4
                                    @endif
                                </span>
                                <div>
                                    <h5>4. Decision – Approve or Reject</h5>
                                    <p>Finalize the PMS verification based on the bank data.</p>
                                </div>
                            </div>

                            @if($canDecide && ! $isVerified)
                                <div class="dec-acts">
                                    <button type="button" class="dec-btn approve" id="pmsApproveBtn">
                                        <i class="bi bi-check-lg"></i> Approve &amp; Complete
                                    </button>
                                    <button type="button" class="dec-btn reject" id="pmsRejectBtn">
                                        <i class="bi bi-x-lg"></i> Reject
                                    </button>
                                </div>
                                <form method="POST" action="{{ route('goal.pms.verify', $item) }}" id="pmsApproveForm" class="d-none">
                                    @csrf
                                    <input type="hidden" name="verification_result" value="Verified">
                                </form>
                            @endif
                        </div>

                        @if($isVerified)
                            <div class="dec-extra">
                                <div class="sec-ok sec-last">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <div>
                                        <strong>Verified</strong> by {{ $item->verifier?->name ?: '—' }}
                                        on {{ optional($item->verified_at)->format('d M Y, h:i A') }}
                                        @if($item->verification_remarks)
                                            <div class="mt-1" style="font-weight:600;opacity:.9">{{ $item->verification_remarks }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @elseif($isRejected)
                            <div class="dec-extra">
                                <div class="sec-bad">
                                    <i class="bi bi-x-octagon-fill"></i>
                                    <div>
                                        <strong>Rejected</strong>
                                        @if($rejectReason)
                                            <div class="mt-1" style="font-weight:600">Reason: {{ $rejectReason }}</div>
                                        @endif
                                        @if($item->bank_reject_attachment_name)
                                            <div class="mt-1"><i class="bi bi-paperclip"></i> {{ $item->bank_reject_attachment_name }}</div>
                                        @endif
                                        <div class="mt-1" style="opacity:.85">Upload a corrected bank reply above, or review again and decide.</div>
                                    </div>
                                </div>
                            </div>
                        @elseif(! $canDecide)
                            <div class="dec-extra">
                                <div class="sec-note sec-last">
                                    <i class="bi bi-lock-fill"></i>
                                    <div>
                                        @if(! $mailSent)
                                            Locked — send the email to the bank and upload their reply before deciding.
                                        @elseif(! $hasReply)
                                            Locked — upload the bank reply Excel to enable Approve / Reject.
                                        @else
                                            Decision is locked for status <strong>{{ $item->statusLabel() }}</strong>.
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- G. Follow-ups --}}
            @php
                $fuFormErrors = $errors->hasAny([
                    'followup_type', 'subject', 'scheduled_date', 'scheduled_time', 'assigned_to', 'priority', 'description',
                ]);
                $openFuModal = $fuFormErrors;
            @endphp
            <section class="sec-card" id="followups">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico ico-teal"><i class="bi bi-calendar2-check"></i></span>
                        <div>
                            <h5>Follow-ups</h5>
                            <p>Schedule a follow-up or reminder for this case.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-add-fu" id="pmsAddFollowupBtn">
                        <i class="bi bi-plus-lg"></i> Add Follow-up
                    </button>
                </div>
                <div class="sec-body">
                    <div class="table-responsive" style="border:1px solid #e8eef5;border-radius:12px;overflow:hidden">
                        <table class="fu-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Subject</th>
                                    <th>Due Date &amp; Time</th>
                                    <th>Assigned To</th>
                                    <th>Status</th>
                                    <th style="width:110px">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($item->followups as $fu)
                                @php
                                    $fuDue = $fu->dueAt();
                                    $fuDueLabel = $fuDue ? $fuDue->format('d M Y, h:i A') : '—';
                                    $fuTime = $fu->scheduled_time ? substr((string) $fu->scheduled_time, 0, 5) : '10:00';
                                    $fuOpen = ! in_array($fu->status, ['Completed', 'Cancelled'], true);
                                    $st = $fu->displayStatus();
                                    $stClass = match ($st) {
                                        'Open' => 'open-st',
                                        'Overdue' => 'bad',
                                        'Completed' => 'ok',
                                        default => $fmtPill($st),
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <span class="fu-type">
                                            <span class="ico"><i class="bi bi-calendar2-check"></i></span>
                                            {{ $fu->typeLabel() }}
                                        </span>
                                    </td>
                                    <td><span class="fu-subject">{{ $fu->subject }}</span></td>
                                    <td>{{ $fuDueLabel }}</td>
                                    <td>{{ $fu->assignee?->name ?: '—' }}</td>
                                    <td><span class="pd-pill {{ $stClass }}">{{ $st }}</span></td>
                                    <td>
                                        @if($fuOpen)
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <button type="button"
                                                        class="fu-ico-btn edit js-fu-edit"
                                                        title="Edit"
                                                        data-id="{{ $fu->id }}"
                                                        data-update-url="{{ route('goal.pms.followups.update', $fu) }}"
                                                        data-type="{{ $fu->followup_type }}"
                                                        data-subject="{{ $fu->subject }}"
                                                        data-description="{{ $fu->description }}"
                                                        data-date="{{ $fu->scheduled_date?->format('Y-m-d') }}"
                                                        data-time="{{ $fuTime }}"
                                                        data-assigned="{{ $fu->assigned_to }}"
                                                        data-priority="{{ $fu->priority }}">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form method="POST" action="{{ route('goal.pms.followups.complete', $fu) }}" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="fu-ico-btn done" title="Mark complete"><i class="bi bi-check-lg"></i></button>
                                                </form>
                                                <form method="POST" action="{{ route('goal.pms.followups.destroy', $fu) }}" class="m-0"
                                                      onsubmit="return confirm('Delete this follow-up?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="fu-ico-btn del" title="Delete"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="pd-muted" style="font-size:.75rem">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="pd-empty py-3">
                                            <i class="bi bi-calendar-x"></i>
                                            No follow-ups yet. Click <strong>Add Follow-up</strong> to schedule one.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        </div>

        {{-- ============ SIDEBAR ============ --}}
        <aside class="pms-side">
            {{-- Case Snapshot --}}
            <section class="sec-card snap-card">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico ico-sky"><i class="bi bi-speedometer2"></i></span>
                        <div>
                            <h5>Case Snapshot</h5>
                            <p>At-a-glance status</p>
                        </div>
                    </div>
                </div>
                <div class="sec-body">
                    <div class="snap-grid">
                        <div class="snap-tile tone-teal span-2">
                            <span class="ico"><i class="bi bi-shield-check"></i></span>
                            <div class="meta">
                                <p class="lbl">Status</p>
                                <p class="val" style="display:flex;flex-wrap:wrap;gap:4px;align-items:center">
                                    <span class="pd-pill {{ $fmtPill($item->statusLabel()) }}">{{ $item->statusLabel() }}</span>
                                    @if($item->wasResubmitted())
                                        <span class="pd-pill resub"><i class="bi bi-arrow-repeat"></i> Resubmitted</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="snap-tile tone-blue">
                            <span class="ico"><i class="bi bi-cash-stack"></i></span>
                            <div class="meta">
                                <p class="lbl">Disbursed</p>
                                <p class="val">{{ $disb ? $inr($disb->amount) : '—' }}</p>
                            </div>
                        </div>
                        <div class="snap-tile tone-amber">
                            <span class="ico"><i class="bi bi-calendar-event"></i></span>
                            <div class="meta">
                                <p class="lbl">Next Follow-up</p>
                                <p class="val">{{ optional($item->follow_up_at)->format('d M Y, h:i A') ?: 'Not set' }}</p>
                            </div>
                        </div>
                        <div class="snap-tile {{ $hasReply ? 'tone-teal' : 'tone-slate' }} span-2">
                            <span class="ico"><i class="bi {{ $hasReply ? 'bi-inbox-fill' : 'bi-inbox' }}"></i></span>
                            <div class="meta">
                                <p class="lbl">Bank Reply</p>
                                <p class="val">
                                    @if($hasReply)
                                        Received · {{ optional($item->bank_reply_received_at)->format('d M Y, h:i A') }}
                                    @else
                                        Not received
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- PD-01 Workflow --}}
            @php
                $wf = $workflow ?? [];
                $wfPms = is_array($wf['pms'] ?? null) ? $wf['pms'] : (array_is_list($wf) ? $wf : []);
                $wfParallel = is_array($wf['parallel'] ?? null) ? $wf['parallel'] : [];
            @endphp
            <section class="sec-card snap-card" id="workflow">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico ico-teal"><i class="bi bi-diagram-3"></i></span>
                        <div>
                            <h5>PD-01 Workflow</h5>
                            <p>PMS cycle + parallel Accounts / Payout</p>
                        </div>
                    </div>
                </div>
                <div class="sec-body">
                    <div class="wf-track">
                        <div class="wf-track-label">
                            <i class="bi bi-envelope-check"></i> PMS cycle
                            <span class="wf-track-hint">Mail → reply → decide</span>
                        </div>
                        <ul class="pms-wf">
                            @forelse($wfPms as $ev)
                                @php
                                    $state = $ev['state'] ?? (!empty($ev['done']) ? 'done' : 'pending');
                                    $badgeClass = match ($ev['badge'] ?? null) {
                                        'On Hold' => '',
                                        'Eligible', 'Paid', 'Verified', 'Approved' => 'ok',
                                        'Rejected' => 'bad',
                                        'Resubmitted', 'Awaiting re-mail' => 'resub',
                                        default => (($ev['badge'] ?? null) ? 'info' : null),
                                    };
                                @endphp
                                <li class="{{ $state }}">
                                    <span class="pms-wf-dot">
                                        @if($state === 'done')
                                            <i class="bi bi-check-lg"></i>
                                        @elseif($state === 'hold')
                                            <i class="bi bi-pause-fill" style="font-size:.55rem"></i>
                                        @elseif($state === 'bad')
                                            <i class="bi bi-x-lg" style="font-size:.55rem"></i>
                                        @endif
                                    </span>
                                    <div class="pms-wf-main">
                                        <p class="pms-wf-title">{{ $ev['label'] }}</p>
                                        @if(!empty($ev['detail']))
                                            <p class="pms-wf-detail">{{ $ev['detail'] }}</p>
                                        @endif
                                    </div>
                                    <div class="pms-wf-meta">
                                        <span class="pms-wf-time">{{ !empty($ev['at']) ? \Carbon\Carbon::parse($ev['at'])->format('d M Y, h:i A') : '—' }}</span>
                                        @if(!empty($ev['badge']))
                                            <span class="pms-wf-badge {{ $badgeClass }}">{{ $ev['badge'] }}</span>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="pending">
                                    <span class="pms-wf-dot"></span>
                                    <div class="pms-wf-main"><p class="pms-wf-detail">No PMS steps yet.</p></div>
                                    <div></div>
                                </li>
                            @endforelse
                        </ul>
                    </div>

                    @if($wfParallel !== [])
                        <div class="wf-track is-parallel">
                            <div class="wf-track-label">
                                <i class="bi bi-shuffle"></i> Parallel (PD-01)
                                <span class="wf-track-hint">Not blocked by re-mail</span>
                            </div>
                            <ul class="pms-wf">
                                @foreach($wfParallel as $ev)
                                    @php
                                        $state = $ev['state'] ?? (!empty($ev['done']) ? 'done' : 'pending');
                                        $badgeClass = match ($ev['badge'] ?? null) {
                                            'On Hold' => '',
                                            'Eligible', 'Paid', 'Verified', 'Approved' => 'ok',
                                            default => (($ev['badge'] ?? null) ? 'info' : null),
                                        };
                                    @endphp
                                    <li class="{{ $state }}">
                                        <span class="pms-wf-dot">
                                            @if($state === 'done')
                                                <i class="bi bi-check-lg"></i>
                                            @elseif($state === 'hold')
                                                <i class="bi bi-pause-fill" style="font-size:.55rem"></i>
                                            @endif
                                        </span>
                                        <div class="pms-wf-main">
                                            <p class="pms-wf-title">{{ $ev['label'] }}</p>
                                            @if(!empty($ev['detail']))
                                                <p class="pms-wf-detail">{{ $ev['detail'] }}</p>
                                            @endif
                                        </div>
                                        <div class="pms-wf-meta">
                                            <span class="pms-wf-time">{{ !empty($ev['at']) ? \Carbon\Carbon::parse($ev['at'])->format('d M Y, h:i A') : '—' }}</span>
                                            @if(!empty($ev['badge']))
                                                <span class="pms-wf-badge {{ $badgeClass }}">{{ $ev['badge'] }}</span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Attachments --}}
            <section class="sec-card snap-card">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico ico-teal"><i class="bi bi-paperclip"></i></span>
                        <div>
                            <h5>Attachments</h5>
                            <p>Templates and bank documents</p>
                        </div>
                    </div>
                </div>
                <div class="sec-body">
                    <ul class="att-list">
                        <li>
                            <span class="a-ico"><i class="bi bi-file-earmark-excel"></i></span>
                            <div class="a-meta">
                                <div class="a-name">Empty Template (Excel)</div>
                                <div class="a-sub">Sent to bank to fill</div>
                            </div>
                            @if($templateUrl)
                                <a href="{{ $templateUrl }}" class="a-dl" title="Download template"><i class="bi bi-download"></i></a>
                            @endif
                        </li>
                        @if($hasReply)
                            <li>
                                <span class="a-ico"><i class="bi bi-file-earmark-check"></i></span>
                                <div class="a-meta">
                                    <div class="a-name">{{ $item->bank_reply_file_name ?: 'bank-reply.xlsx' }}</div>
                                    <div class="a-sub">Bank reply</div>
                                </div>
                                <a href="{{ $replyUrl }}" class="a-dl" title="Download bank reply"><i class="bi bi-download"></i></a>
                            </li>
                        @else
                            <li>
                                <span class="a-ico off"><i class="bi bi-file-earmark"></i></span>
                                <div class="a-meta">
                                    <div class="a-name">Bank reply</div>
                                    <div class="a-sub">Not uploaded yet</div>
                                </div>
                            </li>
                        @endif
                        @if($item->bank_reject_attachment_name)
                            <li>
                                <span class="a-ico bad"><i class="bi bi-paperclip"></i></span>
                                <div class="a-meta">
                                    <div class="a-name">{{ $item->bank_reject_attachment_name }}</div>
                                    <div class="a-sub">Reject attachment (on file)</div>
                                </div>
                            </li>
                        @endif
                    </ul>
                </div>
            </section>

            {{-- Activity History --}}
            <section class="sec-card snap-card" id="activity">
                <div class="sec-head">
                    <div class="sec-head-left">
                        <span class="sec-ico ico-slate"><i class="bi bi-clock-history"></i></span>
                        <div>
                            <h5>Activity History</h5>
                            <p>Audit trail for mail, bank reply, verification and follow-ups</p>
                        </div>
                    </div>
                </div>
                <div class="sec-body">
                    <ul class="pms-tl">
                        @forelse($item->activityLogs as $log)
                            @php
                                $type = mb_strtolower(trim((string) ($log->activity_type ?? '')));
                                $desc = mb_strtolower(trim((string) ($log->description ?? '')));
                                $newVal = mb_strtolower(trim((string) ($log->new_value ?? '')));
                                $oldVal = mb_strtolower(trim((string) ($log->old_value ?? '')));
                                $blob = $type.' '.$desc.' '.$newVal.' '.$oldVal;
                                $tone = 'done';
                                $tagClass = 'slate';
                                if (
                                    str_contains($blob, 'reject')
                                    || str_contains($blob, 'failed')
                                    || $newVal === 'rejected'
                                    || $type === 'verification_rejected'
                                ) {
                                    $tone = 'bad';
                                    $tagClass = 'bad';
                                } elseif (
                                    str_contains($blob, 'hold')
                                    || str_contains($blob, 'resubmit')
                                    || $type === 'resubmitted'
                                ) {
                                    $tone = 'hold';
                                    $tagClass = 'warn';
                                } elseif (
                                    str_contains($blob, 'verif') && (str_contains($blob, 'complete') || str_contains($blob, 'approved') || $newVal === 'verified')
                                    || $type === 'verification_verified'
                                    || $newVal === 'verified'
                                ) {
                                    $tone = 'done';
                                    $tagClass = 'ok';
                                } elseif (
                                    str_contains($blob, 'mail')
                                    || str_contains($blob, 'bank_reply')
                                    || str_contains($blob, 'reply')
                                ) {
                                    $tone = 'info';
                                    $tagClass = 'info';
                                } elseif ($type === 'follow_up' || str_contains($blob, 'follow')) {
                                    $tone = 'hold';
                                    $tagClass = 'warn';
                                }
                            @endphp
                            <li class="{{ $tone }}">
                                <div class="t">{{ $log->description }}</div>
                                <div class="d">
                                    {{ $log->user?->name ?: 'System' }}
                                    · {{ $log->created_at?->format('d M Y, h:i A') }}
                                    @if($log->activity_type)
                                        · <span class="tag {{ $tagClass }}">{{ $log->activity_type }}</span>
                                    @endif
                                </div>
                                @if($log->old_value || $log->new_value)
                                    <div class="m">{{ $log->old_value ?: '—' }} → {{ $log->new_value ?: '—' }}</div>
                                @endif
                            </li>
                        @empty
                            <li><div class="d">No activity recorded yet.</div></li>
                        @endforelse
                    </ul>
                </div>
            </section>
        </aside>
    </div>
</div>

@php
    $composeTo = old('to', $sentMailTo !== '' ? $sentMailTo : $bankerEmailDefault);
    $composeCc = old('cc', $sentMailCc);
    $composeSubject = old('subject', $needsRemail ? $defaultMailSubject : $sentMailSubject);
    $composeBody = old('body', $needsRemail ? $defaultMailBody : $sentMailBody);
    $mailXlsName = 'pms-mail-to-bank-'.preg_replace('/[^A-Za-z0-9\-]+/', '-', (string) ($case?->case_no ?: 'case')).'.xlsx';
@endphp
{{-- Mail side drawer (compose + view) --}}
<div class="pms-drawer-backdrop {{ $mailFormOpen ? 'open' : '' }}" id="pmsMailBackdrop" @unless($mailFormOpen) hidden @endunless></div>
<aside class="pms-drawer {{ $mailFormOpen ? 'open' : '' }}" id="pmsMailDrawer" aria-hidden="{{ $mailFormOpen ? 'false' : 'true' }}">
    <div class="pdw-head">
        <div class="pdw-title-wrap">
            <span class="pdw-ico {{ $mailFormOpen || ! $mailSent ? '' : 'is-view' }}" id="pmsMailDrawerIcoWrap">
                <i class="bi {{ $mailFormOpen || ! $mailSent ? 'bi-send' : 'bi-eye' }}" id="pmsMailDrawerIco"></i>
            </span>
            <div>
                <h5 class="pdw-title" id="pmsMailDrawerTitle">
                    @if($mailFormOpen || ! $hasPriorMail)
                        {{ $needsRemail ? 'Send Mail Again' : ($mailSent ? 'Resend Email' : 'Send Mail') }}
                    @else
                        {{ $needsRemail ? 'Prior Email' : 'View Email' }}
                    @endif
                </h5>
                <div class="pdw-sub" id="pmsMailDrawerSub">
                    @if($needsRemail && ! $mailFormOpen)
                        Previous cycle · send a new mail to continue
                    @else
                        Customer details + empty Excel template
                    @endif
                </div>
            </div>
        </div>
        <button type="button" class="pdw-close" id="pmsMailDrawerClose" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>

    {{-- View mode --}}
    <div class="pdw-body" id="pmsMailViewPane" style="{{ $mailFormOpen || ! $hasPriorMail ? 'display:none' : ($mailSent ? '' : 'display:none') }}">
        @if($needsRemail)
            <div class="pdw-hint warn">
                <i class="bi bi-arrow-repeat"></i>
                <div>Previous mail only — use <strong>Send Mail Again</strong> for this cycle.</div>
            </div>
        @endif
        <div class="kv-mail">
            <div class="kv-mail-grid">
                <div class="row-m">
                    <p class="k"><i class="bi bi-calendar3"></i> Sent on</p>
                    <p class="v">{{ optional($item->bank_mail_sent_at)->format('d M Y, h:i A') ?: '—' }}</p>
                </div>
                <div class="row-m">
                    <p class="k"><i class="bi bi-person-badge"></i> Sent by</p>
                    <p class="v">{{ $item->bankMailSender?->name ?: '—' }}</p>
                </div>
                <div class="row-m">
                    <p class="k"><i class="bi bi-envelope"></i> To</p>
                    <p class="v" id="pmsViewTo">{{ $sentMailTo !== '' ? $sentMailTo : '—' }}</p>
                </div>
                <div class="row-m">
                    <p class="k"><i class="bi bi-people"></i> CC</p>
                    <p class="v" id="pmsViewCc">{{ $sentMailCc !== '' ? $sentMailCc : '—' }}</p>
                </div>
                <div class="row-m span-2">
                    <p class="k"><i class="bi bi-chat-left-text"></i> Subject</p>
                    <p class="v" id="pmsViewSubject">{{ $sentMailSubject !== '' ? $sentMailSubject : '—' }}</p>
                </div>
            </div>
            <div class="row-m">
                <p class="k"><i class="bi bi-textarea-t"></i> Message</p>
                <p class="v is-msg" id="pmsViewBody">{{ $sentMailBody !== '' ? $sentMailBody : '—' }}</p>
            </div>
            <div class="mail-attach {{ $needsRemail ? 'is-prior' : '' }}">
                <span class="ma-ico"><i class="bi bi-file-earmark-excel"></i></span>
                <div class="ma-meta">
                    <div class="ma-name">{{ $mailXlsName }}</div>
                    <div class="ma-sub">Empty Excel · {{ $needsRemail ? 'prior cycle' : 'sent with email' }}</div>
                </div>
                @if($templateUrl)
                    <a href="{{ $templateUrl }}" class="ma-dl" title="Download template">
                        <i class="bi bi-download"></i> Download
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Compose mode --}}
    <form method="POST" action="{{ route('goal.pms.mail-banker', $item) }}" id="pmsMailBankerForm" class="d-flex flex-column flex-grow-1" style="min-height:0;{{ $mailFormOpen || ! $mailSent ? '' : 'display:none' }}">
        @csrf
        <div class="pdw-body" id="pmsMailComposePane">
            @if($needsRemail)
                <div class="pdw-hint warn">
                    <i class="bi bi-arrow-repeat"></i>
                    <div>Resubmit cycle — this sends a <strong>new</strong> mail to the banker.</div>
                </div>
            @else
                <div class="pdw-hint">
                    <i class="bi bi-info-circle"></i>
                    <div>Includes customer details. Excel stays empty for the bank to fill.</div>
                </div>
            @endif
            @if($bankerEmailDefault === '')
                <div class="sec-warn mb-2" style="padding:.55rem .7rem;font-size:.74rem">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>Banker email missing on Recommendation — enter To below.</div>
                </div>
            @endif
            <div class="mail-chip">
                <span class="mc-ico"><i class="bi bi-person-vcard"></i></span>
                <div>
                    <div class="mc-name">{{ $mailCustomerSnapshot['customer_name'] ?? '—' }}</div>
                    <div class="mc-sub">
                        Login ID {{ $mailCustomerSnapshot['bank_login_id'] ?? ($mailCustomerSnapshot['loan_account_number'] ?? '—') }}
                        · {{ $mailCustomerSnapshot['disbursement_amount'] ?? '—' }}
                        · {{ $mailCustomerSnapshot['disbursement_date'] ?? '—' }}
                    </div>
                </div>
            </div>
            <div class="kv-mail-grid mb-2">
                <div>
                    <label class="form-label" for="mail_to">To <span class="req" style="color:#dc2626">*</span></label>
                    <input type="email" name="to" id="mail_to" required
                           class="form-control @error('to') is-invalid @enderror"
                           value="{{ $composeTo }}"
                           placeholder="banker@bank.com" autocomplete="off">
                    @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="mail_cc">CC</label>
                    <input type="text" name="cc" id="mail_cc"
                           class="form-control @error('cc') is-invalid @enderror"
                           value="{{ $composeCc }}" placeholder="optional" autocomplete="off">
                    @error('cc')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label" for="mail_subject">Subject</label>
                <input type="text" name="subject" id="mail_subject" maxlength="255"
                       class="form-control @error('subject') is-invalid @enderror"
                       value="{{ $composeSubject }}">
                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-2">
                <label class="form-label" for="mail_body">Message</label>
                <textarea name="body" id="mail_body" rows="5" maxlength="4000"
                          class="form-control @error('body') is-invalid @enderror">{{ $composeBody }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-0">
                <label class="form-label">Attachment</label>
                <div class="mail-attach">
                    <span class="ma-ico"><i class="bi bi-file-earmark-excel"></i></span>
                    <div class="ma-meta">
                        <div class="ma-name">{{ $mailXlsName }}</div>
                        <div class="ma-sub">Empty Excel · attached automatically</div>
                    </div>
                    <span class="ma-badge">Attached</span>
                    @if($templateUrl)
                        <a href="{{ $templateUrl }}" class="ma-dl" title="Preview template" target="_blank" rel="noopener">
                            <i class="bi bi-download"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
        <div class="pdw-foot">
            <button type="button" class="btn-cancel" id="pmsMailDrawerCancel">Cancel</button>
            <button type="submit" class="pd-btn" id="pmsMailSubmitBtn">
                <i class="bi bi-send-fill"></i>
                <span id="pmsMailSubmitText">{{ $mailSent ? 'Resend Email' : 'Send to Banker' }}</span>
            </button>
        </div>
    </form>

    <div class="pdw-foot" id="pmsMailViewFoot" style="{{ $mailFormOpen || ! $mailSent ? 'display:none' : '' }}">
        <button type="button" class="btn-cancel" data-mail-close>Close</button>
        @if($canMail)
            <button type="button" class="pd-btn" id="pmsMailViewResend">
                <i class="bi bi-send"></i>
                <span id="pmsMailViewActionText">{{ $needsRemail ? 'Send Mail Again' : 'Resend Email' }}</span>
            </button>
        @endif
    </div>
</aside>

{{-- Excel bank reply side drawer (sheet layout) --}}
@if($hasReply)
<div class="pms-drawer-backdrop" id="pmsExcelBackdrop" hidden></div>
<aside class="pms-drawer is-wide" id="pmsExcelDrawer" aria-hidden="true">
    <div class="pdw-head">
        <div class="pdw-title-wrap">
            <span class="pdw-ico is-excel"><i class="bi bi-file-earmark-excel"></i></span>
            <div>
                <h5 class="pdw-title">Bank Reply Excel</h5>
                <div class="pdw-sub">All Mail-to-Bank fields from the uploaded sheet</div>
            </div>
        </div>
        <button type="button" class="pdw-close" id="pmsExcelDrawerClose" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="pdw-body">
        <div class="cmp-file">
            <span class="cf-ico"><i class="bi bi-file-earmark-excel"></i></span>
            <div class="cf-meta">
                <div class="cf-name">{{ $item->bank_reply_file_name ?: 'bank-reply.xlsx' }}</div>
                <div class="cf-sub">
                    Received {{ optional($item->bank_reply_received_at)->format('d M Y, h:i A') }}
                    · {{ $item->bankReplyUploader?->name ?: '—' }}
                </div>
            </div>
        </div>

        <div class="xls-meta">
            <span class="cmp-chip ok"><i class="bi bi-check-circle-fill"></i> {{ $bankReplyFilledCount }} filled</span>
            <span class="cmp-chip na"><i class="bi bi-dash-circle"></i> {{ $bankReplyEmptyCount }} empty</span>
            @if(count($bankReplyCompare))
                <span class="cmp-chip ok"><i class="bi bi-check2"></i> {{ $matchCount }} CRM match</span>
                <span class="cmp-chip bad"><i class="bi bi-x"></i> {{ $mismatchCount }} mismatch</span>
            @endif
        </div>

        @if($bankReplyFilledCount === 0)
            <div class="sec-warn" style="margin-bottom:.75rem">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>Bank reply Excel has <strong>no filled values</strong>. Re-upload the completed sheet from the bank.</div>
            </div>
        @elseif(count($bankReplyCompare) && $mismatchCount > 0)
            <div class="sec-bad" style="margin-bottom:.75rem">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <div><strong>{{ $mismatchCount }} CRM mismatch{{ $mismatchCount > 1 ? 'es' : '' }}</strong> — review bank values before approving.</div>
            </div>
        @endif

        @if(count($bankReplySheetRows))
            <div class="xls-sheet">
                <table class="xls-table">
                    <colgroup>
                        <col class="xls-lab">
                        <col class="xls-val">
                    </colgroup>
                    <tbody>
                        @foreach($bankReplySheetRows as $row)
                            @php
                                $isHead = ! empty($row['is_header']);
                                $val = trim((string) ($row['value'] ?? ''));
                                $empty = ! $isHead && $val === '';
                            @endphp
                            <tr class="{{ $isHead ? 'is-head' : '' }}">
                                <td class="xls-k">{{ $row['label'] }}</td>
                                <td class="xls-v {{ $empty ? 'is-empty' : '' }}">{{ $empty ? '—' : $val }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="sec-note">
                <i class="bi bi-info-circle"></i>
                <div>No structured fields could be read from the bank reply. Download the Excel and review it manually.</div>
            </div>
        @endif
    </div>
    <div class="pdw-foot">
        <button type="button" class="btn-cancel" data-excel-close>Close</button>
        <a href="{{ $replyUrl }}" class="pd-btn"><i class="bi bi-download"></i> Download bank reply</a>
    </div>
</aside>
@endif

{{-- Reject modal --}}
@if($canDecide)
<div class="pms-modal {{ $openReject ? 'open' : '' }}" id="pmsRejectModal" role="dialog" aria-modal="true" aria-labelledby="pmsRejectTitle">
    <div class="pm-box">
        <form method="POST" action="{{ route('goal.pms.verify', $item) }}" enctype="multipart/form-data" id="pmsRejectForm" novalidate>
            @csrf
            <input type="hidden" name="verification_result" value="Rejected">
            <div class="pm-head">
                <h5 id="pmsRejectTitle"><i class="bi bi-x-octagon-fill"></i> Reject PMS Verification</h5>
                <button type="button" class="pm-close" data-reject-close aria-label="Close">&times;</button>
            </div>
            <div class="pm-body">
                <div class="mb-3">
                    <label class="form-label" for="reject_remarks">Reject reason <span class="req">*</span></label>
                    <textarea name="verification_remarks" id="reject_remarks" rows="4" maxlength="2000" required
                              class="form-control @if($openReject && $errors->has('verification_remarks')) is-invalid @endif"
                              placeholder="e.g. data mismatch, bank hold, retry next month… (shown to Sales + BM)">{{ old('verification_result') === 'Rejected' ? old('verification_remarks') : '' }}</textarea>
                    <div class="invalid-feedback" id="rejectRemarksErr">
                        {{ $openReject && $errors->has('verification_remarks') ? $errors->first('verification_remarks') : 'Reject reason is required.' }}
                    </div>
                </div>
                <div>
                    <label class="form-label" for="reject_attachment">Attachment (optional)</label>
                    <input type="file" name="reject_attachment" id="reject_attachment"
                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xlsx,.xls"
                           class="form-control @if($openReject && $errors->has('reject_attachment')) is-invalid @endif">
                    @if($openReject && $errors->has('reject_attachment'))
                        <div class="invalid-feedback d-block">{{ $errors->first('reject_attachment') }}</div>
                    @endif
                    <div class="field-hint">PDF, image, Word or Excel · max 10 MB</div>
                </div>
            </div>
            <div class="pm-foot">
                <button type="button" class="btn-cancel" data-reject-close>Cancel</button>
                <button type="submit" class="btn-rej"><i class="bi bi-x-circle me-1"></i> Confirm Reject</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Follow-up modal (Add / Edit) --}}
<div class="pms-modal {{ !empty($openFuModal) ? 'open' : '' }}" id="pmsFollowupModal" role="dialog" aria-modal="true" aria-labelledby="pmsFuTitle">
    <div class="pm-box">
        <form method="POST" action="{{ route('goal.pms.followups.store', $item) }}" id="pmsFollowupForm" novalidate>
            @csrf
            <input type="hidden" name="_method" id="fu_method" value="POST">
            <div class="pm-head">
                <h5 id="pmsFuTitle" class="is-teal"><i class="bi bi-calendar-plus"></i> <span id="pmsFuTitleText">Add Follow-up</span></h5>
                <button type="button" class="pm-close" data-fu-close aria-label="Close">&times;</button>
            </div>
            <div class="pm-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="followup_type">Type <span class="req">*</span></label>
                        <select name="followup_type" id="followup_type" class="form-select @error('followup_type') is-invalid @enderror" required>
                            @foreach(\App\Models\GoalPmsFollowup::TYPES as $key => $label)
                                <option value="{{ $key }}" @selected(old('followup_type', 'verification') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('followup_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fu_priority">Priority</label>
                        <select name="priority" id="fu_priority" class="form-select @error('priority') is-invalid @enderror">
                            @foreach(\App\Models\GoalPmsFollowup::PRIORITIES as $p)
                                <option value="{{ $p }}" @selected(old('priority', 'Medium') === $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                        @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="fu_subject">Subject <span class="req">*</span></label>
                        <input type="text" name="subject" id="fu_subject" maxlength="180" required
                               class="form-control @error('subject') is-invalid @enderror"
                               value="{{ old('subject') }}" placeholder="e.g. Follow up with HDFC Bank">
                        @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="scheduled_date">Due Date <span class="req">*</span></label>
                        <div class="pms-date-wrap">
                            <i class="bi bi-calendar3"></i>
                            <input type="text" name="scheduled_date" id="scheduled_date" required
                                   class="form-control js-datepicker @error('scheduled_date') is-invalid @enderror"
                                   placeholder="Select date" data-min-date="today"
                                   value="{{ old('scheduled_date', now()->toDateString()) }}" autocomplete="off">
                        </div>
                        @error('scheduled_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="scheduled_time">Due Time</label>
                        <div class="pms-date-wrap">
                            <i class="bi bi-clock"></i>
                            <input type="text" name="scheduled_time" id="scheduled_time"
                                   class="form-control js-timepicker @error('scheduled_time') is-invalid @enderror"
                                   placeholder="Select time" data-minute-increment="15"
                                   value="{{ old('scheduled_time', '10:00') }}" autocomplete="off">
                        </div>
                        @error('scheduled_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="fu_assigned_to">Assigned To</label>
                        <select name="assigned_to" id="fu_assigned_to" class="form-select @error('assigned_to') is-invalid @enderror">
                            @foreach($pmsUsers as $u)
                                <option value="{{ $u->id }}" @selected((int) old('assigned_to', $item->assigned_to ?: auth()->id()) === (int) $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                        @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="fu_description">Notes (optional)</label>
                        <textarea name="description" id="fu_description" rows="2" maxlength="2000"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Optional notes for the assignee">{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="pm-foot">
                <button type="button" class="btn-cancel" data-fu-close>Cancel</button>
                <button type="submit" class="btn-save-fu" id="pmsFuSubmitBtn">
                    <i class="bi bi-check2 me-1"></i> <span id="pmsFuSubmitText">Save Follow-up</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const root = document.querySelector('.pms-show');

    /* ---- Download dropdown ---- */
    const dd = document.getElementById('pmsDownloadDd');
    const ddBtn = document.getElementById('pmsDownloadBtn');
    ddBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = dd.classList.toggle('open');
        ddBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', (e) => {
        if (dd && !dd.contains(e.target)) {
            dd.classList.remove('open');
            ddBtn?.setAttribute('aria-expanded', 'false');
        }
    });

    /* ---- Mail side drawer ---- */
    const mailBackdrop = document.getElementById('pmsMailBackdrop');
    const mailDrawer = document.getElementById('pmsMailDrawer');
    const mailForm = document.getElementById('pmsMailBankerForm');
    const mailViewPane = document.getElementById('pmsMailViewPane');
    const mailViewFoot = document.getElementById('pmsMailViewFoot');
    const mailTitle = document.getElementById('pmsMailDrawerTitle');
    const mailSub = document.getElementById('pmsMailDrawerSub');
    const mailSubmitText = document.getElementById('pmsMailSubmitText');
    const mailViewActionText = document.getElementById('pmsMailViewActionText');
    const mailIcoWrap = document.getElementById('pmsMailDrawerIcoWrap');
    const mailIco = document.getElementById('pmsMailDrawerIco');
    const mailSent = @json($mailSent);
    const needsRemail = @json($needsRemail);
    const hasPriorMail = @json($hasPriorMail);

    function setMailMode(mode) {
        const compose = mode === 'compose';
        if (mailViewPane) mailViewPane.style.display = compose ? 'none' : '';
        if (mailViewFoot) mailViewFoot.style.display = compose ? 'none' : '';
        if (mailForm) mailForm.style.display = compose ? '' : 'none';

        if (compose) {
            if (mailTitle) mailTitle.textContent = mailSent ? 'Resend Email' : (needsRemail ? 'Send Mail Again' : 'Send Mail');
            if (mailSub) mailSub.textContent = needsRemail && !mailSent
                ? 'New mail for this resubmit cycle'
                : 'Customer details + empty Excel template';
            if (mailSubmitText) mailSubmitText.textContent = mailSent ? 'Resend Email' : 'Send to Banker';
            if (mailIcoWrap) mailIcoWrap.className = 'pdw-ico';
            if (mailIco) mailIco.className = 'bi bi-send';
        } else {
            if (mailTitle) mailTitle.textContent = needsRemail && !mailSent ? 'Prior Email' : 'View Email';
            if (mailSub) mailSub.textContent = needsRemail && !mailSent
                ? 'Previous cycle · send a new mail to continue'
                : 'Last email sent to the banker';
            if (mailViewActionText) mailViewActionText.textContent = needsRemail && !mailSent ? 'Send Mail Again' : 'Resend Email';
            if (mailIcoWrap) mailIcoWrap.className = 'pdw-ico ' + (needsRemail && !mailSent ? 'is-prior' : 'is-view');
            if (mailIco) mailIco.className = 'bi ' + (needsRemail && !mailSent ? 'bi-clock-history' : 'bi-eye');
        }
    }

    function openMailDrawer(mode) {
        if (typeof closeExcelDrawer === 'function') closeExcelDrawer();
        if (mode === 'view' && !hasPriorMail) mode = 'compose';
        setMailMode(mode === 'view' ? 'view' : 'compose');
        if (mailBackdrop) {
            mailBackdrop.hidden = false;
            requestAnimationFrame(() => mailBackdrop.classList.add('open'));
        }
        mailDrawer?.classList.add('open');
        mailDrawer?.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pms-drawer-open');
        if (mode !== 'view') {
            setTimeout(() => document.getElementById('mail_to')?.focus(), 80);
        }
    }
    function closeMailDrawer() {
        mailDrawer?.classList.remove('open');
        mailDrawer?.setAttribute('aria-hidden', 'true');
        if (mailBackdrop) {
            mailBackdrop.classList.remove('open');
            setTimeout(() => {
                if (mailBackdrop && !mailBackdrop.classList.contains('open')) mailBackdrop.hidden = true;
            }, 220);
        }
        if (!document.getElementById('pmsExcelDrawer')?.classList.contains('open')) {
            document.body.classList.remove('pms-drawer-open');
        }
    }
    function openMail() { openMailDrawer(mailSent ? 'view' : 'compose'); }

    document.getElementById('pmsComposeMailBtn')?.addEventListener('click', () => openMailDrawer('compose'));
    document.getElementById('pmsViewMailBtn')?.addEventListener('click', () => openMailDrawer('view'));
    document.getElementById('pmsMailDrawerClose')?.addEventListener('click', closeMailDrawer);
    document.getElementById('pmsMailDrawerCancel')?.addEventListener('click', closeMailDrawer);
    document.querySelectorAll('[data-mail-close]').forEach((b) => b.addEventListener('click', closeMailDrawer));
    document.getElementById('pmsMailViewResend')?.addEventListener('click', () => openMailDrawer('compose'));
    mailBackdrop?.addEventListener('click', closeMailDrawer);
    if (mailDrawer?.classList.contains('open')) {
        setMailMode('compose');
        document.body.classList.add('pms-drawer-open');
    }

    /* ---- Excel compare side drawer ---- */
    const excelBackdrop = document.getElementById('pmsExcelBackdrop');
    const excelDrawer = document.getElementById('pmsExcelDrawer');

    function openExcelDrawer() {
        if (!excelDrawer) return;
        closeMailDrawer();
        if (excelBackdrop) {
            excelBackdrop.hidden = false;
            requestAnimationFrame(() => excelBackdrop.classList.add('open'));
        }
        excelDrawer.classList.add('open');
        excelDrawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pms-drawer-open');
    }
    function closeExcelDrawer() {
        excelDrawer?.classList.remove('open');
        excelDrawer?.setAttribute('aria-hidden', 'true');
        if (excelBackdrop) {
            excelBackdrop.classList.remove('open');
            setTimeout(() => {
                if (excelBackdrop && !excelBackdrop.classList.contains('open')) excelBackdrop.hidden = true;
            }, 220);
        }
        if (!mailDrawer?.classList.contains('open')) {
            document.body.classList.remove('pms-drawer-open');
        }
    }

    document.getElementById('pmsViewExcelBtn')?.addEventListener('click', openExcelDrawer);
    document.getElementById('pmsExcelDrawerClose')?.addEventListener('click', closeExcelDrawer);
    document.querySelectorAll('[data-excel-close]').forEach((b) => b.addEventListener('click', closeExcelDrawer));
    excelBackdrop?.addEventListener('click', closeExcelDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (excelDrawer?.classList.contains('open')) {
            closeExcelDrawer();
            return;
        }
        if (mailDrawer?.classList.contains('open')) closeMailDrawer();
    });

    /* ---- Tabs: click + scroll spy ---- */
    const tabs = Array.from(document.querySelectorAll('#pmsTabs a'));
    const targets = tabs.map((a) => ({ a, el: document.querySelector(a.getAttribute('href')) })).filter((t) => t.el);

    function setActive(a) {
        tabs.forEach((t) => t.classList.toggle('is-active', t === a));
        if (a && a.scrollIntoView && window.innerWidth < 992) {
            a.scrollIntoView({ block: 'nearest', inline: 'center' });
        }
    }

    tabs.forEach((a) => {
        a.addEventListener('click', (e) => {
            const id = a.getAttribute('href');
            const el = id ? document.querySelector(id) : null;
            if (!el) return;
            e.preventDefault();
            setActive(a);
            lockSpy = true;
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (history.replaceState) history.replaceState(null, '', id);
            setTimeout(() => { lockSpy = false; }, 700);
        });
    });

    document.querySelectorAll('[data-open-mail]').forEach((a) => {
        a.addEventListener('click', (e) => {
            e.preventDefault();
            const el = document.getElementById('mail-bank');
            el?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            const tab = tabs.find((t) => t.getAttribute('href') === '#mail-bank');
            if (tab) setActive(tab);
            openMailDrawer('compose');
        });
    });

    let lockSpy = false;
    let ticking = false;
    function spy() {
        ticking = false;
        if (lockSpy || !targets.length) return;
        const line = 140;
        let current = targets[0];
        targets.forEach((t) => {
            if (t.el.getBoundingClientRect().top <= line) current = t;
        });
        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
            current = targets[targets.length - 1];
        }
        setActive(current.a);
    }
    window.addEventListener('scroll', () => {
        if (!ticking) { ticking = true; requestAnimationFrame(spy); }
    }, { passive: true });

    if (location.hash) {
        const t = targets.find((x) => x.a.getAttribute('href') === location.hash);
        if (t) {
            setActive(t.a);
        }
    }

    /* ---- Approve ---- */
    const approveForm = document.getElementById('pmsApproveForm');
    document.getElementById('pmsApproveBtn')?.addEventListener('click', () => {
        if (!approveForm) return;
        const msg = 'Approve and complete PMS verification for this case? This cannot be undone.';
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                title: 'Approve & Complete?',
                text: msg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, approve',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#009B80'
            }).then((r) => { if (r.isConfirmed) approveForm.submit(); });
        } else if (window.confirm(msg)) {
            approveForm.submit();
        }
    });

    /* ---- Reject modal ---- */
    const rejectModal = document.getElementById('pmsRejectModal');
    const rejectForm = document.getElementById('pmsRejectForm');
    const rejectRemarks = document.getElementById('reject_remarks');
    function showReject() {
        rejectModal?.classList.add('open');
        document.body.style.overflow = 'hidden';
        setTimeout(() => rejectRemarks?.focus(), 50);
    }
    function hideReject() {
        rejectModal?.classList.remove('open');
        document.body.style.overflow = '';
    }
    document.getElementById('pmsRejectBtn')?.addEventListener('click', showReject);
    document.querySelectorAll('[data-reject-close]').forEach((b) => b.addEventListener('click', hideReject));
    rejectModal?.addEventListener('click', (e) => { if (e.target === rejectModal) hideReject(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && rejectModal?.classList.contains('open')) hideReject(); });
    if (rejectModal?.classList.contains('open')) document.body.style.overflow = 'hidden';
    rejectRemarks?.addEventListener('input', () => {
        if ((rejectRemarks.value || '').trim()) rejectRemarks.classList.remove('is-invalid');
    });
    rejectForm?.addEventListener('submit', (e) => {
        if (!(rejectRemarks?.value || '').trim()) {
            e.preventDefault();
            rejectRemarks.classList.add('is-invalid');
            const err = document.getElementById('rejectRemarksErr');
            if (err) err.textContent = 'Reject reason is required.';
            rejectRemarks.focus();
        }
    });

    /* ---- Bank reply form: file UI + date/time sync ---- */
    const replyForm = document.getElementById('pmsBankReplyForm');
    const replyFile = document.getElementById('bank_reply_file');
    const replyFileBox = document.getElementById('pmsReplyFileBox');
    const replyFileName = document.getElementById('pmsReplyFileName');
    const replyFileSub = document.getElementById('pmsReplyFileSub');
    const replyFileClear = document.getElementById('pmsReplyFileClear');
    const replyDate = document.getElementById('reply_date');
    const replyTime = document.getElementById('reply_time');
    const replyReceivedAt = document.getElementById('received_at');

    function syncReplyReceivedAt() {
        if (!replyReceivedAt || !replyDate || !replyTime) return;
        const d = (replyDate.value || '').trim();
        const t = (replyTime.value || '00:00').trim() || '00:00';
        replyReceivedAt.value = d ? (d + ' ' + t) : '';
    }
    ['change', 'input', 'blur'].forEach((evt) => {
        replyDate?.addEventListener(evt, syncReplyReceivedAt);
        replyTime?.addEventListener(evt, syncReplyReceivedAt);
    });
    // Flatpickr fires change on the underlying input after selection.
    document.addEventListener('change', (e) => {
        if (e.target === replyDate || e.target === replyTime || e.target?.classList?.contains('flatpickr-alt')) {
            syncReplyReceivedAt();
        }
    });
    syncReplyReceivedAt();

    function setReplyFileUi(file) {
        if (!replyFileBox || !replyFileName || !replyFileSub) return;
        if (file) {
            const mb = file.size ? (' · ' + (file.size / (1024 * 1024)).toFixed(1) + ' MB') : '';
            replyFileName.textContent = file.name;
            replyFileSub.textContent = 'Selected' + mb;
            replyFileBox.classList.add('has-file');
        } else {
            replyFileName.textContent = 'Choose Excel file…';
            replyFileSub.textContent = '.xlsx / .xls / .csv · max 10 MB';
            replyFileBox.classList.remove('has-file');
        }
        replyFileBox.classList.remove('is-invalid');
    }
    replyFile?.addEventListener('change', function () {
        setReplyFileUi(this.files?.[0] || null);
    });
    replyFileClear?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (replyFile) replyFile.value = '';
        setReplyFileUi(null);
    });

    replyForm?.addEventListener('submit', (e) => {
        syncReplyReceivedAt();
        if (!replyFile?.files?.length) {
            e.preventDefault();
            replyFileBox?.classList.add('is-invalid');
            replyFile?.focus();
        }
    });

    /* ---- Follow-up modal ---- */
    const fuModal = document.getElementById('pmsFollowupModal');
    const fuForm = document.getElementById('pmsFollowupForm');
    const fuStoreUrl = @json(route('goal.pms.followups.store', $item));
    const fuMethodEl = document.getElementById('fu_method');
    const fuTitleText = document.getElementById('pmsFuTitleText');
    const fuSubmitText = document.getElementById('pmsFuSubmitText');

    function openFuModal() {
        fuModal?.classList.add('open');
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('fu_subject')?.focus(), 50);
        if (window.IsarvaDatepicker) {
            window.IsarvaDatepicker.init(fuModal || document);
        }
    }
    function closeFuModal() {
        fuModal?.classList.remove('open');
        document.body.style.overflow = '';
    }
    function resetFuFormCreate() {
        if (!fuForm) return;
        fuForm.action = fuStoreUrl;
        if (fuMethodEl) fuMethodEl.value = 'POST';
        if (fuTitleText) fuTitleText.textContent = 'Add Follow-up';
        if (fuSubmitText) fuSubmitText.textContent = 'Save Follow-up';
        const typeEl = document.getElementById('followup_type');
        if (typeEl) typeEl.value = 'verification';
        const sub = document.getElementById('fu_subject');
        if (sub) sub.value = '';
        const desc = document.getElementById('fu_description');
        if (desc) desc.value = '';
        const date = document.getElementById('scheduled_date');
        if (date) {
            date.value = @json(now()->toDateString());
            if (date._flatpickr) date._flatpickr.setDate(date.value, true);
        }
        const time = document.getElementById('scheduled_time');
        if (time) {
            time.value = '10:00';
            if (time._flatpickr) time._flatpickr.setDate('10:00', true);
        }
        const pri = document.getElementById('fu_priority');
        if (pri) pri.value = 'Medium';
        const asn = document.getElementById('fu_assigned_to');
        if (asn) asn.value = @json((string) ($item->assigned_to ?: auth()->id()));
        fuForm.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    }

    document.getElementById('pmsAddFollowupBtn')?.addEventListener('click', () => {
        resetFuFormCreate();
        openFuModal();
    });
    fuModal?.querySelectorAll('[data-fu-close]').forEach((btn) => {
        btn.addEventListener('click', closeFuModal);
    });
    fuModal?.addEventListener('click', (e) => {
        if (e.target === fuModal) closeFuModal();
    });

    document.querySelectorAll('.js-fu-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!fuForm) return;
            fuForm.action = btn.getAttribute('data-update-url') || fuStoreUrl;
            if (fuMethodEl) fuMethodEl.value = 'PUT';
            if (fuTitleText) fuTitleText.textContent = 'Edit Follow-up';
            if (fuSubmitText) fuSubmitText.textContent = 'Update Follow-up';
            const typeEl = document.getElementById('followup_type');
            if (typeEl) typeEl.value = btn.getAttribute('data-type') || 'verification';
            const sub = document.getElementById('fu_subject');
            if (sub) sub.value = btn.getAttribute('data-subject') || '';
            const desc = document.getElementById('fu_description');
            if (desc) desc.value = btn.getAttribute('data-description') || '';
            const date = document.getElementById('scheduled_date');
            if (date) {
                date.value = btn.getAttribute('data-date') || '';
                if (date._flatpickr) date._flatpickr.setDate(date.value, true);
            }
            const time = document.getElementById('scheduled_time');
            if (time) {
                time.value = btn.getAttribute('data-time') || '10:00';
                if (time._flatpickr) time._flatpickr.setDate(time.value, true);
            }
            const pri = document.getElementById('fu_priority');
            if (pri) pri.value = btn.getAttribute('data-priority') || 'Medium';
            const asn = document.getElementById('fu_assigned_to');
            if (asn) asn.value = btn.getAttribute('data-assigned') || asn.value;
            openFuModal();
        });
    });

    fuForm?.addEventListener('submit', (e) => {
        const subject = document.getElementById('fu_subject');
        const date = document.getElementById('scheduled_date');
        const dateAlt = date?._flatpickr?.altInput || null;
        let ok = true;
        if (!(subject?.value || '').trim()) {
            subject?.classList.add('is-invalid');
            ok = false;
        }
        if (!(date?.value || '')) {
            date?.classList.add('is-invalid');
            dateAlt?.classList.add('is-invalid');
            ok = false;
        }
        if (!ok) {
            e.preventDefault();
            (subject?.classList.contains('is-invalid') ? subject : (dateAlt || date))?.focus();
        }
    });

    if (fuModal?.classList.contains('open')) {
        document.body.style.overflow = 'hidden';
    }

    /* ---- Datepickers ---- */
    if (window.IsarvaDatepicker) {
        window.IsarvaDatepicker.init(root || document);
    }
})();
</script>
@endpush
