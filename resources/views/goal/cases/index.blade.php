@extends('layouts.app')

@push('styles')
<style>
.lc-page{color:#1e293b}
.lc-page .lc-hero-banner{
    position:relative;overflow:hidden;
    display:flex;align-items:center;justify-content:space-between;gap:1.25rem;
    min-height:118px;margin-bottom:1.15rem;padding:1.15rem 1.35rem;
    border-radius:20px;border:1px solid #e8e4f8;
    background:linear-gradient(118deg,#f4f0ff 0%,#eef4ff 48%,#f7f9ff 100%);
    box-shadow:0 10px 28px rgba(148,163,184,.12);
}
.lc-page .lc-hero-waves{
    position:absolute;inset:0;pointer-events:none;z-index:0;opacity:.9;
}
.lc-page .lc-hero-waves svg{width:100%;height:100%;display:block}
.lc-page .lc-hero-links{display:flex;flex-wrap:wrap;gap:8px;margin-top:.75rem}
.lc-page .lc-hero-link{
    height:34px;padding:0 12px;border-radius:9px;border:1px solid #dbe3f0;background:#fff;color:#334155;
    font-size:.78rem;font-weight:650;text-decoration:none;display:inline-flex;align-items:center;gap:5px;
}
.lc-page .lc-hero-link:hover{background:#f8fafc;color:#0f172a}
.lc-page .lc-hero-export .lc-hero-link{
    cursor:pointer;
}
.lc-page .lc-export-menu{
    min-width:180px;border:1px solid #e8edf5;border-radius:12px;padding:6px;
    box-shadow:0 12px 28px rgba(15,23,42,.12);
}
.lc-page .lc-export-menu .dropdown-item{
    display:flex;align-items:center;gap:8px;border-radius:8px;font-size:.84rem;font-weight:600;padding:8px 10px;
}
.lc-page .lc-export-menu .dropdown-item i{font-size:1rem}
.lc-page a.stat-tile{text-decoration:none;color:inherit;transition:box-shadow .15s,transform .15s}
.lc-page a.stat-tile:hover{border-color:var(--tile-soft);box-shadow:0 4px 14px var(--tile-ring);transform:translateY(-1px)}
.lc-page a.stat-tile.is-active{outline:2px solid var(--theme-primary);outline-offset:1px}
.lc-page .lc-hero-main{
    position:relative;z-index:1;display:flex;align-items:center;gap:14px;min-width:0;
}
.lc-page .page-hero-icon{
    width:52px;height:52px;border-radius:14px;flex-shrink:0;
    background:linear-gradient(145deg,#4f46e5 0%,var(--theme-primary) 55%,#7c3aed 100%);
    color:#fff;display:inline-flex;align-items:center;justify-content:center;
    font-size:1.3rem;box-shadow:0 12px 24px rgba(79,70,229,.28);
}
.lc-page .page-title{font-size:1.55rem;font-weight:800;color:#0f172a;margin:0;line-height:1.2;letter-spacing:-.02em}
.lc-page .page-sub{color:#64748b;font-size:.9rem;margin-top:4px;line-height:1.4}
.lc-page .lc-hero-art{
    position:relative;z-index:1;flex-shrink:0;width:118px;height:96px;
    display:flex;align-items:center;justify-content:center;
}
.lc-page .lc-hero-art svg{width:110px;height:96px;filter:drop-shadow(0 10px 18px var(--theme-primary-ring))}

.lc-page .kpi-row{margin-bottom:.85rem}
.lc-page .stat-tile{
    --tile-ink:var(--theme-primary-hover);--tile-soft:var(--theme-100);--tile-fill:#fff;--tile-ring:var(--theme-primary-ring);
    position:relative;overflow:hidden;height:100%;min-height:0;
    border:1px solid var(--theme-card-border, #E2E8F0);border-radius:12px;padding:.7rem .85rem;
    background:var(--tile-fill);
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 6px 14px rgba(148,163,184,.10);
    display:flex;flex-direction:row;align-items:center;gap:.75rem;
    transition:border-color .15s ease,box-shadow .15s ease;
}
.lc-page .stat-tile:hover{border-color:var(--tile-soft);box-shadow:0 4px 14px var(--tile-ring)}
.lc-page .stat-tile::before,
.lc-page .stat-tile::after{content:none}
.lc-page .stat-tile.tone-blue{--tile-ink:var(--theme-primary-hover);--tile-soft:var(--theme-200);--tile-ring:var(--theme-primary-ring);border-left:3px solid var(--theme-primary)}
.lc-page .stat-tile.tone-orange{--tile-ink:#c2410c;--tile-soft:#fdba74;--tile-ring:rgba(234,88,12,.12);border-left:3px solid #ea580c}
.lc-page .stat-tile.tone-amber{--tile-ink:#b45309;--tile-soft:#fcd34d;--tile-ring:rgba(217,119,6,.14);border-left:3px solid #d97706}
.lc-page .stat-tile.tone-green{--tile-ink:#15803d;--tile-soft:#bbf7d0;--tile-ring:rgba(22,163,74,.12);border-left:3px solid #16a34a}
.lc-page .stat-tile.tone-purple{--tile-ink:#6d28d9;--tile-soft:#c4b5fd;--tile-ring:rgba(124,58,237,.12);border-left:3px solid #7c3aed}
.lc-page .stat-tile.tone-red{--tile-ink:#b91c1c;--tile-soft:#fecaca;--tile-ring:rgba(220,38,38,.12);border-left:3px solid #dc2626}
.lc-page .stat-icon{
    width:34px;height:34px;border-radius:10px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:color-mix(in srgb, var(--tile-soft) 55%, #fff);color:var(--tile-ink);font-size:.95rem;
}
.lc-page .stat-body{display:contents}
.lc-page .stat-meta{min-width:0;flex:1 1 auto}
.lc-page .stat-label{margin:0;font-size:.72rem;font-weight:700;color:#64748b;letter-spacing:.02em;text-transform:uppercase}
.lc-page .stat-chip{
    display:block;margin-top:2px;padding:0;border-radius:0;background:transparent;
    color:#94a3b8;font-size:.68rem;font-weight:500;line-height:1.25;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
}
.lc-page .stat-value-row{display:contents}
.lc-page .stat-value{margin:0 0 0 auto;font-size:1.35rem;font-weight:800;color:#0f172a;line-height:1;letter-spacing:-.02em;flex-shrink:0}
.lc-page .stat-trend{
    display:inline-flex;align-items:center;gap:3px;margin-left:6px;
    padding:.14rem .4rem;border-radius:999px;font-size:.65rem;font-weight:700;line-height:1;
}
.lc-page .stat-trend.up{background:#dcfce7;color:#15803d}
.lc-page .stat-trend.down{background:#fee2e2;color:#b91c1c}
.lc-page .doc-progress{
    display:inline-flex;align-items:center;gap:6px;
    padding:.28rem .65rem;border-radius:999px;font-size:.74rem;font-weight:700;
    background:#f1f5f9;color:#334155;
}
.lc-page .doc-progress.warn{background:#ffedd5;color:#c2410c}
.lc-page .doc-progress.ok{background:#dcfce7;color:#15803d}
.lc-page .doc-progress.bad{background:#fee2e2;color:#b91c1c}

.lc-page .lc-filter-card{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;
    box-shadow:0 10px 28px rgba(148,163,184,.14);
    padding:1rem 1.15rem;margin-bottom:1rem;
}
.lc-page .lc-folder{margin-bottom:1.15rem}
.lc-page .table-card{
    background:#fff;border:1px solid #e2e8f0;border-radius:0 16px 16px 16px;
    box-shadow:0 10px 28px rgba(148,163,184,.14);
    margin-bottom:0;overflow:hidden;position:relative;z-index:1;
}
.lc-page .table-card.no-folder-tabs{border-radius:16px}
.lc-page .filter-grid{
    display:grid;
    grid-template-columns:minmax(200px,1.5fr) repeat(3,minmax(130px,1fr)) minmax(180px,1.1fr) auto;
    gap:12px;align-items:end;
}
.lc-page .filter-grid.no-branch{
    grid-template-columns:minmax(200px,1.5fr) repeat(2,minmax(130px,1fr)) minmax(180px,1.1fr) auto;
}
.lc-page .filter-grid label{
    display:block;font-size:.78rem;font-weight:600;color:#64748b;
    margin:0 0 6px;
}
.lc-page .filter-grid .form-control,
.lc-page .filter-grid .form-select{
    min-height:40px;height:40px;border-radius:10px;border:1px solid #d1d5db;font-size:.9rem;background:#fff;
}
.lc-page .filter-grid .select2-container{width:100%!important}
.lc-page .filter-grid .select2-container--default .select2-selection--single{
    height:40px!important;min-height:40px!important;border:1px solid #d1d5db!important;
    border-radius:10px!important;background:#fff!important;
}
.lc-page .filter-grid .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:38px!important;padding-left:.75rem!important;color:#0f172a!important;
}
.lc-page .lc-filter-card,.lc-page .filter-grid{overflow:visible!important;position:relative;z-index:5}
.lc-page .lc-search{position:relative}
.lc-page .lc-search > i{
    position:absolute;left:12px;top:50%;transform:translateY(-50%);
    color:#94a3b8;font-size:.95rem;z-index:2;pointer-events:none;
}
.lc-page .lc-search .form-control{padding-left:38px}
.lc-page .lc-date{position:relative}
.lc-page .lc-date > i{
    position:absolute;right:12px;top:50%;transform:translateY(-50%);
    color:#94a3b8;font-size:.95rem;z-index:2;pointer-events:none;
}
.lc-page .lc-date .form-control,
.lc-page .lc-date .form-control.flatpickr-input,
.lc-page .lc-date input.form-control{padding-right:36px;width:100%}
.lc-page .filter-actions{display:flex;align-items:end;gap:8px;flex-wrap:wrap}
.lc-page .btn-reset{
    height:40px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;color:#334155;
    padding:0 14px;font-weight:600;font-size:.85rem;text-decoration:none;
    display:inline-flex;align-items:center;gap:6px;
}
.lc-page .btn-reset:hover{background:#f8fafc;color:#0f172a}
.lc-page .btn-create-sm{
    height:40px;border-radius:10px;border:none;
    background:linear-gradient(90deg,var(--theme-primary),#7c3aed);color:#fff;
    padding:0 16px;font-weight:700;font-size:.85rem;text-decoration:none;
    display:inline-flex;align-items:center;gap:6px;
    box-shadow:0 6px 14px var(--theme-primary-ring);
}
.lc-page .btn-create-sm:hover{filter:brightness(1.05);color:#fff}
.lc-create-modal .modal-dialog,
.lc-create-modal .modal-content,
.lc-create-modal .modal-body{overflow:visible}
.lc-create-modal .modal-content{border:0;border-radius:16px;box-shadow:0 18px 40px rgba(15,23,42,.18)}
.lc-create-modal .modal-header{padding:16px 18px 8px;border:0}
.lc-create-modal .modal-title{font-size:1.05rem;font-weight:800;color:#0f172a}
.lc-create-modal .modal-body{padding:8px 18px 6px}
.lc-create-modal .modal-footer{padding:12px 18px 16px;border:0;gap:8px}
.lc-create-modal .lc-source-label{display:block;margin:0 0 6px;font-size:.78rem;font-weight:700;color:#334155}
.lc-create-modal .lc-branch-label,
.lc-create-modal .lc-connector-label{margin-top:12px}
.lc-create-modal .lc-connector-fields{display:none;margin-top:4px}
.lc-create-modal .lc-connector-fields.is-open{display:block}
.lc-create-modal .lc-connector-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 12px}
.lc-create-modal .lc-connector-grid .lc-span-2{grid-column:1 / -1}
.lc-create-modal .lc-field-label{display:block;margin:0 0 6px;font-size:.76rem;font-weight:700;color:#334155}
.lc-create-modal .lc-text-input{
    width:100%;height:42px;border:1px solid #dbe3f0;border-radius:10px;background:#fff;
    padding:0 12px;font-size:.9rem;font-weight:600;color:#0f172a;
}
.lc-create-modal .lc-text-input:focus{
    outline:0;border-color:var(--theme-300,#99F6E4);
    box-shadow:0 0 0 3px var(--theme-primary-ring,rgba(13,148,136,.28));
}
.lc-create-modal .lc-text-input.is-invalid{
    border-color:#f87171;box-shadow:0 0 0 3px rgba(239,68,68,.12);
}
.lc-create-modal .lc-bank-head{
    margin:14px 0 8px;font-size:.78rem;font-weight:800;color:#0f172a;
}
.lc-create-modal.has-connector .modal-body{max-height:min(62vh,520px);overflow:auto}
@media (max-width:575.98px){
    .lc-create-modal .lc-connector-grid{grid-template-columns:1fr}
    .lc-create-modal .lc-connector-grid .lc-span-2{grid-column:auto}
}
.lc-create-modal .select2-container{width:100%!important}
.lc-create-modal .select2-container--default .select2-selection--single{
    height:42px!important;min-height:42px!important;border:1px solid #dbe3f0!important;
    border-radius:10px!important;background:#fff!important;
}
.lc-create-modal .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:40px!important;padding-left:12px!important;padding-right:32px!important;
    color:#0f172a!important;font-size:.9rem!important;font-weight:600;
}
.lc-create-modal .select2-container--default .select2-selection--single .select2-selection__placeholder{
    color:#94a3b8!important;font-weight:500;
}
.lc-create-modal .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:40px!important;width:28px!important;right:6px!important;
}
.lc-create-modal .select2-container--default.select2-container--focus .select2-selection--single,
.lc-create-modal .select2-container--default.select2-container--open .select2-selection--single{
    border-color:var(--theme-300,#99F6E4)!important;
    box-shadow:0 0 0 3px var(--theme-primary-ring,rgba(13,148,136,.28))!important;
}
.lc-create-modal .select2-dropdown{
    border:1px solid #e2e8f0!important;border-radius:12px!important;overflow:hidden;
    box-shadow:0 14px 30px rgba(15,23,42,.16)!important;margin-top:6px;
}
.lc-create-modal .select2-container--default .select2-search--dropdown{padding:8px 8px 4px}
.lc-create-modal .select2-container--default .select2-search--dropdown .select2-search__field{
    height:38px!important;border:1px solid #dbe3f0!important;border-radius:8px!important;
    padding:0 12px!important;font-size:.88rem!important;
}
.lc-create-modal .select2-container--default .select2-results__option{
    padding:10px 12px!important;font-size:.88rem!important;font-weight:600;color:#0f172a!important;
}
.lc-create-modal .select2-container--default .select2-results__option--highlighted{
    background:var(--theme-primary,#0D9488)!important;color:#fff!important;
}
.lc-create-modal .select2-container--default .select2-results__option--selected{
    background:var(--theme-primary-softer,#F0FDFA)!important;color:var(--theme-primary-hover,#0F766E)!important;
}
.lc-create-modal .select2-container--default .select2-results__option--selected.select2-results__option--highlighted{
    background:var(--theme-primary,#0D9488)!important;color:#fff!important;
}
.lc-create-modal .lc-req{color:#dc2626;font-weight:700}
.lc-create-modal .lc-field-error{margin:6px 0 0;font-size:.76rem;font-weight:600;color:#dc2626}
.lc-create-modal .select2-container--default .select2-selection--single.is-invalid{
    border-color:#f87171!important;
    box-shadow:0 0 0 3px rgba(239,68,68,.12)!important;
}
.lc-create-modal .lc-source-hint{margin:8px 0 0;font-size:.76rem;color:#64748b}
.lc-create-modal .btn-lc-cancel{
    height:40px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;color:#334155;
    padding:0 14px;font-weight:650;
}
.lc-create-modal .btn-lc-continue{
    height:40px;border-radius:10px;border:0;color:#fff;padding:0 16px;font-weight:700;
    background:linear-gradient(90deg,var(--theme-primary),#7c3aed);
}
.lc-create-modal .btn-lc-continue:disabled{opacity:.55;cursor:not-allowed}

.lc-page .table-card-head{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;
    gap:.65rem;padding:.85rem 1.15rem;border-bottom:1px solid #eef2f7;
}
.lc-page .table-head-left{display:flex;align-items:flex-start;gap:12px;min-width:0;flex:1}
.lc-page .table-card-head h5{margin:0;font-size:1.08rem;font-weight:800;color:#0f172a}
.lc-page .section-icon{
    width:42px;height:42px;border-radius:12px;flex-shrink:0;
    background:linear-gradient(145deg,var(--theme-100),var(--theme-200));color:var(--theme-primary-hover);
    display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;
}
.lc-page .head-sub{margin:4px 0 0;font-size:.82rem;color:#64748b}
.lc-page .table-card-body{padding:0}
.lc-page .cases-table-wrap{
    border:0;border-radius:0;overflow-x:auto;
    -webkit-overflow-scrolling:touch;background:#fff;
}
.lc-page .cases-table-wrap table{min-width:1100px;width:100%;margin:0}
.lc-page.is-module-hub .cases-table-wrap table{min-width:920px}
.lc-page .person-cell{display:flex;flex-direction:column;gap:2px;min-width:0}
.lc-page .person-cell .p-name{font-weight:700;color:#0f172a;line-height:1.25}
.lc-page .person-cell .p-role{font-size:.72rem;color:#64748b;font-weight:600}
.lc-page .muted-dash{color:#94a3b8}
.lc-page .lead-ref{
    font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
    font-size:.78rem;font-weight:700;color:#475569;text-decoration:none;
}
.lc-page .lead-ref:hover{color:var(--theme-primary);text-decoration:underline}
.lc-page .amount-cell{font-weight:700;color:#0f172a}
.lc-page table thead th{
    font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;
    color:#64748b;font-weight:700;background:#f1f5f9;
    border-bottom:1px solid #e2e8f0;white-space:nowrap;padding:.8rem .9rem;
}
.lc-page table tbody td{
    vertical-align:middle;font-size:.875rem;color:#334155;
    border-color:#eef2f7;padding:.85rem .9rem;white-space:nowrap;
}
.lc-page table tbody tr:hover{background:#f8fbff}
.lc-page .case-link{
    font-weight:800;color:var(--theme-primary);text-decoration:none;
    font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.82rem;
}
.lc-page .case-link:hover{color:var(--theme-primary-hover);text-decoration:underline}
.lc-page .cust-cell{display:flex;align-items:center;gap:10px;min-width:0}
.lc-page .cust-avatar{
    width:36px;height:36px;border-radius:999px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:linear-gradient(145deg,var(--theme-100),var(--theme-200));color:var(--theme-primary-hover);
    font-size:.72rem;font-weight:800;letter-spacing:.02em;
}
.lc-page .cust-name{font-weight:700;color:#0f172a;line-height:1.25}
.lc-page .cust-mobile{font-size:.78rem;color:#64748b;margin-top:2px}
.lc-page .product-pill{
    display:inline-flex;align-items:center;gap:6px;
    padding:.28rem .7rem;border-radius:999px;font-size:.74rem;font-weight:700;
    background:var(--theme-50);color:var(--theme-primary-hover);
}
.lc-page .product-pill.home{background:#ecfdf5;color:#059669}
.lc-page .product-pill.personal{background:var(--theme-50);color:var(--theme-primary)}
.lc-page .product-pill.business{background:#fff7ed;color:#c2410c}
.lc-page .branch-cell{
    display:inline-flex;align-items:center;gap:6px;color:#475569;font-weight:600;
}
.lc-page .branch-cell i{color:#94a3b8}
.lc-page .reco-cell{font-weight:700;color:#0f172a}
.lc-page .status-pill{
    display:inline-flex;align-items:center;justify-content:center;gap:4px;
    padding:.3rem .75rem;border-radius:999px;font-size:.74rem;font-weight:700;
    background:#f1f5f9;color:#334155;border:0;
}
.lc-page .status-pill.in-process{background:var(--theme-100);color:var(--theme-primary-hover)}
.lc-page .status-pill.bank-query{background:#ffedd5;color:#c2410c}
.lc-page .status-pill.sanctioned{background:#dcfce7;color:#15803d}
.lc-page .status-pill.disbursed{background:#ccfbf1;color:#0f766e}
.lc-page .status-pill.rejected{background:#fee2e2;color:#b91c1c}
.lc-page .status-pill.draft{background:#f1f5f9;color:#64748b}
.lc-page .status-pill.pending-approval{background:#ffedd5;color:#c2410c}
.lc-page .status-pill.ready,
.lc-page .status-pill.login{background:#e0f2fe;color:#0369a1}
.lc-page .lc-case-tabs{
    --lc-tab-h:42px;
    display:flex;flex-wrap:nowrap;align-items:flex-end;justify-content:flex-start;gap:5px;
    margin:0;padding:0;border:0;background:transparent;width:100%;
    height:var(--lc-tab-h);position:relative;z-index:2;
}
.lc-page .lc-case-tab{
    position:relative;display:inline-flex;align-items:center;justify-content:center;gap:8px;
    box-sizing:border-box;height:38px;margin:0;padding:0 1.15rem;
    border:1px solid var(--theme-200,#a7f3d0);border-bottom:0;
    background:var(--theme-50,#ecfdf5);color:var(--theme-primary,#059669);text-decoration:none;
    font-size:.86rem;font-weight:700;white-space:nowrap;line-height:1;
    border-radius:12px 12px 0 0;
    transition:background .15s ease,color .15s ease,border-color .15s ease,height .15s ease;
}
.lc-page .lc-case-tab > i{
    color:inherit;font-size:.95rem;line-height:1;width:1em;height:1em;
    display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;
    margin:0;padding:0;border:0;background:transparent;box-shadow:none;
}
.lc-page .lc-case-tab > i::before{line-height:1}
.lc-page .lc-case-tab-label{display:inline-block;line-height:1}
.lc-page .lc-case-tab:hover{
    color:var(--theme-primary-hover,#047857);
    background:var(--theme-100,#d1fae5);
}
.lc-page .lc-case-tab.active{
    color:var(--theme-primary-hover,#047857);
    background:#fff;
    border-color:#e2e8f0;
    height:var(--lc-tab-h);
    z-index:3;
}
.lc-page .lc-case-tab .count{
    min-width:1.35rem;height:1.2rem;padding:0 6px;border-radius:999px;
    background:var(--theme-100,#d1fae5);color:var(--theme-primary-hover,#047857);
    font-size:.72rem;font-weight:800;line-height:1;
    display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;
}
.lc-page .lc-case-tab.active .count{
    background:var(--theme-primary,#10b981);color:#fff;
}
.lc-page .lc-case-tab.is-rejected{
    border-color:#fecaca;background:#fef2f2;color:#b91c1c;
}
.lc-page .lc-case-tab.is-rejected:hover{
    color:#991b1b;background:#fee2e2;
}
.lc-page .lc-case-tab.is-rejected .count{
    background:#fee2e2;color:#b91c1c;
}
.lc-page .lc-case-tab.is-rejected.active{
    color:#991b1b;background:#fff;border-color:#fecaca;
}
.lc-page .lc-case-tab.is-rejected.active .count{
    background:#dc2626;color:#fff;
}
.lc-page .lc-case-tab.is-closed{
    border-color:#cbd5e1;background:#f8fafc;color:#475569;
}
.lc-page .lc-case-tab.is-closed:hover{
    color:#334155;background:#f1f5f9;
}
.lc-page .lc-case-tab.is-closed .count{
    background:#e2e8f0;color:#475569;
}
.lc-page .lc-case-tab.is-closed.active{
    color:#334155;background:#fff;border-color:#cbd5e1;
}
.lc-page .lc-case-tab.is-closed.active .count{
    background:#64748b;color:#fff;
}
.lc-page .updated-cell{
    display:inline-flex;align-items:center;gap:6px;color:#64748b;font-weight:600;font-size:.82rem;
}
.lc-page .updated-cell i{color:#94a3b8}
.lc-page .actions-cell{display:inline-flex;align-items:center;gap:6px}
.lc-page .action-btn{
    width:34px;height:34px;border-radius:10px;border:1.5px solid var(--theme-200);
    background:var(--theme-50);color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;
    text-decoration:none;transition:.15s ease;
}
.lc-page .action-btn:hover{background:var(--theme-100);color:var(--theme-primary-hover)}
.lc-page .action-btn.more{
    border-color:#e2e8f0;background:#fff;color:#64748b;
}
.lc-page .action-btn.more:hover{background:#f8fafc;color:#0f172a}
.lc-page .lc-table-shell{width:100%}
.lc-page .lc-table-shell .dataTables_wrapper{width:100%!important}
.lc-page table.dataTable{
    width:100%!important;margin:0!important;border-collapse:separate!important;border-spacing:0!important;
}
.lc-page table.dataTable thead{display:table-header-group!important;visibility:visible!important}
.lc-page table.dataTable thead th{
    background:#f8fafc!important;color:#64748b!important;font-size:.72rem!important;font-weight:700!important;
    text-transform:uppercase!important;letter-spacing:.04em!important;border-bottom:1px solid #e2e8f0!important;
    white-space:nowrap;vertical-align:middle!important;
}
.lc-page table.dataTable thead > tr > th.sorting,
.lc-page table.dataTable thead > tr > th.sorting_asc,
.lc-page table.dataTable thead > tr > th.sorting_desc,
.lc-page table.dataTable thead > tr > th.sorting_asc_disabled,
.lc-page table.dataTable thead > tr > th.sorting_desc_disabled{
    background-image:none!important;padding-right:1.1rem!important;
}
.lc-page .lc-dt-foot,
.lc-page .lc-table-shell > .lc-dt-foot{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;
    gap:12px 16px;margin:0;padding:.75rem 1.15rem;
    border-top:1px solid #eef2f7;background:#fff;color:#64748b;font-size:.84rem;
}
.lc-page .lc-dt-foot .dataTables_info{padding:0;float:none;color:#64748b;font-weight:600}
.lc-page .lc-dt-foot .lc-dt-right{
    display:inline-flex;flex-wrap:wrap;align-items:center;gap:12px 16px;margin-left:auto;
}
.lc-page .lc-dt-foot .dataTables_length{float:none;padding:0}
.lc-page .lc-dt-foot .dataTables_length label{
    display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;color:#64748b;font-size:.84rem;
}
.lc-page .lc-dt-foot .dataTables_length select{
    min-height:34px;height:34px;border-radius:8px;border:1px solid #d1d5db;
    padding:.2rem .55rem;font-size:.84rem;background:#fff;color:#0f172a;
}
.lc-page .lc-dt-foot .dataTables_paginate{float:none;padding:0;margin:0}
.lc-page .lc-dt-foot .paginate_button{
    display:inline-flex!important;align-items:center;justify-content:center;
    min-width:34px;height:34px;margin:0 2px!important;padding:0 .55rem!important;
    border:0!important;border-radius:8px!important;background:transparent!important;
    color:#475569!important;font-weight:600!important;box-shadow:none!important;
}
.lc-page .lc-dt-foot .paginate_button:hover{
    background:#f1f5f9!important;color:#0f172a!important;border:0!important;
}
.lc-page .lc-dt-foot .paginate_button.current,
.lc-page .lc-dt-foot .paginate_button.current:hover{
    background:var(--theme-primary)!important;color:#fff!important;
    box-shadow:0 4px 10px var(--theme-primary-ring)!important;border:0!important;
}
.lc-page .lc-dt-foot .paginate_button.disabled,
.lc-page .lc-dt-foot .paginate_button.disabled:hover{
    opacity:.4;background:transparent!important;color:#94a3b8!important;
}
.lc-page .empty-state{padding:2.5rem 1rem;text-align:center;color:#94a3b8}
.lc-page .empty-state .illus{
    width:56px;height:56px;border-radius:16px;margin:0 auto .75rem;
    background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:1.4rem;
}

@media (max-width: 1199.98px) {
    .lc-page .filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .lc-page .filter-actions{grid-column:1 / -1}
}
@media (max-width: 767.98px) {
    .lc-page.container-fluid{padding:.75rem .7rem 1.1rem!important}

    /* Hero */
    .lc-page .lc-hero-banner{
        padding:.85rem .9rem;min-height:0;margin-bottom:.7rem;border-radius:14px;gap:.75rem;
    }
    .lc-page .page-hero-icon{width:42px;height:42px;border-radius:12px;font-size:1.1rem}
    .lc-page .page-title{font-size:1.15rem}
    .lc-page .page-sub{font-size:.78rem;margin-top:2px}
    .lc-page .lc-hero-art{display:none}
    /* KPI grid: stable 2-col cards, no overflow */
    .lc-page .kpi-row{
        --bs-gutter-x:.5rem;--bs-gutter-y:.5rem;
        margin-bottom:.7rem;
    }
    .lc-page .kpi-row > [class*="col-"]{
        min-width:0;max-width:100%;
    }
    .lc-page .stat-tile{
        display:grid;
        grid-template-columns:auto minmax(0,1fr);
        grid-template-areas:
            "ico meta"
            "val val";
        column-gap:8px;row-gap:5px;align-items:center;
        padding:.7rem .75rem;min-height:0;height:100%;
        overflow:hidden;border-radius:12px;
    }
    .lc-page .stat-tile .stat-icon{
        grid-area:ico;width:30px;height:30px;border-radius:9px;font-size:.85rem;
    }
    .lc-page .stat-tile .stat-meta{
        grid-area:meta;min-width:0;width:auto;flex:none;
        display:flex;flex-direction:column;gap:1px;
    }
    .lc-page .stat-tile .stat-value{
        grid-area:val;margin:0;width:100%;
        display:flex;align-items:center;flex-wrap:wrap;gap:6px;
        font-size:1.2rem;line-height:1.1;font-weight:800;
        white-space:normal;overflow:visible;
    }
    .lc-page .stat-label{
        font-size:.62rem;letter-spacing:.03em;line-height:1.2;
        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
    }
    .lc-page .stat-chip{
        font-size:.62rem;margin-top:0;line-height:1.2;
        white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;
    }
    .lc-page .stat-trend{
        margin-left:0;padding:.12rem .35rem;font-size:.6rem;flex-shrink:0;
    }
    .lc-page .stat-body,
    .lc-page .stat-value-row{display:contents}

    /* Filters */
    .lc-page .lc-filter-card{padding:.85rem .85rem;margin-bottom:.7rem;border-radius:14px}
    .lc-page .filter-grid{grid-template-columns:1fr;gap:10px}
    .lc-page .filter-grid label{margin:0 0 4px;font-size:.72rem}
    .lc-page .filter-actions{display:grid;grid-template-columns:1fr 1fr;width:100%;gap:8px}
    .lc-page .btn-reset,.lc-page .btn-create-sm{width:100%;justify-content:center;height:40px}

    /* Case list cards */
    .lc-page .table-card{border-radius:0 14px 14px 14px;box-shadow:0 6px 16px rgba(148,163,184,.12)}
    .lc-page .table-card.no-folder-tabs{border-radius:14px}
    .lc-page .table-card-head{padding:.75rem .85rem;gap:.5rem}
    .lc-page .lc-case-tabs{--lc-tab-h:38px;gap:4px;overflow-x:auto;-webkit-overflow-scrolling:touch}
    .lc-page .lc-case-tab{height:34px;padding:0 .9rem;font-size:.8rem;border-radius:10px 10px 0 0}
    .lc-page .lc-case-tab.active{height:var(--lc-tab-h)}
    .lc-page .table-card-head h5{font-size:.98rem}
    .lc-page .section-icon{width:36px;height:36px;border-radius:10px;font-size:1rem}
    .lc-page .head-sub{font-size:.74rem;margin-top:2px}
    .lc-page .cases-table-wrap{border:0;background:transparent;overflow:visible;padding:0 .65rem .65rem}
    .lc-page .cases-table-wrap table{min-width:0!important;display:block;width:100%}
    .lc-page .cases-table-wrap thead{display:none}
    .lc-page .cases-table-wrap tbody{display:block}
    .lc-page .cases-table-wrap tr{
        display:block;margin:0 0 .65rem;padding:.65rem .7rem;
        border:1px solid #e8edf5;border-radius:12px;background:#f8fafc;
        box-shadow:none;
    }
    .lc-page .cases-table-wrap tr:last-child{margin-bottom:0}
    .lc-page .cases-table-wrap td{
        display:flex!important;align-items:flex-start;justify-content:space-between;
        gap:.55rem;width:100%;padding:.32rem 0!important;
        border:0!important;border-bottom:1px solid #eef2f7!important;
        white-space:normal!important;text-align:right;font-size:.8rem!important;line-height:1.3;
    }
    .lc-page .cases-table-wrap td:last-child{border-bottom:0!important;padding-top:.45rem!important}
    .lc-page .cases-table-wrap td::before{
        content:attr(data-label);flex:0 0 38%;max-width:38%;
        font-size:.62rem;font-weight:700;letter-spacing:.03em;
        text-transform:uppercase;color:#64748b;text-align:left;line-height:1.3;padding-top:1px;
    }
    .lc-page .cases-table-wrap td > *{max-width:62%;margin-left:auto}
    .lc-page .cases-table-wrap td.col-actions > *{max-width:none}
    .lc-page .cases-table-wrap td.col-empty{display:block!important;text-align:center;border:0!important}
    .lc-page .cases-table-wrap td.col-empty::before{display:none}
    .lc-page .cust-cell{justify-content:flex-end;gap:8px}
    .lc-page .cust-avatar{width:30px;height:30px;font-size:.65rem}
    .lc-page .person-cell{align-items:flex-end}
    .lc-page .person-cell .p-name{font-size:.8rem}
    .lc-page .person-cell .p-role{font-size:.65rem}
    .lc-page .product-pill{font-size:.68rem;padding:.2rem .55rem}
    .lc-page .status-pill{font-size:.68rem;padding:.22rem .55rem}
    .lc-page .actions-cell{justify-content:flex-end}
    .lc-page .table-footer-bar{
        flex-direction:column;align-items:stretch;padding:.7rem .85rem;gap:8px;
    }
    .lc-page .foot-right{margin-left:0;justify-content:space-between}
}
@media (max-width: 379.98px) {
    .lc-page .stat-chip{display:none}
    .lc-page .stat-value{font-size:1.1rem}
}
</style>
@endpush

@section('content')
@php
    $statusLabel = function ($status) {
        $status = (string) $status;

        return $status === 'Closed' ? 'Closed / Lost' : $status;
    };
    /** Case workflow status: PMS review stays current until verification, then Accounts. */
    $displayCaseStatus = function ($case) {
        $stageLabel = $case->listStageLabel();
        if ($stageLabel) {
            return $stageLabel;
        }
        $status = (string) ($case->status ?? 'Draft');
        if ($status !== 'Draft') {
            return $status;
        }
        $reco = (string) (data_get($case->bm_reco, 'approval_status')
            ?: data_get($case->bm_reco, 'status')
            ?: 'Draft');
        return match ($reco) {
            'Submitted', 'Pending BM' => 'Pending BM Review',
            'Pending Cluster' => 'Pending Cluster Review',
            'Rejected' => 'Reco Rejected',
            'Approved' => 'Ready for Login',
            default => 'Draft',
        };
    };
    $recoStageLabel = function ($case) {
        $reco = (string) (data_get($case->bm_reco, 'approval_status')
            ?: data_get($case->bm_reco, 'status')
            ?: '');
        return match ($reco) {
            'Submitted', 'Pending BM' => 'Pending BM',
            'Pending Cluster' => 'Pending Cluster',
            'Approved' => 'Approved',
            'Rejected' => 'Rejected',
            'Draft' => 'Draft',
            default => $reco !== '' ? $reco : '—',
        };
    };
    $statusClass = function ($status) {
        return match ($status) {
            'Processing' => 'in-process',
            'Bank Query' => 'bank-query',
            'Sanctioned' => 'sanctioned',
            'Disbursed', 'PMS' => 'disbursed',
            'Verified', 'Payout Eligible', 'Payout Completed', 'Accounts Released Payout' => 'sanctioned',
            'PMS Review Progress' => 'pending-approval',
            'Accounts In Progress', 'Accounts Queue', 'Accounts · Company Invoice Sent', 'Pay-in Partial', 'Payout Processing' => 'in-process',
            'Awaiting BM Payout Request', 'Awaiting Accounts Release' => 'pending-approval',
            'Rejected', 'Closed', 'Reco Rejected', 'PMS Rejected' => 'rejected',
            'Ready for Login' => 'ready',
            'Bank Login' => 'login',
            'Pending Approval', 'Pending BM Review', 'Pending Cluster Review' => 'pending-approval',
            'Draft' => 'draft',
            default => 'draft',
        };
    };
    $productClass = function ($product) {
        $p = strtolower((string) $product);
        if (str_contains($p, 'home')) return 'home';
        if (str_contains($p, 'personal')) return 'personal';
        if (str_contains($p, 'business') || str_contains($p, 'sme')) return 'business';
        return '';
    };
    $productIcon = function ($product) {
        $p = strtolower((string) $product);
        if (str_contains($p, 'home')) return 'bi-house-door';
        if (str_contains($p, 'personal')) return 'bi-briefcase';
        return 'bi-box';
    };
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $a = strtoupper(substr($parts[0] ?? 'C', 0, 1));
        $b = strtoupper(substr($parts[1] ?? ($parts[0] ?? 'S'), 0, 1));
        return $a . $b;
    };
    $bmReco = function ($case) {
        return \App\Helpers\MoneyFormatter::parseAmount(data_get($case->bm_reco, 'amount'));
    };
    $fmtInr = function ($amount, int $decimals = 0) {
        $n = \App\Helpers\MoneyFormatter::parseAmount($amount);
        if ($n === null) {
            return '—';
        }

        return '₹ '.\App\Helpers\MoneyFormatter::formatIndian($n, $decimals);
    };
    $roleLabel = function ($user) {
        if (!$user) return null;
        return match ((int) ($user->crm_role_type ?? -1)) {
            8 => 'BM',
            10 => 'JSM',
            11 => 'SM',
            12 => 'SSM',
            default => strtoupper((string) ($user->job_role ?: 'User')),
        };
    };
    $branchManagersById = $branchManagersById ?? collect();
    $caseBranchManagerIds = $caseBranchManagerIds ?? [];
    $module = $module ?? (string) request('module', '');
    $moduleView = $moduleView ?? null;
    $workspaceTab = $workspaceTab ?? ($moduleView['tab'] ?? null);
    $moduleKpis = $moduleKpis ?? null;
    $caseModuleStats = $caseModuleStats ?? [];
    $isModuleHub = $workspaceTab !== null && $workspaceTab !== '';
    $caseWorkspaceUrl = function ($case) use ($workspaceTab, $tab) {
        $params = ['case' => $case];
        if ($workspaceTab) {
            $params['tab'] = $workspaceTab;
        } elseif (($tab ?? '') === 'pending_approval') {
            // Pending Approval View → Recommendation (approve / reject).
            $params['tab'] = 'recommendation';
        } elseif (($tab ?? '') === 'pms_review') {
            $params['tab'] = 'banking';
        } elseif (($tab ?? '') === 'rejected') {
            // PMS reject → Banking; reco/case reject → Recommendation.
            $params['tab'] = ($case->hasPmsRejected() ?? false) ? 'banking' : 'recommendation';
        }

        return route('goal.cases.show', $params);
    };
    $tabQuery = function ($key) use ($module) {
        // Drop Case Status filter when switching tabs so the tab's own filter drives the table.
        $q = array_filter(array_merge(request()->except('page', 'status'), ['tab' => $key]));
        if ($module !== '') {
            $q['module'] = $module;
        } else {
            unset($q['module']);
        }
        return $q;
    };
@endphp

<div class="container-fluid p-4 lc-page {{ $isModuleHub ? 'is-module-hub' : '' }}">
@if(in_array($tab ?? '', ['pms_review', 'accounts_review'], true))
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;padding:.95rem 1.25rem;margin-bottom:.85rem;border-radius:14px;background:linear-gradient(135deg,#ffffff 0%,{{ ($tab ?? '') === 'pms_review' ? '#fffbeb' : '#ecfdf5' }} 100%);border:1px solid {{ ($tab ?? '') === 'pms_review' ? '#fde68a' : '#a7f3d0' }};box-shadow:0 2px 8px rgba(15,23,42,.04);">
        <div style="display:flex;align-items:center;gap:.85rem;">
            <span style="width:44px;height:44px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;font-size:1.2rem;color:#fff;background:{{ ($tab ?? '') === 'pms_review' ? 'linear-gradient(135deg,#f59e0b,#d97706)' : 'linear-gradient(135deg,#10b981,#059669)' }};box-shadow:0 4px 10px {{ ($tab ?? '') === 'pms_review' ? 'rgba(245,158,11,.25)' : 'rgba(5,150,105,.25)' }};">
                <i class="bi {{ ($tab ?? '') === 'pms_review' ? 'bi-shield-check' : 'bi-receipt-cutoff' }}"></i>
            </span>
            <div>
                <h1 style="margin:0;font-size:1.25rem;font-weight:800;color:#0f172a;line-height:1.2;">
                    {{ ($tab ?? '') === 'pms_review' ? 'PMS Review' : 'Accounts Review' }}
                </h1>
                <div style="font-size:.8rem;color:#64748b;margin-top:2px;">
                    {{ ($tab ?? '') === 'pms_review'
                        ? 'Cases in PMS verification — review open, approved, or rejected submissions.'
                        : 'Cases in Accounts — track bank invoices, pay-in receipts, and payout processing.' }}
                </div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:.5rem;">
            <a href="{{ route('goal.cases.index') }}" class="lc-hero-link" style="margin:0;"><i class="bi bi-briefcase"></i> Loan Cases</a>
            <a href="{{ route('goal.completed-cases.index') }}" class="lc-hero-link" style="margin:0;"><i class="bi bi-check2-circle"></i> Completed Cases</a>
        </div>
    </div>
@else
    <div class="lc-hero-banner">
        <div class="lc-hero-waves" aria-hidden="true">

            <svg viewBox="0 0 900 140" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 90 C120 50 220 120 340 70 C460 20 560 110 700 60 C800 30 860 80 900 55 L900 140 L0 140 Z" fill="rgba(167,139,250,.18)"/>
                <path d="M0 105 C140 75 250 130 390 95 C530 60 620 120 760 85 C840 65 880 95 900 80 L900 140 L0 140 Z" fill="rgba(96,165,250,.14)"/>
            </svg>
        </div>
        <div class="lc-hero-main">
            <span class="page-hero-icon"><i class="bi {{ $moduleView['icon'] ?? 'bi-briefcase' }}"></i></span>
            <div>
                <h1 class="page-title">{{ $moduleView['title'] ?? 'Loan Cases' }}</h1>
                <div class="page-sub">{{ $moduleView['sub'] ?? 'Process loan cases from documentation to disbursement.' }}</div>
                @unless($isModuleHub)
                    <div class="lc-hero-links">
                        <a class="lc-hero-link" href="{{ route('goal.bank-processing.index') }}"><i class="bi bi-bank"></i> Bank Processing</a>
                        <a class="lc-hero-link" href="{{ route('goal.allocation.index') }}"><i class="bi bi-people"></i> Allocation</a>
                        <a class="lc-hero-link" href="{{ route('goal.sanction-disbursement.index') }}"><i class="bi bi-award"></i> Sanction</a>
                        <a class="lc-hero-link" href="{{ route('goal.completed-cases.index') }}"><i class="bi bi-check2-circle"></i> Completed Cases</a>
                        <div class="dropdown lc-hero-export">
                            <button type="button" class="lc-hero-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-download"></i> Export
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end lc-export-menu">
                                <li>
                                    <a class="dropdown-item" href="{{ route('goal.cases.export', array_merge(request()->query(), ['format' => 'pdf'])) }}">
                                        <i class="bi bi-file-earmark-pdf text-danger"></i> Export to PDF
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('goal.cases.export', array_merge(request()->query(), ['format' => 'excel'])) }}">
                                        <i class="bi bi-file-earmark-excel text-success"></i> Export to Excel
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('goal.cases.export', array_merge(request()->query(), ['format' => 'csv'])) }}">
                                        <i class="bi bi-filetype-csv text-primary"></i> Export to CSV
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                @endunless
            </div>
        </div>
        <div class="lc-hero-art" aria-hidden="true">
            <svg viewBox="0 0 110 96" xmlns="http://www.w3.org/2000/svg">
                <rect x="28" y="10" width="54" height="72" rx="8" fill="var(--theme-primary)"/>
                <rect x="34" y="18" width="42" height="56" rx="4" fill="var(--theme-50)"/>
                <rect x="42" y="6" width="26" height="10" rx="3" fill="var(--theme-300)"/>
                <circle cx="44" cy="34" r="5" fill="#22c55e"/>
                <path d="M41.5 34 l1.8 1.8 3.6-3.6" stroke="#fff" stroke-width="1.6" fill="none" stroke-linecap="round"/>
                <rect x="52" y="31" width="18" height="5" rx="2" fill="var(--theme-200)"/>
                <circle cx="44" cy="48" r="5" fill="#22c55e"/>
                <path d="M41.5 48 l1.8 1.8 3.6-3.6" stroke="#fff" stroke-width="1.6" fill="none" stroke-linecap="round"/>
                <rect x="52" y="45" width="18" height="5" rx="2" fill="var(--theme-200)"/>
                <circle cx="44" cy="62" r="5" fill="#22c55e"/>
                <path d="M41.5 62 l1.8 1.8 3.6-3.6" stroke="#fff" stroke-width="1.6" fill="none" stroke-linecap="round"/>
                <rect x="52" y="59" width="18" height="5" rx="2" fill="var(--theme-200)"/>
            </svg>
        </div>
    </div>
@endif

    <div class="row g-2 kpi-row">
        @if($workspaceTab === 'documents' && $moduleKpis)
            <div class="col-6 col-md">
                <div class="stat-tile tone-blue">
                    <span class="stat-icon"><i class="bi bi-briefcase"></i></span>
                    <div class="stat-meta"><p class="stat-label">Cases</p><span class="stat-chip">In scope</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['cases']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-orange">
                    <span class="stat-icon"><i class="bi bi-hourglass-split"></i></span>
                    <div class="stat-meta"><p class="stat-label">Pending Verify</p><span class="stat-chip">Awaiting review</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['pending']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-green">
                    <span class="stat-icon"><i class="bi bi-check2-circle"></i></span>
                    <div class="stat-meta"><p class="stat-label">Verified</p><span class="stat-chip">Approved docs</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['verified']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-red">
                    <span class="stat-icon"><i class="bi bi-x-circle"></i></span>
                    <div class="stat-meta"><p class="stat-label">Rejected</p><span class="stat-chip">Needs re-upload</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['rejected']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-purple">
                    <span class="stat-icon"><i class="bi bi-file-earmark-minus"></i></span>
                    <div class="stat-meta"><p class="stat-label">Missing</p><span class="stat-chip">Mandatory gaps</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['missing']) }}</div>
                </div>
            </div>
        @elseif(in_array($workspaceTab, ['lenders', 'queries'], true) && $moduleKpis)
            <div class="col-6 col-md">
                <div class="stat-tile tone-blue">
                    <span class="stat-icon"><i class="bi bi-layers"></i></span>
                    <div class="stat-meta"><p class="stat-label">Applications</p><span class="stat-chip">All lenders</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['applications']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-orange">
                    <span class="stat-icon"><i class="bi bi-box-arrow-in-right"></i></span>
                    <div class="stat-meta"><p class="stat-label">Bank Login</p><span class="stat-chip">Logged in</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['login']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-purple">
                    <span class="stat-icon"><i class="bi bi-gear"></i></span>
                    <div class="stat-meta"><p class="stat-label">Processing</p><span class="stat-chip">With bank</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['processing']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-red">
                    <span class="stat-icon"><i class="bi bi-question-circle"></i></span>
                    <div class="stat-meta"><p class="stat-label">Open Queries</p><span class="stat-chip">Unresolved</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['queries']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-green">
                    <span class="stat-icon"><i class="bi bi-award"></i></span>
                    <div class="stat-meta"><p class="stat-label">Sanctioned</p><span class="stat-chip">Apps</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['sanctioned']) }}</div>
                </div>
            </div>
        @elseif(in_array($workspaceTab, ['sanction', 'disbursement'], true) && $moduleKpis)
            <div class="col-6 col-md">
                <div class="stat-tile tone-green">
                    <span class="stat-icon"><i class="bi bi-award"></i></span>
                    <div class="stat-meta"><p class="stat-label">Sanctioned</p><span class="stat-chip">Cases</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['sanctioned_cases']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-blue">
                    <span class="stat-icon"><i class="bi bi-file-earmark-check"></i></span>
                    <div class="stat-meta"><p class="stat-label">Active Sanctions</p><span class="stat-chip">Records</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['active_sanctions']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-orange">
                    <span class="stat-icon"><i class="bi bi-hourglass-split"></i></span>
                    <div class="stat-meta"><p class="stat-label">Pending Disb.</p><span class="stat-chip">Awaiting verify</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['pending_disb']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-purple">
                    <span class="stat-icon"><i class="bi bi-cash-coin"></i></span>
                    <div class="stat-meta"><p class="stat-label">Verified Disb.</p><span class="stat-chip">Recognized</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['verified_disb']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="stat-tile tone-blue">
                    <span class="stat-icon"><i class="bi bi-check2-all"></i></span>
                    <div class="stat-meta"><p class="stat-label">Disbursed Cases</p><span class="stat-chip">Status</span></div>
                    <div class="stat-value">{{ number_format($moduleKpis['disbursed_cases']) }}</div>
                </div>
            </div>
        @elseif($tab === 'pms_review')
            @php $pmsOutcome = $pmsOutcome ?? 'open'; @endphp
            <div class="col-6 col-md-4">
                <a class="stat-tile tone-amber {{ $pmsOutcome === 'open' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', array_merge($tabQuery('pms_review'), ['pms_outcome' => 'open'])) }}">
                    <span class="stat-icon"><i class="bi bi-shield-check"></i></span>
                    <div class="stat-meta"><p class="stat-label">PMS Review</p><span class="stat-chip">Open cycle</span></div>
                    <div class="stat-value">{{ number_format($kpis['pms_review'] ?? 0) }}</div>
                </a>
            </div>
            <div class="col-6 col-md-4">
                <a class="stat-tile tone-green {{ $pmsOutcome === 'approved' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', array_merge($tabQuery('pms_review'), ['pms_outcome' => 'approved'])) }}">
                    <span class="stat-icon"><i class="bi bi-check2-circle"></i></span>
                    <div class="stat-meta"><p class="stat-label">Approved</p><span class="stat-chip">PMS Verified</span></div>
                    <div class="stat-value">{{ number_format($kpis['pms_approved'] ?? 0) }}</div>
                </a>
            </div>
            <div class="col-6 col-md-4">
                <a class="stat-tile tone-red {{ $pmsOutcome === 'rejected' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', array_merge($tabQuery('pms_review'), ['pms_outcome' => 'rejected'])) }}">
                    <span class="stat-icon"><i class="bi bi-x-circle"></i></span>
                    <div class="stat-meta"><p class="stat-label">Rejected</p><span class="stat-chip">PMS Rejected</span></div>
                    <div class="stat-value">{{ number_format($kpis['pms_rejected'] ?? 0) }}</div>
                </a>
            </div>
        @elseif($tab === 'accounts_review')
            <div class="col-12 col-md-4 col-lg-3">
                <div class="stat-tile tone-green is-active">
                    <span class="stat-icon"><i class="bi bi-receipt-cutoff"></i></span>
                    <div class="stat-meta"><p class="stat-label">Accounts Review</p><span class="stat-chip">Invoice / Pay-in / Payout</span></div>
                    <div class="stat-value">{{ number_format($kpis['accounts_review'] ?? 0) }}</div>
                </div>
            </div>
        @else
            <div class="col-6 col-md">
                <a class="stat-tile tone-blue {{ $tab === 'all' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', $tabQuery('all')) }}">
                    <span class="stat-icon"><i class="bi bi-folder2"></i></span>
                    <div class="stat-meta">
                        <p class="stat-label">Total Cases</p>
                        <span class="stat-chip">In current scope</span>
                    </div>
                    <div class="stat-value">
                        {{ number_format($kpis['total']) }}
                        @if($kpis['total_trend_pct'] !== null)
                            <span class="stat-trend {{ $kpis['total_trend_pct'] >= 0 ? 'up' : 'down' }}">
                                <i class="bi {{ $kpis['total_trend_pct'] >= 0 ? 'bi-arrow-up' : 'bi-arrow-down' }}"></i>
                                {{ ($kpis['total_trend_pct'] >= 0 ? '+' : '') . rtrim(rtrim(number_format($kpis['total_trend_pct'], 1), '0'), '.') }}%
                            </span>
                        @endif
                    </div>
                </a>
            </div>
            <div class="col-6 col-md">
                <a class="stat-tile tone-orange {{ $tab === 'in_process' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', $tabQuery('in_process')) }}">
                    <span class="stat-icon"><i class="bi bi-hourglass-split"></i></span>
                    <div class="stat-meta"><p class="stat-label">Processing</p><span class="stat-chip">Bank processing</span></div>
                    <div class="stat-value">{{ number_format($kpis['in_process']) }}</div>
                </a>
            </div>
            <div class="col-6 col-md">
                <a class="stat-tile tone-amber {{ $tab === 'pending_approval' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', $tabQuery('pending_approval')) }}">
                    <span class="stat-icon"><i class="bi bi-clipboard-check"></i></span>
                    <div class="stat-meta"><p class="stat-label">Pending Approval</p><span class="stat-chip">BM / Cluster</span></div>
                    <div class="stat-value">{{ number_format($kpis['pending_approval'] ?? 0) }}</div>
                </a>
            </div>
            <div class="col-6 col-md">
                <a class="stat-tile tone-green {{ $tab === 'sanctioned' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', $tabQuery('sanctioned')) }}">
                    <span class="stat-icon"><i class="bi bi-check-lg"></i></span>
                    <div class="stat-meta"><p class="stat-label">Sanctioned</p><span class="stat-chip">Approved</span></div>
                    <div class="stat-value">{{ number_format($kpis['sanctioned']) }}</div>
                </a>
            </div>
            <div class="col-6 col-md">
                <a class="stat-tile tone-purple {{ $tab === 'disbursed' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', $tabQuery('disbursed')) }}">
                    <span class="stat-icon"><i class="bi bi-cash-coin"></i></span>
                    <div class="stat-meta"><p class="stat-label">Disbursed</p><span class="stat-chip">Completed</span></div>
                    <div class="stat-value">{{ number_format($kpis['disbursed']) }}</div>
                </a>
            </div>
            <div class="col-6 col-md">
                <a class="stat-tile tone-amber {{ $tab === 'pms_review' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', $tabQuery('pms_review')) }}">
                    <span class="stat-icon"><i class="bi bi-shield-check"></i></span>
                    <div class="stat-meta"><p class="stat-label">PMS Review</p><span class="stat-chip">Open / Approved / Rejected</span></div>
                    <div class="stat-value">{{ number_format($kpis['pms_review'] ?? 0) }}</div>
                </a>
            </div>
            <div class="col-6 col-md">
                <a class="stat-tile tone-red {{ $tab === 'rejected' ? 'is-active' : '' }}" href="{{ route('goal.cases.index', $tabQuery('rejected')) }}">
                    <span class="stat-icon"><i class="bi bi-x-lg"></i></span>
                    <div class="stat-meta"><p class="stat-label">Rejected</p><span class="stat-chip">Case / Reco</span></div>
                    <div class="stat-value">{{ number_format($kpis['rejected']) }}</div>
                </a>
            </div>
        @endif
    </div>

    <div class="lc-filter-card">
        @php $hideBranchFilter = !empty($hideBranchFilter); @endphp
        <form method="GET" action="{{ route('goal.cases.index') }}" class="filter-grid{{ $hideBranchFilter ? ' no-branch' : '' }}" id="lcFilterForm">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if($module !== '')
                <input type="hidden" name="module" value="{{ $module }}">
            @endif
            <input type="hidden" name="date_from" id="date_from" value="{{ request('date_from') }}">
            <input type="hidden" name="date_to" id="date_to" value="{{ request('date_to') }}">
            <div>
                <label for="lc_q">Search</label>
                <div class="lc-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" id="lc_q" class="form-control"
                           placeholder="Search by Case No. / Customer..." value="{{ request('q') }}">
                </div>
            </div>
            @unless($hideBranchFilter)
            <div>
                <label for="lc_branch">Branch</label>
                <select name="branch" id="lc_branch" class="form-select js-select2" data-search="false" data-placeholder="All Branches">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" @selected((string) request('branch') === (string) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endunless
            <div>
                <label for="lc_product">Product</label>
                <select name="product" id="lc_product" class="form-select js-select2" data-search="false" data-placeholder="All Products">
                    <option value="">All Products</option>
                    @foreach($products as $p)
                        <option value="{{ $p->product_name }}" @selected(request('product') === $p->product_name)>{{ $p->product_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lcDateRange">Date Range</label>
                <div class="lc-date">
                    <input type="text" id="lcDateRange" class="form-control" placeholder="Select Date Range" autocomplete="off" readonly>
                    <i class="bi bi-calendar3"></i>
                </div>
            </div>
            <div class="filter-actions">
                <button type="button" class="btn-reset" id="lcFilterReset" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                {{-- PMS Review / Accounts Review are review queues: no case creation there. --}}
                @if($canCreate && ! in_array($tab ?? '', ['pms_review', 'accounts_review'], true))
                    <button type="button" class="btn-create-sm" data-bs-toggle="modal" data-bs-target="#lcCreateSourceModal">
                        <i class="bi bi-plus-lg"></i> Create Case
                    </button>
                @endif
            </div>
        </form>
    </div>

    <div class="lc-folder">
    @unless($isModuleHub)
        @php
            $cardTabs = in_array($tab ?? '', ['pms_review', 'accounts_review'], true) ? [] : array_filter([
                'all' => $tabs['all'] ?? ['label' => 'All Cases', 'icon' => 'bi-layers', 'count' => $kpis['total'] ?? 0],
                'pending_approval' => ($showPendingReviewTab ?? false)
                    ? ($tabs['pending_approval'] ?? ['label' => 'Pending Review', 'icon' => 'bi-clipboard-check', 'count' => $kpis['pending_approval'] ?? 0])
                    : null,
                'rejected' => $tabs['rejected'] ?? ['label' => 'Rejected', 'icon' => 'bi-x-circle', 'count' => $kpis['rejected'] ?? 0],
                'closed' => $tabs['closed'] ?? ['label' => 'Closed / Lost', 'icon' => 'bi-slash-circle', 'count' => $kpis['closed'] ?? 0],
            ]);
            $cardTabActive = match ($tab ?? 'all') {
                'pending_approval' => 'pending_approval',
                'pms_review' => 'pms_review',
                'rejected' => 'rejected',
                'closed' => 'closed',
                'all' => 'all',
                default => null,
            };
        @endphp
        @if(in_array($tab ?? '', ['pms_review', 'accounts_review'], true))
            {{-- PMS / Accounts Review: Pending Review / Rejected, same folder tabs as Loan Cases. --}}
            @php
                $isAccountsReview = ($tab ?? '') === 'accounts_review';
                $reviewTab = $isAccountsReview ? 'accounts_review' : 'pms_review';
                $outcomeParam = $isAccountsReview ? 'accounts_outcome' : 'pms_outcome';
                $pmsTabActive = $isAccountsReview ? ($accountsOutcome ?? 'open') : ($pmsOutcome ?? 'open');
                $pmsTabs = [
                    'open' => ['label' => 'Pending Review', 'icon' => 'bi-clipboard-check', 'count' => $kpis[$isAccountsReview ? 'accounts_review' : 'pms_review'] ?? 0],
                    'rejected' => ['label' => 'Rejected', 'icon' => 'bi-x-circle', 'count' => $kpis[$isAccountsReview ? 'accounts_rejected' : 'pms_rejected'] ?? 0],
                ];
            @endphp
            <div class="lc-case-tabs" role="tablist" aria-label="{{ $isAccountsReview ? 'Accounts' : 'PMS' }} review views">
                @foreach($pmsTabs as $key => $meta)
                    <a href="{{ route('goal.cases.index', array_merge($tabQuery($reviewTab), [$outcomeParam => $key])) }}"
                       class="lc-case-tab {{ $key === 'rejected' ? 'is-rejected' : '' }} {{ $pmsTabActive === $key ? 'active' : '' }}"
                       role="tab"
                       aria-selected="{{ $pmsTabActive === $key ? 'true' : 'false' }}">
                        <i class="bi {{ $meta['icon'] }}" aria-hidden="true"></i>
                        <span class="lc-case-tab-label">{{ $meta['label'] }}</span>
                        <span class="count">{{ number_format((int) $meta['count']) }}</span>
                    </a>
                @endforeach
            </div>
        @else
        <div class="lc-case-tabs" role="tablist" aria-label="Case list views">
            @foreach($cardTabs as $key => $meta)
                <a href="{{ route('goal.cases.index', $tabQuery($key)) }}"
                   class="lc-case-tab {{ $key === 'rejected' ? 'is-rejected' : '' }} {{ $key === 'closed' ? 'is-closed' : '' }} {{ $cardTabActive === $key ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $cardTabActive === $key ? 'true' : 'false' }}">
                    <i class="bi {{ $meta['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                    <span class="lc-case-tab-label">{{ $meta['label'] ?? $key }}</span>
                    <span class="count">{{ number_format((int) ($meta['count'] ?? 0)) }}</span>
                </a>
            @endforeach
        </div>
        @endif
    @endunless

    <div class="table-card {{ $isModuleHub ? 'no-folder-tabs' : '' }}">
        <div class="table-card-head">
            <div class="table-head-left">
                <span class="section-icon"><i class="bi bi-table"></i></span>
                <div>
                    <h5>
                        @if($isModuleHub)
                            {{ ($moduleView['title'] ?? 'Module').' Queue' }}
                        @elseif(($tab ?? '') === 'pending_approval')
                            Pending Review
                        @elseif(($tab ?? '') === 'pms_review')
                            PMS Review
                        @elseif(($tab ?? '') === 'accounts_review')
                            Accounts Review
                        @elseif(($tab ?? '') === 'rejected')
                            Rejected
                        @elseif(($tab ?? '') === 'closed')
                            Closed / Lost
                        @else
                            Case List
                        @endif
                    </h5>
                    <p class="head-sub">
                        {{ number_format($cases->count()) }} case{{ $cases->count() === 1 ? '' : 's' }} in this view
                        @if($workspaceTab)
                            — open a case to work in <strong>{{ $moduleView['title'] ?? 'workspace' }}</strong>
                        @elseif(($tab ?? '') === 'pending_approval')
                            — recommendations awaiting BM or Cluster review
                        @elseif(($tab ?? '') === 'pms_review')
                            @if(($pmsOutcome ?? 'open') === 'approved')
                                — PMS verified (moved out of open cycle)
                            @elseif(($pmsOutcome ?? 'open') === 'rejected')
                                — PMS rejected
                            @else
                                — open PMS cycle only (verified cases leave this list)
                            @endif
                        @elseif(($tab ?? '') === 'accounts_review')
                            @if(($accountsOutcome ?? 'open') === 'rejected')
                                — payout request rejected by Accounts (BM to resubmit)
                            @else
                                — invoice, pay-in and payout in progress
                            @endif
                        @elseif(($tab ?? '') === 'rejected')
                            — case rejected or recommendation rejected
                        @endif
                    </p>
                </div>
            </div>
        </div>
        <div class="table-card-body">
            @php
                $lcActionCol = match (true) {
                    $workspaceTab === 'documents' => 9,
                    in_array($workspaceTab, ['lenders', 'queries', 'sanction', 'disbursement'], true) => 8,
                    default => 11,
                };
            @endphp
            <div class="lc-table-shell" data-action-col="{{ $lcActionCol }}">
            <div class="cases-table-wrap">
                <table class="table mb-0 align-middle lc-datatable" id="lcCasesTable" style="width:100%">
                    <thead>
                        <tr>
                            <th>Case No.</th>
                            <th>Customer</th>
                            <th>Product</th>
                            @if($workspaceTab === 'documents')
                                <th>Doc Progress</th>
                                <th>Verified</th>
                                <th>Pending</th>
                                <th>Missing</th>
                            @elseif(in_array($workspaceTab, ['lenders', 'queries'], true))
                                <th>Applications</th>
                                <th>Open Queries</th>
                                <th>Amount</th>
                            @elseif(in_array($workspaceTab, ['sanction', 'disbursement'], true))
                                <th>Sanction</th>
                                <th>Verified Disb.</th>
                                <th>Pending Disb.</th>
                            @else
                                <th>Lead Ref</th>
                                <th>Amount</th>
                                <th>Branch</th>
                                <th>Branch Manager</th>
                                <th>Assigned To</th>
                                <th>BM Reco</th>
                            @endif
                            <th>Case Status</th>
                            <th>Updated On</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($cases as $case)
                        @php
                            $reco = $bmReco($case);
                            $bmId = (int) ($caseBranchManagerIds[$case->id] ?? 0);
                            $bmUser = $bmId ? ($branchManagersById[$bmId] ?? null) : null;
                            $owner = $case->owner;
                            $mStats = $caseModuleStats[$case->id] ?? [];
                            $colspan = $isModuleHub ? 10 : 12;
                        @endphp
                        @php
                            $listStatus = $displayCaseStatus($case);
                            $rowSearch = strtolower(trim(implode(' ', array_filter([
                                $case->case_no,
                                $case->enteredCustomerName(),
                                $case->mobile,
                                $case->lead?->ref_no,
                            ]))));
                            $rowUpdated = optional($case->updated_at)->format('Y-m-d') ?: '';
                        @endphp
                        <tr data-branch="{{ (int) $case->goal_org_unit_id }}"
                            data-status="{{ $listStatus }}"
                            data-product="{{ $case->product }}"
                            data-updated="{{ $rowUpdated }}"
                            data-search="{{ $rowSearch }}">
                            <td data-label="Case No.">
                                <a class="case-link" href="{{ $caseWorkspaceUrl($case) }}">{{ $case->case_no }}</a>
                            </td>
                            <td data-label="Customer">
                                <div class="cust-cell">
                                    <span class="cust-avatar">{{ $initials($case->enteredCustomerName()) }}</span>
                                    <div>
                                        <div class="cust-name">{{ $case->enteredCustomerName() ?: '—' }}</div>
                                        @if($case->mobile)
                                            <div class="cust-mobile">{{ $case->mobile }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td data-label="Product">
                                @if($case->product)
                                    <span class="product-pill {{ $productClass($case->product) }}">
                                        <i class="bi {{ $productIcon($case->product) }}"></i>
                                        {{ $case->product }}
                                    </span>
                                @else
                                    <span class="muted-dash">—</span>
                                @endif
                            </td>
                            @if($workspaceTab === 'documents')
                                @php
                                    $docTone = ($mStats['missing'] ?? 0) > 0 || ($mStats['rejected'] ?? 0) > 0
                                        ? 'bad'
                                        : ((($mStats['pending'] ?? 0) > 0) ? 'warn' : (($mStats['total'] ?? 0) > 0 ? 'ok' : ''));
                                @endphp
                                <td data-label="Doc Progress">
                                    <span class="doc-progress {{ $docTone }}">{{ $mStats['label'] ?? 'No checklist' }}</span>
                                </td>
                                <td data-label="Verified">{{ number_format($mStats['verified'] ?? 0) }}</td>
                                <td data-label="Pending">{{ number_format($mStats['pending'] ?? 0) }}</td>
                                <td data-label="Missing">{{ number_format($mStats['missing'] ?? 0) }}</td>
                            @elseif(in_array($workspaceTab, ['lenders', 'queries'], true))
                                <td data-label="Applications">{{ number_format($mStats['applications'] ?? 0) }}</td>
                                <td data-label="Open Queries">{{ number_format($mStats['open_queries'] ?? 0) }}</td>
                                <td data-label="Amount" class="amount-cell">
                                    {{ $case->loan_amount !== null ? $fmtInr($case->loan_amount) : '—' }}
                                </td>
                            @elseif(in_array($workspaceTab, ['sanction', 'disbursement'], true))
                                <td data-label="Sanction" class="amount-cell">
                                    {{ isset($mStats['sanction_amount']) && $mStats['sanction_amount'] !== null
                                        ? $fmtInr($mStats['sanction_amount'])
                                        : '—' }}
                                </td>
                                <td data-label="Verified Disb." class="amount-cell">
                                    {{ $fmtInr($mStats['verified_disb'] ?? 0) }}
                                </td>
                                <td data-label="Pending Disb." class="amount-cell">
                                    {{ $fmtInr($mStats['pending_disb'] ?? 0) }}
                                </td>
                            @else
                                <td data-label="Lead Ref">
                                    @if($case->lead)
                                        <a class="lead-ref" href="{{ route('goal.leads.show', $case->lead) }}">{{ $case->lead->ref_no }}</a>
                                    @else
                                        <span class="muted-dash">—</span>
                                    @endif
                                </td>
                                <td data-label="Amount" class="amount-cell">
                                    {{ $case->loan_amount !== null ? $fmtInr($case->loan_amount) : '—' }}
                                </td>
                                <td data-label="Branch">
                                    <span class="branch-cell">
                                        <i class="bi bi-building"></i>
                                        {{ $case->orgUnit?->name ?? '—' }}
                                    </span>
                                </td>
                                <td data-label="Branch Manager">
                                    @if($bmUser)
                                        <div class="person-cell">
                                            <span class="p-name">{{ $bmUser->name }}</span>
                                            <span class="p-role">{{ $roleLabel($bmUser) }}</span>
                                        </div>
                                    @else
                                        <span class="muted-dash">—</span>
                                    @endif
                                </td>
                                <td data-label="Assigned To">
                                    @if($owner)
                                        <div class="person-cell">
                                            <span class="p-name">{{ $owner->name }}</span>
                                            <span class="p-role">{{ $roleLabel($owner) }}</span>
                                        </div>
                                    @else
                                        <span class="muted-dash">—</span>
                                    @endif
                                </td>
                                <td data-label="BM Reco" class="reco-cell">
                                    {{ $reco !== null ? $fmtInr($reco) : '—' }}
                                </td>
                            @endif
                            <td data-label="Case Status">
                                <span class="status-pill {{ $statusClass($listStatus) }}">{{ $statusLabel($listStatus) }}</span>
                            </td>
                            <td data-label="Updated On" data-order="{{ optional($case->updated_at)->timestamp ?? 0 }}">
                                <span class="updated-cell">
                                    <i class="bi bi-calendar3"></i>
                                    {{ optional($case->updated_at)->format('d M Y') ?? '—' }}
                                </span>
                            </td>
                            <td class="col-actions" data-label="Actions">
                                <div class="actions-cell">
                                    <a href="{{ $caseWorkspaceUrl($case) }}" class="action-btn" title="{{ $isModuleHub ? 'Open '.$moduleView['title'] : ((($tab ?? '') === 'pending_approval') ? 'Open Recommendation' : 'View workspace') }}">
                                        <i class="bi {{ $isModuleHub ? ($moduleView['icon'] ?? 'bi-eye') : ((($tab ?? '') === 'pending_approval') ? 'bi-clipboard-check' : 'bi-eye') }}"></i>
                                    </a>
                                    <div class="dropdown">
                                        <button type="button" class="action-btn more" data-bs-toggle="dropdown" aria-expanded="false" title="More">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="{{ $caseWorkspaceUrl($case) }}">
                                                    <i class="bi {{ (($tab ?? '') === 'pending_approval') ? 'bi-clipboard-check' : 'bi-folder2-open' }} me-2"></i>
                                                    {{ $isModuleHub ? 'Open '.$moduleView['title'] : ((($tab ?? '') === 'pending_approval') ? 'Open Recommendation' : 'Open workspace') }}
                                                </a>
                                            </li>
                                            @if($case->lead)
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('goal.leads.show', $case->lead) }}">
                                                        <i class="bi bi-person-lines-fill me-2"></i> Open lead
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                    </tbody>
                </table>
            </div>
            </div>{{-- /.lc-table-shell --}}

            @if($cases->isEmpty())
                <div class="empty-state">
                    <div class="illus"><i class="bi {{ ($tab ?? '') === 'pending_approval' ? 'bi-clipboard-check' : ((($tab ?? '') === 'rejected') ? 'bi-x-circle' : ($moduleView['icon'] ?? 'bi-briefcase')) }}"></i></div>
                    <div>
                        @if(($tab ?? '') === 'pending_approval')
                            No pending review cases.
                        @elseif(($tab ?? '') === 'rejected')
                            No rejected cases.
                        @elseif(($tab ?? '') === 'closed')
                            No closed / lost cases.
                        @else
                            No cases found.
                        @endif
                    </div>
                    <div class="small mt-1">
                        @if(($tab ?? '') === 'pending_approval')
                            Cases appear here after a recommendation is submitted for BM or Cluster review.
                        @elseif(($tab ?? '') === 'rejected')
                            Case rejections and recommendation rejections appear here.
                        @elseif(($tab ?? '') === 'closed')
                            Cases closed at any stage with a reason appear here.
                        @elseif(($tab ?? '') === 'pms_review')
                            Cases appear here once they are submitted for PMS verification.
                        @elseif(($tab ?? '') === 'accounts_review' && ($accountsOutcome ?? 'open') === 'rejected')
                            Cases appear here when Accounts rejects a BM payout request.
                        @elseif(($tab ?? '') === 'accounts_review')
                            Cases appear here once PMS verification is complete.
                        @else
                            Create a case from a lead, or open Create Case.
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
    </div>{{-- /.lc-folder --}}
</div>

@if($canCreate)
<div class="modal fade lc-create-modal" id="lcCreateSourceModal" tabindex="-1" aria-labelledby="lcCreateSourceTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('goal.cases.direct') }}" class="modal-content" id="lcCreateSourceForm" novalidate>
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="lcCreateSourceTitle">Create Case</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="lc-source-label" for="lcCaseSource">Source <span class="lc-req">*</span></label>
                <select name="case_source" id="lcCaseSource" class="form-select js-select2" required
                        data-search="true"
                        data-placeholder="Select source"
                        data-allow-clear="false"
                        data-dropdown-parent="#lcCreateSourceModal">
                    <option value="">Select source</option>
                    <option value="direct" @selected(old('case_source') === 'direct')>Direct Source</option>
                    <option value="connector" @selected(old('case_source') === 'connector')>Connector Source</option>
                    <option value="distributor" @selected(old('case_source') === 'distributor')>Distribution/Aggregator Source</option>
                </select>
                <div class="lc-field-error" id="lcCaseSourceError" @if(!$errors->has('case_source')) hidden @endif>{{ $errors->first('case_source') ?: 'Source is required.' }}</div>
                @if(!empty($createCaseNeedsBranch))
                    <label class="lc-source-label lc-branch-label" for="lcCaseBranch">Branch <span class="lc-req">*</span></label>
                    <select name="goal_org_unit_id" id="lcCaseBranch" class="form-select js-select2" required
                            data-search="true"
                            data-placeholder="Select branch"
                            data-allow-clear="false"
                            data-dropdown-parent="#lcCreateSourceModal">
                        <option value="">Select branch</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string) old('goal_org_unit_id') === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                    <div class="lc-field-error" id="lcCaseBranchError" @if(!$errors->has('goal_org_unit_id')) hidden @endif>{{ $errors->first('goal_org_unit_id') ?: 'Branch is required.' }}</div>
                @endif
                @php
                    $existingConnectors = [];
                    $seenConnKeys = [];
                    $connCases = \App\Models\GoalLoanCase::query()
                        ->whereNotNull('customer_details')
                        ->latest('id')
                        ->limit(500)
                        ->get(['customer_details']);
                    foreach ($connCases as $cc) {
                        $c = is_array(data_get($cc->customer_details, 'connector'))
                            ? data_get($cc->customer_details, 'connector')
                            : null;
                        if (! $c) continue;
                        $cName = trim((string) ($c['name'] ?? ''));
                        $cPhone = preg_replace('/\D+/', '', (string) ($c['phone'] ?? ''));
                        if ($cName === '' && $cPhone === '') continue;
                        $key = $cPhone !== '' ? 'p:'.$cPhone : 'n:'.strtolower($cName);
                        if (isset($seenConnKeys[$key])) continue;
                        $seenConnKeys[$key] = true;
                        $existingConnectors[] = [
                            'name' => $cName,
                            'phone' => $cPhone,
                            'email' => trim((string) ($c['email'] ?? '')),
                            'bank_name' => trim((string) ($c['bank_name'] ?? '')),
                            'account_number' => trim((string) ($c['account_number'] ?? '')),
                            'ifsc' => strtoupper(trim((string) ($c['ifsc'] ?? ''))),
                            'bank_branch' => trim((string) ($c['bank_branch'] ?? '')),
                        ];
                    }
                @endphp
                <style>
                    .lc-conn-wrap{position:relative}
                    .lc-conn-suggest{
                        position:absolute;left:0;right:0;top:100%;z-index:1060;
                        background:#fff;border:1px solid #cbd5e1;border-radius:10px;
                        box-shadow:0 10px 25px rgba(15,23,42,.12);margin-top:4px;
                        max-height:210px;overflow-y:auto;display:none;
                    }
                    .lc-conn-suggest.is-open{display:block}
                    .lc-conn-item{
                        padding:8px 12px;cursor:pointer;border-bottom:1px solid #f1f5f9;
                        display:flex;align-items:center;justify-content:space-between;gap:8px;
                    }
                    .lc-conn-item:last-child{border-bottom:0}
                    .lc-conn-item:hover{background:#f0fdf4}
                    .lc-conn-item-name{font-weight:700;font-size:.82rem;color:#0f172a}
                    .lc-conn-item-meta{font-size:.73rem;color:#64748b}
                    .lc-conn-item-bank{font-size:.72rem;font-weight:600;color:#059669;background:#dcfce7;padding:2px 8px;border-radius:999px;white-space:nowrap}
                </style>
                <div class="lc-connector-fields {{ old('case_source') === 'connector' ? 'is-open' : '' }}" id="lcConnectorFields">
                    <label class="lc-source-label lc-connector-label">Connector details</label>
                    <div class="lc-connector-grid">
                        <div class="lc-span-2 lc-conn-wrap">
                            <label class="lc-field-label" for="lcConnectorPhone">Phone no <span class="lc-req">*</span> <span style="font-weight:400;color:#64748b;font-size:.72rem;">(Search existing or add new)</span></label>
                            <input type="text" name="connector_phone" id="lcConnectorPhone" class="lc-text-input" inputmode="numeric" maxlength="10" value="{{ old('connector_phone') }}" autocomplete="off" placeholder="Enter phone number to search existing connector...">
                            <div class="lc-conn-suggest" id="lcConnectorSuggestPhone"></div>
                            <div class="lc-field-error" id="lcConnectorPhoneError" @if(!$errors->has('connector_phone')) hidden @endif>{{ $errors->first('connector_phone') ?: 'Phone number is required.' }}</div>
                        </div>
                        <div class="lc-conn-wrap">
                            <label class="lc-field-label" for="lcConnectorName">Name <span class="lc-req">*</span></label>
                            <input type="text" name="connector_name" id="lcConnectorName" class="lc-text-input" maxlength="150" value="{{ old('connector_name') }}" autocomplete="off" placeholder="Connector name">
                            <div class="lc-conn-suggest" id="lcConnectorSuggestName"></div>
                            <div class="lc-field-error" id="lcConnectorNameError" @if(!$errors->has('connector_name')) hidden @endif>{{ $errors->first('connector_name') ?: 'Name is required.' }}</div>
                        </div>
                        <div>
                            <label class="lc-field-label" for="lcConnectorEmail">Email</label>
                            <input type="email" name="connector_email" id="lcConnectorEmail" class="lc-text-input" maxlength="150" value="{{ old('connector_email') }}" autocomplete="off" placeholder="Optional email">
                            <div class="lc-field-error" id="lcConnectorEmailError" @if(!$errors->has('connector_email')) hidden @endif>{{ $errors->first('connector_email') ?: 'Enter a valid email.' }}</div>
                        </div>
                    </div>
                    <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const connectors = @json($existingConnectors);
                        const phoneEl = document.getElementById('lcConnectorPhone');
                        const nameEl = document.getElementById('lcConnectorName');
                        const emailEl = document.getElementById('lcConnectorEmail');
                        const bankEl = document.getElementById('lcConnectorBank');
                        const accEl = document.getElementById('lcConnectorAccount');
                        const ifscEl = document.getElementById('lcConnectorIfsc');
                        const branchEl = document.getElementById('lcConnectorBankBranch');
                        const phoneBox = document.getElementById('lcConnectorSuggestPhone');
                        const nameBox = document.getElementById('lcConnectorSuggestName');

                        function hideAll() {
                            if (phoneBox) phoneBox.classList.remove('is-open');
                            if (nameBox) nameBox.classList.remove('is-open');
                        }
                        function fillConnector(c) {
                            if (phoneEl) phoneEl.value = c.phone || '';
                            if (nameEl) nameEl.value = c.name || '';
                            if (emailEl) emailEl.value = c.email || '';
                            if (bankEl) bankEl.value = c.bank_name || '';
                            if (accEl) accEl.value = c.account_number || '';
                            if (ifscEl) ifscEl.value = c.ifsc || '';
                            if (branchEl) branchEl.value = c.bank_branch || '';
                            hideAll();
                        }
                        function renderMatches(box, query, mode) {
                            if (!box) return;
                            const q = String(query || '').trim().toLowerCase();
                            if (!q) { box.classList.remove('is-open'); box.innerHTML = ''; return; }
                            const matches = connectors.filter(function (c) {
                                const p = String(c.phone || '').toLowerCase();
                                const n = String(c.name || '').toLowerCase();
                                return mode === 'phone' ? p.includes(q) : (n.includes(q) || p.includes(q));
                            }).slice(0, 8);
                            if (!matches.length) { box.classList.remove('is-open'); box.innerHTML = ''; return; }
                            box.innerHTML = '';
                            matches.forEach(function (c) {
                                const row = document.createElement('div');
                                row.className = 'lc-conn-item';
                                row.innerHTML = '<div><div class="lc-conn-item-name">' + (c.name || '—') + '</div><div class="lc-conn-item-meta">' + (c.phone || '—') + (c.email ? ' · ' + c.email : '') + '</div></div>'
                                    + (c.bank_name ? '<span class="lc-conn-item-bank">' + c.bank_name + '</span>' : '');
                                row.addEventListener('mousedown', function (e) {
                                    e.preventDefault();
                                    fillConnector(c);
                                });
                                box.appendChild(row);
                            });
                            box.classList.add('is-open');
                        }
                        if (phoneEl) {
                            phoneEl.addEventListener('input', function () { renderMatches(phoneBox, phoneEl.value, 'phone'); });
                            phoneEl.addEventListener('focus', function () { if (phoneEl.value.trim()) renderMatches(phoneBox, phoneEl.value, 'phone'); });
                        }
                        if (nameEl) {
                            nameEl.addEventListener('input', function () { renderMatches(nameBox, nameEl.value, 'name'); });
                            nameEl.addEventListener('focus', function () { if (nameEl.value.trim()) renderMatches(nameBox, nameEl.value, 'name'); });
                        }
                        document.addEventListener('click', function (e) {
                            if (!e.target.closest('.lc-conn-wrap')) hideAll();
                        });
                    });
                    </script>
                    <div class="lc-bank-head">Bank details</div>
                    <div class="lc-connector-grid">
                        <div>
                            <label class="lc-field-label" for="lcConnectorBank">Bank name <span class="lc-req">*</span></label>
                            <input type="text" name="connector_bank_name" id="lcConnectorBank" class="lc-text-input" maxlength="150" value="{{ old('connector_bank_name') }}" autocomplete="off">
                            <div class="lc-field-error" id="lcConnectorBankError" @if(!$errors->has('connector_bank_name')) hidden @endif>{{ $errors->first('connector_bank_name') ?: 'Bank name is required.' }}</div>
                        </div>
                        <div>
                            <label class="lc-field-label" for="lcConnectorAccount">Account number <span class="lc-req">*</span></label>
                            <input type="text" name="connector_account_number" id="lcConnectorAccount" class="lc-text-input" inputmode="numeric" maxlength="18" value="{{ old('connector_account_number') }}" autocomplete="off">
                            <div class="lc-field-error" id="lcConnectorAccountError" @if(!$errors->has('connector_account_number')) hidden @endif>{{ $errors->first('connector_account_number') ?: 'Account number is required.' }}</div>
                        </div>
                        <div>
                            <label class="lc-field-label" for="lcConnectorIfsc">IFSC <span class="lc-req">*</span></label>
                            <input type="text" name="connector_ifsc" id="lcConnectorIfsc" class="lc-text-input text-uppercase" maxlength="11" value="{{ old('connector_ifsc') }}" autocomplete="off" placeholder="SBIN0001234">
                            <div class="lc-field-error" id="lcConnectorIfscError" @if(!$errors->has('connector_ifsc')) hidden @endif>{{ $errors->first('connector_ifsc') ?: 'IFSC is required.' }}</div>
                        </div>
                        <div>
                            <label class="lc-field-label" for="lcConnectorBankBranch">Branch</label>
                            <input type="text" name="connector_bank_branch" id="lcConnectorBankBranch" class="lc-text-input" maxlength="150" value="{{ old('connector_bank_branch') }}" autocomplete="off">
                        </div>
                    </div>
                </div>
                <p class="lc-source-hint" id="lcSourceHint">Select a source to create the case number and open the Customer tab.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-lc-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-lc-continue" id="lcCreateSourceContinue">Continue</button>
            </div>
        </form>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
(function ($) {
    if (!$ || !$.fn.DataTable) return;

    var form = document.getElementById('lcFilterForm');
    var $form = form ? $(form) : null;
    var $table = $('#lcCasesTable');
    var hasRows = $table.length && $table.find('tbody tr[data-search]').length;
    var dt = null;
    var datePicker = null;
    var searchTimer = null;

    var qEl = document.getElementById('lc_q');
    var branchEl = document.getElementById('lc_branch');
    var statusEl = null; // Case Status filter removed
    var productEl = document.getElementById('lc_product');
    var fromEl = document.getElementById('date_from');
    var toEl = document.getElementById('date_to');
    var rangeEl = document.getElementById('lcDateRange');
    var resetBtn = document.getElementById('lcFilterReset');

    function filterState() {
        return {
            q: String((qEl && qEl.value) || '').trim().toLowerCase(),
            branch: String((branchEl && branchEl.value) || '').trim(),
            status: String((statusEl && statusEl.value) || '').trim(),
            product: String((productEl && productEl.value) || '').trim(),
            from: String((fromEl && fromEl.value) || '').trim(),
            to: String((toEl && toEl.value) || '').trim()
        };
    }

    function statusMatches(rowStatus, selected) {
        if (!selected) return true;
        if (selected === 'Rejected' || selected === 'Reco Rejected') {
            return /reject/i.test(rowStatus) && !/^PMS Rejected$/i.test(rowStatus);
        }
        return rowStatus === selected;
    }

    if (!window.__lcCasesFilterHooked) {
        window.__lcCasesFilterHooked = true;
        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            if (!settings.nTable || settings.nTable.id !== 'lcCasesTable') return true;
            var row = settings.aoData[dataIndex] && settings.aoData[dataIndex].nTr;
            if (!row) return true;

            var f = filterState();
            var searchBlob = String(row.getAttribute('data-search') || '').toLowerCase();
            var branch = String(row.getAttribute('data-branch') || '');
            var status = String(row.getAttribute('data-status') || '');
            var product = String(row.getAttribute('data-product') || '');
            var updated = String(row.getAttribute('data-updated') || '');

            if (f.q && searchBlob.indexOf(f.q) === -1) return false;
            if (f.branch && branch !== f.branch) return false;
            if (!statusMatches(status, f.status)) return false;
            if (f.product && product !== f.product) return false;
            if (f.from && (!updated || updated < f.from)) return false;
            if (f.to && (!updated || updated > f.to)) return false;
            return true;
        });
    }

    function applyLiveFilters() {
        if (dt) {
            dt.draw();
            return;
        }
        // No DataTable (empty list) — toggle rows manually
        if (!$table.length) return;
        var f = filterState();
        $table.find('tbody tr[data-search]').each(function () {
            var row = this;
            var searchBlob = String(row.getAttribute('data-search') || '').toLowerCase();
            var branch = String(row.getAttribute('data-branch') || '');
            var status = String(row.getAttribute('data-status') || '');
            var product = String(row.getAttribute('data-product') || '');
            var updated = String(row.getAttribute('data-updated') || '');
            var show = true;
            if (f.q && searchBlob.indexOf(f.q) === -1) show = false;
            if (show && f.branch && branch !== f.branch) show = false;
            if (show && !statusMatches(status, f.status)) show = false;
            if (show && f.product && product !== f.product) show = false;
            if (show && f.from && (!updated || updated < f.from)) show = false;
            if (show && f.to && (!updated || updated > f.to)) show = false;
            row.style.display = show ? '' : 'none';
        });
    }

    if (hasRows) {
        var shell = document.querySelector('.lc-table-shell');
        var actionCol = shell ? parseInt(shell.getAttribute('data-action-col') || '11', 10) : 11;
        if (!isFinite(actionCol) || actionCol < 0) actionCol = 11;

        dt = $table.DataTable({
            paging: true,
            pageLength: {{ (int) ($perPage ?? 25) }},
            lengthChange: true,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            info: true,
            ordering: true,
            autoWidth: false,
            pagingType: 'simple_numbers',
            order: [[actionCol - 1, 'desc']],
            columnDefs: [
                { orderable: false, targets: [actionCol] }
            ],
            dom: 't<"lc-dt-foot"i<"lc-dt-right"lp>>',
            language: {
                emptyTable: 'No cases found.',
                zeroRecords: 'No matching cases.',
                info: 'Showing _START_–_END_ of _TOTAL_',
                infoEmpty: 'Showing 0 entries',
                infoFiltered: '(filtered from _MAX_ total)',
                lengthMenu: 'Rows per page _MENU_',
                paginate: {
                    previous: '<i class="bi bi-chevron-left" aria-hidden="true"></i>',
                    next: '<i class="bi bi-chevron-right" aria-hidden="true"></i>'
                }
            },
            initComplete: function () {
                var $wrap = $(this.api().table().container());
                var $shell = $wrap.closest('.lc-table-shell');
                var $foot = $wrap.find('.lc-dt-foot');
                if ($shell.length && $foot.length) {
                    $shell.append($foot);
                }
            }
        });
    }

    if ($form) {
        $form.on('submit', function (e) {
            e.preventDefault();
            applyLiveFilters();
        });

        $form.on('change', 'select', function () {
            applyLiveFilters();
        });
        $form.on('select2:select select2:clear', 'select', function () {
            applyLiveFilters();
        });
    }

    if (qEl) {
        qEl.addEventListener('input', function () {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(applyLiveFilters, 280);
        });
        qEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                window.clearTimeout(searchTimer);
                applyLiveFilters();
            }
        });
    }

    if (rangeEl && window.flatpickr) {
        var defaultDates = [];
        if (fromEl && fromEl.value) defaultDates.push(fromEl.value);
        if (toEl && toEl.value) defaultDates.push(toEl.value);
        datePicker = flatpickr(rangeEl, {
            mode: 'range',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd-m-Y',
            allowInput: false,
            defaultDate: defaultDates.length ? defaultDates : null,
            onClose: function (selectedDates) {
                if (!fromEl || !toEl) return;
                var prevFrom = fromEl.value || '';
                var prevTo = toEl.value || '';
                var nextFrom = '';
                var nextTo = '';

                if (selectedDates.length === 1) {
                    nextFrom = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                    nextTo = nextFrom;
                } else if (selectedDates.length >= 2) {
                    nextFrom = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                    nextTo = flatpickr.formatDate(selectedDates[1], 'Y-m-d');
                }

                if (nextFrom === prevFrom && nextTo === prevTo) return;

                fromEl.value = nextFrom;
                toEl.value = nextTo;
                applyLiveFilters();
            },
            onChange: function (selectedDates) {
                if (!fromEl || !toEl) return;
                if (selectedDates.length === 0) {
                    fromEl.value = '';
                    toEl.value = '';
                    applyLiveFilters();
                }
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (qEl) qEl.value = '';
            if (fromEl) fromEl.value = '';
            if (toEl) toEl.value = '';
            if (branchEl) $(branchEl).val('').trigger('change');
            if (statusEl) $(statusEl).val('').trigger('change');
            if (productEl) $(productEl).val('').trigger('change');
            if (datePicker) datePicker.clear();
            applyLiveFilters();
        });
    }

    applyLiveFilters();
})(window.jQuery);
</script>
<script>
(function ($) {
    var form = document.getElementById('lcCreateSourceForm');
    var source = document.getElementById('lcCaseSource');
    var branch = document.getElementById('lcCaseBranch');
    var sourceError = document.getElementById('lcCaseSourceError');
    var branchError = document.getElementById('lcCaseBranchError');
    var continueBtn = document.getElementById('lcCreateSourceContinue');
    var modal = document.getElementById('lcCreateSourceModal');
    var connectorFields = document.getElementById('lcConnectorFields');
    var sourceHint = document.getElementById('lcSourceHint');
    var connectorInputs = {
        name: document.getElementById('lcConnectorName'),
        email: document.getElementById('lcConnectorEmail'),
        phone: document.getElementById('lcConnectorPhone'),
        bank: document.getElementById('lcConnectorBank'),
        account: document.getElementById('lcConnectorAccount'),
        ifsc: document.getElementById('lcConnectorIfsc')
    };
    var connectorErrors = {
        name: document.getElementById('lcConnectorNameError'),
        email: document.getElementById('lcConnectorEmailError'),
        phone: document.getElementById('lcConnectorPhoneError'),
        bank: document.getElementById('lcConnectorBankError'),
        account: document.getElementById('lcConnectorAccountError'),
        ifsc: document.getElementById('lcConnectorIfscError')
    };
    if (!form || !source || !continueBtn) return;

    function connectorSelected() {
        return source.value === 'connector';
    }

    function syncConnectorFields() {
        var open = connectorSelected();
        if (connectorFields) connectorFields.classList.toggle('is-open', open);
        if (modal) modal.classList.toggle('has-connector', open);
        Object.keys(connectorInputs).forEach(function (key) {
            if (connectorInputs[key]) connectorInputs[key].disabled = !open;
        });
        var branchInput = document.getElementById('lcConnectorBankBranch');
        if (branchInput) branchInput.disabled = !open;
        if (sourceHint) {
            sourceHint.textContent = open
                ? 'Connector Source saves the connector details and opens the Customer tab.'
                : 'Direct Source creates the case number and opens the Customer tab.';
            if (source.value === 'distributor') {
                sourceHint.textContent = 'Distribution/Aggregator Source creates the case number and opens the Customer tab.';
            }
            if (!source.value) {
                sourceHint.textContent = 'Select a source to create the case number and open the Customer tab.';
            }
        }
    }

    function connectorMessage(key) {
        var value = connectorInputs[key] ? String(connectorInputs[key].value || '').trim() : '';
        if (key === 'name') return value ? '' : 'Name is required.';
        if (key === 'email') {
            if (!value) return '';
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) ? '' : 'Enter a valid email.';
        }
        if (key === 'phone') {
            if (!value) return 'Phone number is required.';
            return /^\d{10}$/.test(value) ? '' : 'Phone number must be exactly 10 digits.';
        }
        if (key === 'bank') return value ? '' : 'Bank name is required.';
        if (key === 'account') {
            if (!value) return 'Account number is required.';
            return /^\d{9,18}$/.test(value) ? '' : 'Account number must be 9 to 18 digits.';
        }
        if (key === 'ifsc') {
            if (!value) return 'IFSC is required.';
            return /^[A-Za-z]{4}0[A-Za-z0-9]{6}$/.test(value) ? '' : 'Enter a valid IFSC.';
        }
        return '';
    }

    function clearConnectorErrors() {
        Object.keys(connectorInputs).forEach(function (key) {
            setFieldError(connectorInputs[key], connectorErrors[key], false);
            if (connectorErrors[key]) connectorErrors[key].hidden = true;
        });
    }

    function validateConnector(showAll) {
        if (!connectorSelected()) {
            clearConnectorErrors();
            return true;
        }
        var ok = true;
        Object.keys(connectorInputs).forEach(function (key) {
            var message = connectorMessage(key);
            if (message) ok = false;
            if (showAll || message === '' || (connectorErrors[key] && !connectorErrors[key].hidden)) {
                if (connectorErrors[key]) {
                    connectorErrors[key].textContent = message || connectorErrors[key].textContent;
                    connectorErrors[key].hidden = !message;
                }
                markInvalid(connectorInputs[key], !!message);
            }
        });
        return ok;
    }

    function markInvalid(el, invalid) {
        if (!el) return;
        var box = el.nextElementSibling;
        var selection = box && box.classList.contains('select2-container')
            ? box.querySelector('.select2-selection')
            : null;
        if (selection) selection.classList.toggle('is-invalid', invalid);
        el.classList.toggle('is-invalid', invalid);
    }

    function setFieldError(el, errorEl, invalid) {
        if (errorEl) errorEl.hidden = !invalid;
        markInvalid(el, invalid);
    }

    function syncFieldErrors() {
        if (source.value) setFieldError(source, sourceError, false);
        if (branch && branch.value) setFieldError(branch, branchError, false);
        syncConnectorFields();
        if (connectorSelected()) validateConnector(false);
    }

    function validateForm() {
        var sourceMissing = !source.value;
        var branchMissing = !!branch && !branch.value;
        setFieldError(source, sourceError, sourceMissing);
        setFieldError(branch, branchError, branchMissing);
        var connectorOk = validateConnector(true);
        return !sourceMissing && !branchMissing && connectorOk;
    }

    function bindSelect(el, placeholder) {
        if (!$ || !el || !modal) return;
        var $el = $(el);
        if ($el.hasClass('select2-hidden-accessible')) {
            try { $el.select2('destroy'); } catch (e) {}
        }
        if (window.IsarvaSelect2) {
            window.IsarvaSelect2.initOne(el, modal);
        }
        $el.off('select2:select.selectCase select2:clear.selectCase select2:open.selectCase')
            .on('select2:select.selectCase select2:clear.selectCase', syncFieldErrors)
            .on('select2:open.selectCase', function () {
                var field = modal.querySelector('.select2-container--open .select2-search__field');
                if (field) field.setAttribute('placeholder', placeholder);
            });
    }

    source.addEventListener('change', syncFieldErrors);
    if (branch) branch.addEventListener('change', syncFieldErrors);
    Object.keys(connectorInputs).forEach(function (key) {
        var input = connectorInputs[key];
        if (!input) return;
        input.addEventListener('input', function () {
            if (key === 'phone' || key === 'account') {
                input.value = input.value.replace(/\D+/g, '').slice(0, key === 'phone' ? 10 : 18);
            }
            if (key === 'ifsc') input.value = input.value.toUpperCase().replace(/\s+/g, '').slice(0, 11);
            if (connectorErrors[key] && !connectorErrors[key].hidden) validateConnector(false);
        });
    });
    syncConnectorFields();
    form.addEventListener('submit', function (e) {
        if (!validateForm()) e.preventDefault();
    });
    if ($) {
        $(source).on('select2:select select2:clear', syncFieldErrors);
        if (branch) $(branch).on('select2:select select2:clear', syncFieldErrors);
        if (modal) {
            $(modal).on('shown.bs.modal', function () {
                bindSelect(source, 'Search source');
                bindSelect(branch, 'Search branch');
                syncFieldErrors();
            });
            $(modal).on('hidden.bs.modal', function () {
                setFieldError(source, sourceError, false);
                setFieldError(branch, branchError, false);
                clearConnectorErrors();
                syncConnectorFields();
            });
        }
    }
    if ((sourceError && !sourceError.hidden) || (branchError && !branchError.hidden)) {
        markInvalid(source, sourceError && !sourceError.hidden);
        markInvalid(branch, branchError && !branchError.hidden);
    }

    if (modal && window.bootstrap && {{ $errors->hasAny(['case_source', 'goal_org_unit_id', 'connector_name', 'connector_email', 'connector_phone', 'connector_bank_name', 'connector_account_number', 'connector_ifsc', 'connector_bank_branch']) ? 'true' : 'false' }}) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
})(window.jQuery);
</script>
@endpush
