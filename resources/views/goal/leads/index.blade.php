@extends('layouts.app')

@push('styles')
<style>
.ll-page{color:#1e293b}
.ll-page .page-hero{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;
    gap:1rem;margin-bottom:1.2rem;
}
.ll-page .page-hero-left{display:flex;align-items:center;gap:14px;min-width:0}
.ll-page .page-hero-icon{
    width:52px;height:52px;border-radius:16px;flex-shrink:0;
    background:linear-gradient(145deg,var(--theme-primary) 0%,var(--theme-primary-hover) 55%,var(--theme-accent) 100%);
    color:#fff;display:inline-flex;align-items:center;justify-content:center;
    font-size:1.35rem;box-shadow:0 12px 24px var(--theme-primary-ring);
}
.ll-page .page-title{font-size:1.55rem;font-weight:800;color:#0f172a;margin:0;line-height:1.2;letter-spacing:-.02em}
.ll-page .page-sub{color:#64748b;font-size:.9rem;margin-top:4px;line-height:1.4}
.ll-page .btn-create{
    background:linear-gradient(90deg,var(--theme-primary),var(--theme-primary-hover));
    color:#fff;border:none;border-radius:12px;
    height:42px;padding:0 1.15rem;font-weight:700;font-size:.9rem;
    display:inline-flex;align-items:center;gap:.45rem;
    box-shadow:0 10px 20px var(--theme-primary-ring);transition:transform .15s,filter .15s;
}
.ll-page .btn-create:hover{filter:brightness(1.05);color:#fff;transform:translateY(-1px)}

.ll-page .filter-card,
.ll-page .table-card{
    background:#fff;border:1px solid #e8edf5;border-radius:18px;
    box-shadow:0 10px 28px rgba(148,163,184,.14);
}
.ll-page .filter-card{padding:1.05rem 1.2rem;margin-bottom:1.15rem}
.ll-page .filter-grid{
    display:grid;
    grid-template-columns:minmax(200px,1.6fr) repeat(3,minmax(140px,1fr)) auto;
    gap:12px;align-items:end;
}
.ll-page .filter-grid label{
    display:block;font-size:.72rem;font-weight:700;color:#64748b;
    margin:0 0 6px;text-transform:uppercase;letter-spacing:.04em;
}
.ll-page .filter-grid .form-control,
.ll-page .filter-grid .form-select{
    min-height:38px;height:38px;border-radius:10px;border:1px solid #d1d5db;font-size:.9rem;background:#fff;
}
.ll-page .filter-grid .form-control:focus,
.ll-page .filter-grid .form-select:focus{
    border-color:var(--theme-300);box-shadow:0 0 0 3px var(--theme-primary-ring);
}
.ll-page .filter-grid .select2-container{width:100%!important}
.ll-page .filter-grid .select2-container--default .select2-selection--single{
    height:38px!important;min-height:38px!important;border:1px solid #d1d5db!important;
    border-radius:10px!important;background:#fff!important;
}
.ll-page .filter-grid .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:36px!important;padding-left:.75rem!important;font-size:.9rem!important;color:#0f172a!important;
}
.ll-page .filter-card,.ll-page .filter-grid{overflow:visible!important;position:relative;z-index:5}
.ll-page .kpi-row{position:relative;z-index:1}
.ll-page .filter-actions{display:flex;align-items:end;gap:8px}
.ll-page .btn-apply{
    height:38px;border-radius:10px;border:none;background:var(--theme-primary);color:#fff;
    padding:0 16px;font-weight:700;font-size:.85rem;
    display:inline-flex;align-items:center;gap:6px;box-shadow:0 6px 14px var(--theme-primary-ring);
}
.ll-page .btn-apply:hover{background:var(--theme-primary-hover);color:#fff}
.ll-page .btn-reset{
    height:38px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;color:#475569;
    padding:0 14px;font-weight:600;font-size:.85rem;text-decoration:none;
    display:inline-flex;align-items:center;gap:6px;
}
.ll-page .btn-reset:hover{background:#f8fafc;color:#0f172a}

/* Loan Leads compact KPI strip */
.ll-page .kpi-row{margin-bottom:.85rem}
.ll-page .stat-tile{
    --tile-ink:var(--theme-primary-hover);--tile-soft:var(--theme-100);--tile-fill:#fff;--tile-ring:var(--theme-primary-ring);
    position:relative;overflow:hidden;height:100%;min-height:0;
    border:1px solid var(--theme-card-border, #E2E8F0);border-radius:12px;padding:.7rem .85rem;
    background:var(--tile-fill);
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 6px 14px rgba(148,163,184,.10);
    display:flex;flex-direction:row;align-items:center;gap:.75rem;
    transition:border-color .15s ease,box-shadow .15s ease;
}
.ll-page .stat-tile:hover{border-color:var(--tile-soft);box-shadow:0 4px 14px var(--tile-ring)}
.ll-page .stat-tile.tone-blue{--tile-ink:var(--theme-primary-hover);--tile-soft:var(--theme-200);--tile-fill:#fff;--tile-ring:var(--theme-primary-ring);border-left:3px solid var(--theme-primary)}
.ll-page .stat-tile.tone-green{--tile-ink:#15803d;--tile-soft:#bbf7d0;--tile-fill:#fff;--tile-ring:rgba(22,163,74,.12);border-left:3px solid #16a34a}
.ll-page .stat-tile.tone-orange{--tile-ink:#c2410c;--tile-soft:#fdba74;--tile-fill:#fff;--tile-ring:rgba(234,88,12,.12);border-left:3px solid #ea580c}
.ll-page .stat-tile.tone-purple{--tile-ink:#6d28d9;--tile-soft:#c4b5fd;--tile-fill:#fff;--tile-ring:rgba(124,58,237,.12);border-left:3px solid #7c3aed}
.ll-page .stat-tile::before,
.ll-page .stat-tile::after{content:none}
.ll-page .stat-icon{
    width:34px;height:34px;border-radius:10px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:color-mix(in srgb, var(--tile-soft) 55%, #fff);color:var(--tile-ink);font-size:.95rem;
}
.ll-page .stat-top{display:contents}
.ll-page .stat-body{display:contents}
.ll-page .stat-meta{min-width:0;flex:1 1 auto}
.ll-page .stat-label{margin:0;font-size:.72rem;font-weight:700;color:#64748b;letter-spacing:.02em;text-transform:uppercase}
.ll-page .stat-chip{
    display:block;margin-top:2px;padding:0;border-radius:0;background:transparent;
    color:#94a3b8;font-size:.68rem;font-weight:500;line-height:1.25;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
}
.ll-page .stat-value{margin:0 0 0 auto;font-size:1.35rem;font-weight:800;color:#0f172a;line-height:1;letter-spacing:-.02em;flex-shrink:0}

.ll-page .table-card-head{
    display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;
    gap:.65rem;padding:.85rem 1.15rem;border-bottom:1px solid #eef2f7;
    background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);
}
.ll-page .table-head-left{display:flex;align-items:flex-start;gap:12px;min-width:0}
.ll-page .table-card-head h5{margin:0;font-size:1.08rem;font-weight:800;color:#0f172a}
.ll-page .section-icon{
    width:42px;height:42px;border-radius:12px;flex-shrink:0;
    background:linear-gradient(145deg,var(--theme-100),var(--theme-200));color:var(--theme-primary-hover);
    display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;
}
.ll-page .head-sub{margin:4px 0 0;font-size:.82rem;color:#64748b}
.ll-page .table-card-body{padding:0}
.ll-page .leads-table-wrap{
    border:0;border-radius:0;overflow-x:auto;
    -webkit-overflow-scrolling:touch;background:#fff;
}
.ll-page .leads-table-wrap table{min-width:1180px;width:100%;margin:0}
.ll-page table thead th{
    font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;
    color:#64748b;font-weight:700;background:#f8fafc;
    border-bottom:1px solid #e2e8f0;white-space:nowrap;padding:.75rem .85rem;
}
.ll-page table tbody td{
    vertical-align:middle;font-size:.875rem;color:#334155;
    border-color:#f1f5f9;padding:.85rem .85rem;white-space:nowrap;
}
.ll-page table tbody tr{transition:background .15s}
.ll-page table tbody tr:hover{background:#f8fafc}
.ll-page .ref-cell{font-weight:800;color:#0f172a;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.8rem}
.ll-page .ref-sub{font-size:.72rem;color:#94a3b8;margin-top:3px;font-weight:500}
.ll-page .cust-cell{display:flex;align-items:center;gap:10px;min-width:0}
.ll-page .cust-avatar{
    width:36px;height:36px;border-radius:11px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:linear-gradient(145deg,var(--theme-100),var(--theme-200));
    color:var(--theme-primary-hover);font-weight:800;font-size:.78rem;
}
.ll-page .cust-name{font-weight:700;color:#0f172a;line-height:1.25}
.ll-page .cust-mobile{
    display:inline-flex;align-items:center;gap:5px;
    font-size:.78rem;color:#64748b;margin-top:2px;
}
.ll-page .cust-mobile i{font-size:.72rem;color:#94a3b8;flex-shrink:0;line-height:1}
.ll-page .amount-cell{font-weight:700;color:#0f172a;font-variant-numeric:tabular-nums}
.ll-page .amount-cell .muted{color:#94a3b8;font-weight:500}
.ll-page .meta-stack{display:flex;flex-direction:column;gap:6px;min-width:0;align-items:flex-start}
.ll-page .meta-name{font-weight:650;color:#334155;font-size:.84rem;line-height:1.25}
.ll-page .meta-sub{
    font-size:.72rem;color:#64748b;line-height:1.35;font-weight:500;
    white-space:normal;max-width:160px;
}
.ll-page .role-chip,
.ll-page .created-by{
    display:inline-flex;align-items:center;gap:5px;
    padding:3px 8px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;
    color:#64748b;font-size:.7rem;font-weight:600;line-height:1.3;max-width:170px;
}
.ll-page .role-chip i,
.ll-page .created-by i{color:#64748b;font-size:.72rem;flex-shrink:0;line-height:1}
.ll-page .role-chip span,
.ll-page .created-by span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ll-page .amount-cell .currency{color:#64748b;font-weight:600;margin-right:2px}
.ll-page .type-pill,
.ll-page .source-pill,
.ll-page .status-pill,
.ll-page .product-pill,
.ll-page .branch-pill,
.ll-page .assign-pill,
.ll-page .disp-pill{
    display:inline-flex;align-items:center;justify-content:center;gap:4px;
    padding:.28rem .7rem;border-radius:999px;font-size:.72rem;font-weight:700;
    max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.ll-page .type-pill.immediate{background:var(--theme-100);color:var(--theme-primary-hover)}
.ll-page .type-pill.future{background:#ffedd5;color:#c2410c}
.ll-page .source-pill.channel{background:#ede9fe;color:#6d28d9}
.ll-page .source-pill.vrm{background:#dcfce7;color:#15803d}
.ll-page .source-pill.manual,
.ll-page .source-pill.other{background:#f1f5f9;color:#475569}
.ll-page .status-pill{background:#f1f5f9;color:#334155}
.ll-page .status-pill.pending{background:#fef3c7;color:#b45309}
.ll-page .status-pill.future{background:#ede9fe;color:#6d28d9}
.ll-page .status-pill.closed{background:#fee2e2;color:#b91c1c}
.ll-page .status-pill.active{background:#dcfce7;color:#15803d}
.ll-page .status-pill.assigned{background:#e0f2fe;color:#0369a1}
.ll-page .product-pill{background:#ecfeff;color:#0e7490;border:1px solid #cffafe}
.ll-page .product-pill.empty{background:#f8fafc;color:#94a3b8;border-color:#e2e8f0;font-weight:600}
.ll-page .branch-pill{background:#f1f5f9;color:#475569}
.ll-page .assign-pill{background:#eff6ff;color:#1d4ed8}
.ll-page .assign-pill.empty{background:#fff7ed;color:#c2410c;border:1px dashed #fdba74}
.ll-page .disp-pill{background:#faf5ff;color:#7e22ce}

.ll-page .action-group{display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap}
.ll-page .action-btn{
    width:34px;height:34px;border-radius:10px;border:1.5px solid #e2e8f0;
    background:#fff;color:#475569;
    display:inline-flex;align-items:center;justify-content:center;
    text-decoration:none;transition:.15s ease;cursor:pointer;padding:0;
}
.ll-page .action-btn:hover{background:#f8fafc;color:#0f172a;border-color:#cbd5e1}
.ll-page .action-btn.view{border-color:var(--theme-200);background:var(--theme-50);color:var(--theme-primary)}
.ll-page .action-btn.edit{border-color:#bfdbfe;background:#eff6ff;color:#2563eb}
.ll-page .action-btn.note{border-color:#fde68a;background:#fffbeb;color:#b45309}
.ll-page .action-btn.status{border-color:#bbf7d0;background:#f0fdf4;color:#15803d}
.ll-page .action-btn.allocate{border-color:#ddd6fe;background:#f5f3ff;color:#6d28d9}
.ll-page .action-btn.case{border-color:#e2e8f0;background:#f8fafc;color:#64748b}
.ll-action-tip{
    position:fixed;z-index:30000;background:#0f172a;color:#fff;
    font-size:.75rem;font-weight:600;line-height:1.2;border-radius:8px;
    padding:6px 10px;white-space:nowrap;pointer-events:none;
    box-shadow:0 8px 20px rgba(15,23,42,.22);opacity:0;transition:opacity .12s ease;
}
.ll-action-tip.is-on{opacity:1}
.ll-action-tip::after{
    content:'';position:absolute;top:100%;left:50%;transform:translateX(-50%);
    border:6px solid transparent;border-top-color:#0f172a;
}

.ll-lead-modal .modal-content{
    border:none;border-radius:16px;overflow:hidden;
    box-shadow:0 24px 48px rgba(15,23,42,.18);
}
.ll-lead-modal .modal-header{
    border-bottom:1px solid #e8edf5;padding:18px 24px 16px;align-items:flex-start;background:#fff;
}
.ll-lead-modal .modal-title-wrap{display:flex;align-items:flex-start;gap:12px}
.ll-lead-modal .modal-icon{
    width:44px;height:44px;border-radius:12px;background:var(--theme-100);color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;
}
.ll-lead-modal .modal-title{font-size:1.2rem;font-weight:800;color:#0f172a;margin:0;line-height:1.25}
.ll-lead-modal .modal-sub{font-size:.86rem;color:#64748b;margin-top:3px;line-height:1.35}
.ll-lead-modal .modal-close{
    width:36px;height:36px;border:0;border-radius:10px;background:#f1f5f9;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;margin-top:2px;
}
.ll-lead-modal .modal-close:hover{background:#e2e8f0;color:#0f172a}
.ll-lead-modal .modal-body{padding:18px 24px 12px}
.ll-lead-modal .modal-footer{
    border-top:1px solid #e8edf5;padding:14px 24px;background:#fff;
    display:flex;align-items:center;justify-content:flex-end;gap:10px;
}
.ll-lead-modal .section-bar{
    display:flex;align-items:center;gap:8px;
    background:var(--theme-50);color:var(--theme-primary-hover);border-radius:8px;
    padding:10px 14px;margin:0 0 14px;font-weight:700;font-size:.9rem;
}
.ll-lead-modal .form-label{font-size:.8rem;font-weight:600;color:#334155;margin-bottom:6px}
.ll-lead-modal .form-label .req{color:#dc2626}
.ll-lead-modal .form-control,
.ll-lead-modal .form-select{
    min-height:42px;border-radius:10px;border:1px solid #d1d5db;font-size:.9rem;
}
.ll-lead-modal .form-control:focus,
.ll-lead-modal .form-select:focus{
    border-color:var(--theme-300);box-shadow:0 0 0 3px var(--theme-primary-ring);
}
.ll-lead-modal .form-section{margin-bottom:18px}
.ll-lead-modal .form-section:last-child{margin-bottom:8px}
.ll-lead-modal .input-icon{position:relative}
.ll-lead-modal .input-icon > i,
.ll-lead-modal .input-icon > .rupee{
    position:absolute;left:12px;top:50%;transform:translateY(-50%);
    color:#94a3b8;font-size:.95rem;pointer-events:none;z-index:2;
}
.ll-lead-modal .input-icon .rupee{font-weight:700;font-style:normal;color:#64748b}
.ll-lead-modal .input-icon.textarea-icon > i{top:14px;transform:none}
.ll-lead-modal .input-icon .form-control,
.ll-lead-modal .input-icon .form-select{padding-left:2.2rem}
.ll-lead-modal .input-icon textarea.form-control{min-height:88px;padding-top:10px;padding-bottom:10px}
.ll-lead-modal .input-icon .form-control[readonly],
.ll-lead-modal .input-icon .form-control:disabled{background:#f1f5f9;color:#475569}
.ll-lead-modal .select2-container{width:100%!important}
.ll-lead-modal .select2-container--default .select2-selection--single{
    min-height:42px!important;height:42px!important;border:1px solid #d1d5db!important;
    border-radius:10px!important;background:#fff!important;
}
.ll-lead-modal .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:40px!important;padding-left:.85rem!important;padding-right:2rem!important;font-size:.9rem!important;color:#0f172a!important;
}
.ll-lead-modal .input-icon .select2-container{display:block}
.ll-lead-modal .input-icon:has(.select2-container) > i,
.ll-lead-modal .input-icon:has(.select2-container) > .rupee{display:none}
.ll-lead-modal .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:40px!important;
}
.ll-lead-modal .select2-container--default.select2-container--focus .select2-selection--single,
.ll-lead-modal .select2-container--default.select2-container--open .select2-selection--single{
    border-color:var(--theme-300)!important;box-shadow:0 0 0 3px var(--theme-primary-ring);
}
.ll-lead-modal .select2-dropdown{
    border:1px solid #e2e8f0!important;border-radius:10px!important;overflow:hidden;
    box-shadow:0 12px 28px rgba(15,23,42,.12);
}
.ll-lead-modal .select2-results__option{font-size:.9rem;padding:.55rem .85rem}
.ll-lead-modal .select2-results__option--highlighted{background:var(--theme-primary)!important}
.ll-lead-modal .btn-save{
    background:var(--theme-primary);color:#fff;border:none;border-radius:10px;
    height:42px;padding:0 16px;font-weight:700;display:inline-flex;align-items:center;gap:6px;
}
.ll-lead-modal .btn-save:hover{background:var(--theme-primary-hover);color:#fff}
.ll-lead-modal .btn-cancel{
    border:1px solid var(--theme-300);background:#fff;color:var(--theme-primary);border-radius:10px;
    height:42px;padding:0 14px;font-weight:600;
}
.ll-lead-modal .current-status-box{
    display:flex;align-items:center;justify-content:space-between;gap:12px;
    padding:12px 14px;border-radius:12px;border:1px solid #e2e8f0;background:#f8fafc;
}
.ll-lead-modal .current-status-box .label{font-size:.75rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em}
.ll-lead-modal .ll-status-hint,
.ll-status-drawer .ll-status-hint{
    display:flex;gap:8px;align-items:flex-start;padding:12px 14px;border-radius:12px;
    background:var(--theme-50);border:1px solid var(--theme-200);color:#475569;font-size:.82rem;margin-top:4px;
}
.ll-lead-modal .ll-status-hint i,
.ll-status-drawer .ll-status-hint i{color:var(--theme-primary);flex-shrink:0;margin-top:2px}
.ll-lead-modal .field-grid{
    display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px 18px;
}
@media (max-width:767.98px){
    .ll-lead-modal .field-grid{grid-template-columns:1fr}
}

/* Update Status — right side card (not modal) */
.ll-status-backdrop{
    position:fixed;inset:0;z-index:10640;background:rgba(15,23,42,.35);
    opacity:0;visibility:hidden;transition:opacity .2s ease,visibility .2s ease;
}
.ll-status-backdrop.is-open{opacity:1;visibility:visible}
.ll-status-drawer{
    position:fixed;top:0;right:0;bottom:0;z-index:10650;
    width:min(420px,100vw);max-width:100%;
    background:#fff;box-shadow:-12px 0 40px rgba(15,23,42,.18);
    display:flex;flex-direction:column;
    transform:translateX(104%);transition:transform .22s ease;
}
.ll-status-drawer.is-open{transform:translateX(0)}
.ll-status-drawer .ll-drawer-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
    padding:18px 20px 14px;border-bottom:1px solid #e8edf5;background:#fff;flex-shrink:0;
}
.ll-status-drawer .modal-title-wrap{display:flex;align-items:flex-start;gap:12px;min-width:0}
.ll-status-drawer .modal-icon{
    width:40px;height:40px;border-radius:12px;background:var(--theme-100);color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;
}
.ll-status-drawer .modal-title{margin:0;font-size:1.05rem;font-weight:800;color:#0f172a}
.ll-status-drawer .modal-sub{margin-top:2px;font-size:.8rem;color:#64748b;line-height:1.35}
.ll-status-drawer .modal-close{
    width:34px;height:34px;border:0;border-radius:10px;background:#f1f5f9;color:#475569;
    display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;
}
.ll-status-drawer .modal-close:hover{background:#e2e8f0;color:#0f172a}
.ll-status-drawer .ll-drawer-body{
    flex:1 1 auto;overflow:auto;padding:16px 20px 12px;-webkit-overflow-scrolling:touch;
}
.ll-status-drawer .ll-drawer-foot{
    display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;
    padding:14px 20px;border-top:1px solid #e8edf5;background:#fff;
}
.ll-status-drawer .current-status-box{
    display:flex;align-items:center;justify-content:space-between;gap:12px;
    padding:12px 14px;border-radius:12px;border:1px solid #e2e8f0;background:#f8fafc;
}
.ll-status-drawer .current-status-box .label{font-size:.75rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em}
.ll-status-drawer .form-label{font-size:.82rem;font-weight:700;color:#334155;margin-bottom:6px}
.ll-status-drawer .form-label .req{color:#dc2626}
.ll-status-drawer .form-control,.ll-status-drawer .form-select{
    border-radius:10px;border:1px solid #d1d5db;min-height:42px;
}
.ll-status-drawer .input-icon{position:relative}
.ll-status-drawer .input-icon > i{
    position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none;z-index:1;
}
.ll-status-drawer .input-icon .form-control{padding-left:2.15rem}
.ll-status-drawer .btn-save{
    background:var(--theme-primary);color:#fff;border:none;border-radius:10px;
    height:42px;padding:0 16px;font-weight:700;display:inline-flex;align-items:center;gap:6px;
}
.ll-status-drawer .btn-save:hover{background:var(--theme-primary-hover);color:#fff}
.ll-status-drawer .btn-save:disabled{opacity:.55;cursor:not-allowed}
.ll-status-drawer .btn-cancel{
    border:1px solid var(--theme-300);background:#fff;color:var(--theme-primary);border-radius:10px;
    height:42px;padding:0 14px;font-weight:600;
}
.ll-status-drawer .select2-container{width:100%!important}
.ll-status-drawer .select2-container--default .select2-selection--single{
    min-height:42px;height:42px;border-radius:10px;border:1px solid #d1d5db;
    display:flex;align-items:center;
}
.ll-status-drawer .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:40px;padding-left:12px;padding-right:28px;font-size:.9rem;color:#0f172a;
}
.ll-status-drawer .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:40px;width:28px;top:0;right:4px;
}
.ll-status-drawer .select2-container--default .select2-selection--single .select2-selection__clear{
    display:none!important;
}
.ll-status-drawer .select2-container--default.select2-container--focus .select2-selection--single,
.ll-status-drawer .select2-container--default.select2-container--open .select2-selection--single{
    border-color:var(--theme-300);box-shadow:0 0 0 3px var(--theme-primary-ring);
}
.ll-status-drawer .select2-dropdown{
    border:1px solid #d1d5db;border-radius:10px;overflow:hidden;z-index:10660;
    box-shadow:0 10px 28px rgba(15,23,42,.12);
}
.ll-status-drawer .select2-results__option{font-size:.9rem;padding:.55rem .85rem}
.ll-status-drawer .select2-results__option--highlighted{background:var(--theme-primary)!important}
.ll-status-drawer .status-pill,
.ll-status-drawer .source-pill,
.ll-status-drawer .product-pill,
.ll-status-drawer .branch-pill,
.ll-status-drawer .assign-pill,
.ll-status-drawer .disp-pill{
    display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:999px;
    font-size:.72rem;font-weight:700;line-height:1.2;background:#f1f5f9;color:#334155;max-width:100%;
}
.ll-status-drawer .status-pill.pending{background:#fef3c7;color:#b45309}
.ll-status-drawer .status-pill.future{background:#ede9fe;color:#6d28d9}
.ll-status-drawer .status-pill.closed{background:#fee2e2;color:#b91c1c}
.ll-status-drawer .status-pill.active{background:#dcfce7;color:#15803d}
.ll-status-drawer .status-pill.assigned{background:#e0f2fe;color:#0369a1}
.ll-status-drawer .source-pill.vrm{background:#dcfce7;color:#15803d}
.ll-status-drawer .source-pill.channel{background:#ede9fe;color:#6d28d9}
.ll-status-drawer .source-pill.manual{background:#f1f5f9;color:#475569}
.ll-status-drawer .product-pill{background:#ecfeff;color:#0e7490;border:1px solid #cffafe}
.ll-status-drawer .branch-pill{background:#f1f5f9;color:#475569}
.ll-status-drawer .assign-pill{background:#eff6ff;color:#1d4ed8}
.ll-status-drawer .assign-pill.empty{background:#fff7ed;color:#c2410c;border:1px dashed #fdba74}
.ll-status-drawer .disp-pill{background:#faf5ff;color:#7e22ce}
.ll-status-drawer .ll-cust-card{
    display:flex;flex-direction:column;gap:12px;padding:14px;margin-bottom:14px;
    border:1px solid #e2e8f0;border-radius:14px;background:linear-gradient(180deg,#f8fafc 0%,#fff 70%);
}
.ll-status-drawer .ll-cust-top{display:flex;align-items:flex-start;gap:12px;min-width:0}
.ll-status-drawer .ll-cust-avatar{
    width:46px;height:46px;border-radius:14px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--theme-100);color:var(--theme-primary);font-weight:800;font-size:.95rem;
}
.ll-status-drawer .ll-cust-meta{min-width:0;flex:1}
.ll-status-drawer .ll-cust-name{font-size:1rem;font-weight:800;color:#0f172a;line-height:1.25;word-break:break-word}
.ll-status-drawer .ll-cust-ref{
    margin-top:2px;font-size:.75rem;font-weight:700;color:#64748b;
    font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
}
.ll-status-drawer .ll-cust-rows{
    display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:6px 10px;
}
.ll-status-drawer .ll-cust-row{
    display:flex;align-items:center;gap:6px;min-width:0;font-size:.8rem;color:#475569;line-height:1.25;
}
.ll-status-drawer .ll-cust-row i{color:var(--theme-primary);flex-shrink:0;font-size:.85rem}
.ll-status-drawer .ll-cust-row span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ll-status-drawer .ll-cust-badges{display:flex;flex-wrap:wrap;gap:6px}
.ll-status-drawer .ll-section-label{
    font-size:.72rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#64748b;margin:2px 0 10px;
}
.ll-status-drawer textarea.form-control{min-height:88px;resize:vertical;padding-top:10px;padding-bottom:10px}
body.ll-status-open{overflow:hidden}

.ll-page .table-footer-bar{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;
    gap:12px 16px;margin:0;padding:.75rem 1.15rem;
    border-top:1px solid #eef2f7;color:#64748b;font-size:.84rem;
}
.ll-page .foot-showing{font-weight:600}
.ll-page .foot-right{display:flex;flex-wrap:wrap;align-items:center;gap:12px 16px;margin-left:auto}
.ll-page .per-page-wrap{display:inline-flex;align-items:center;gap:10px;margin:0;font-weight:500}
.ll-page .foot-pager .pagination{margin:0;gap:6px}
.ll-page .foot-pager .page-link{
    border:0!important;border-radius:8px!important;min-width:34px;height:34px;
    display:inline-flex!important;align-items:center;justify-content:center;
    color:#475569!important;background:transparent!important;font-weight:600;
}
.ll-page .foot-pager .page-item.active .page-link{
    background:var(--theme-primary)!important;color:#fff!important;
    box-shadow:0 4px 10px var(--theme-primary-ring)!important;
}
.ll-page .empty-state{padding:2.5rem 1rem;text-align:center;color:#94a3b8}
.ll-page .empty-state .illus{
    width:56px;height:56px;border-radius:16px;margin:0 auto .75rem;
    background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:1.4rem;
}

/* Create Lead modal — same design language as VRM Log Call */
.ll-create-modal .modal-content {
    border: none; border-radius: 16px; overflow: hidden;
    box-shadow: 0 24px 48px rgba(15, 23, 42, 0.18);
}
.ll-create-modal form#createLeadForm {
    min-height: 0; display: flex; flex-direction: column; flex: 1 1 auto; overflow: hidden;
}
.ll-create-modal .modal-header {
    border-bottom: 1px solid #e8edf5; padding: 18px 24px 16px; align-items: flex-start;
    flex-shrink: 0; background: #fff;
}
.ll-create-modal .modal-title-wrap { display: flex; align-items: flex-start; gap: 12px; }
.ll-create-modal .modal-icon {
    width: 44px; height: 44px; border-radius: 12px; background: var(--theme-100); color: var(--theme-primary);
    display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;
}
.ll-create-modal .modal-title { font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25; }
.ll-create-modal .modal-sub { font-size: 0.86rem; color: #64748b; margin-top: 3px; line-height: 1.35; }
.ll-create-modal .modal-close { margin-top: 2px; }
.ll-create-modal .modal-body {
    padding: 18px 24px 12px; overflow-y: auto; flex: 1 1 auto; min-height: 0;
    scrollbar-width: none; -ms-overflow-style: none;
}
.ll-create-modal .modal-body::-webkit-scrollbar { width: 0; height: 0; display: none; }
.ll-create-modal .modal-footer {
    border-top: 1px solid #e8edf5; padding: 14px 24px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    flex-shrink: 0; background: #fff;
}
.ll-create-modal .form-section { margin-bottom: 20px; }
.ll-create-modal .form-section:last-child { margin-bottom: 8px; }
.ll-create-modal .section-bar {
    display: flex; align-items: center; gap: 8px;
    background: var(--theme-50); color: var(--theme-primary-hover); border-radius: 8px;
    padding: 10px 14px; margin: 0 0 12px; font-weight: 700; font-size: 0.9rem;
}
.ll-create-modal .section-bar i { font-size: 0.95rem; }
.ll-create-modal .field-grid {
    display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    column-gap: 18px; row-gap: 12px; align-items: start;
}
.ll-create-modal .field { min-width: 0; width: 100%; display: flex; flex-direction: column; }
.ll-create-modal .field.field-span-2 { grid-column: 1 / -1; }
.ll-create-modal .form-label {
    display: block; height: 16px; font-size: 0.8rem; font-weight: 600; color: #334155;
    margin: 0 0 6px; line-height: 16px; white-space: nowrap;
}
.ll-create-modal .form-label .req { color: #ef4444; margin-left: 2px; }
.ll-create-modal .input-icon { position: relative; width: 100%; }
.ll-create-modal .input-icon > i,
.ll-create-modal .input-icon > .rupee {
    position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
    color: #94a3b8; font-size: 0.85rem; z-index: 2; pointer-events: none;
    line-height: 1; width: 14px; text-align: center;
}
.ll-create-modal .input-icon .rupee { font-weight: 700; font-style: normal; font-size: 0.88rem; }
.ll-create-modal .input-icon.textarea-icon > i { top: 10px; transform: none; }
.ll-create-modal .form-control,
.ll-create-modal .form-select {
    width: 100%; border-radius: 8px; border: 1px solid #d1d5db;
    color: #0f172a; background-color: #fff; box-shadow: none; min-height: 38px;
}
.ll-create-modal .input-icon .form-control,
.ll-create-modal .input-icon .form-select { padding-left: 30px; }
.ll-create-modal textarea.form-control { min-height: 72px; resize: vertical; line-height: 1.4; }
.ll-create-modal .input-icon textarea.form-control { padding-left: 30px; }
.ll-create-modal .form-control::placeholder { color: #94a3b8; }
.ll-create-modal .form-control:focus,
.ll-create-modal .form-select:focus {
    border-color: var(--theme-300); box-shadow: 0 0 0 3px var(--theme-primary-ring);
}
.ll-create-modal .field .form-text { margin-top: 4px; margin-bottom: 0; line-height: 1.3; font-size: .72rem; }
.ll-create-modal .field-error {
    display: none; margin-top: 4px; font-size: 0.75rem; font-weight: 500; color: #dc2626; line-height: 1.3;
}
.ll-create-modal .field-error.show { display: block; }
.ll-create-modal .form-control.is-invalid,
.ll-create-modal .form-select.is-invalid { border-color: #fca5a5 !important; }
.ll-create-modal .consent-row {
    margin-top: 4px; padding: 0;
    display: flex; align-items: center; gap: 8px; min-height: 38px;
}
.ll-create-modal .consent-row .form-check {
    margin: 0; padding: 0; display: inline-flex; align-items: center; gap: 8px; min-height: 0 !important;
}
.ll-create-modal .form-check-input {
    width: 16px; height: 16px; margin: 0; flex-shrink: 0; border-color: #cbd5e1;
}
.ll-create-modal .form-check-input:checked { background-color: var(--theme-primary); border-color: var(--theme-primary); }
.ll-create-modal .form-check-label { font-size: 0.875rem; color: #334155; margin: 0; line-height: 1.3; }
.ll-create-modal .footer-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
.ll-create-modal .btn-clear,
.ll-create-modal .btn-cancel,
.ll-create-modal .btn-save-new,
.ll-create-modal .btn-save-lead {
    border-radius: 8px; height: 40px; padding: 0 14px;
    font-weight: 600; font-size: 0.875rem;
    display: inline-flex; align-items: center; gap: 6px;
}
.ll-create-modal .btn-clear,
.ll-create-modal .btn-cancel,
.ll-create-modal .btn-save-new {
    border: 1px solid var(--theme-300); background: #fff; color: var(--theme-primary);
}
.ll-create-modal .btn-clear:hover,
.ll-create-modal .btn-cancel:hover,
.ll-create-modal .btn-save-new:hover { background: var(--theme-50); color: var(--theme-primary-hover); }
.ll-create-modal .btn-save-lead {
    background: var(--theme-primary); color: #fff; border: 1px solid var(--theme-primary); font-weight: 700;
}
.ll-create-modal .btn-save-lead:hover { background: var(--theme-primary-hover); color: #fff; border-color: var(--theme-primary-hover); }
.ll-create-modal .dup-hint { margin-top: 6px; font-size: 0.75rem; color: #b45309; font-weight: 600; }
@media (max-width: 767.98px) {
    .ll-create-modal .field-grid { grid-template-columns: 1fr; }
    .ll-create-modal .modal-footer {
        display: grid !important; grid-template-columns: 1fr 1fr; gap: 10px;
        padding: 12px 14px calc(12px + env(safe-area-inset-bottom, 0px));
    }
    .ll-create-modal .modal-footer .footer-actions { display: contents; }
    .ll-create-modal .modal-footer .btn-clear,
    .ll-create-modal .modal-footer .btn-cancel,
    .ll-create-modal .modal-footer .btn-save-new,
    .ll-create-modal .modal-footer .btn-save-lead {
        width: 100%; min-height: 48px; height: 48px; justify-content: center;
    }
}

@media (max-width: 1199.98px) {
    .ll-page .filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ll-page .filter-actions { grid-column: 1 / -1; }
}
@media (max-width: 767.98px) {
    .ll-page.container-fluid { padding: 1rem 0.85rem !important; }
    .ll-page .page-hero { flex-direction: column; align-items: stretch; }
    .ll-page .btn-create { width: 100%; justify-content: center; }
    .ll-page .filter-grid { grid-template-columns: 1fr; }
    .ll-page .filter-actions { display: grid; grid-template-columns: 1fr 1fr; width: 100%; }
    .ll-page .btn-apply, .ll-page .btn-reset { width: 100%; justify-content: center; height: 38px; }
    .ll-page .stat-tile { padding: 0.65rem 0.75rem; }
    .ll-page .stat-value { font-size: 1.2rem; }
    .ll-page .stat-icon { width: 30px; height: 30px; font-size: .88rem; }
    .ll-page .table-card-head { padding: 0.85rem 0.95rem; }
    .ll-page .table-card-body { padding: 0; }

    .ll-page .leads-table-wrap { border: 0; background: transparent; overflow: visible; }
    .ll-page .leads-table-wrap table { min-width: 0 !important; display: block; width: 100%; }
    .ll-page .leads-table-wrap thead { display: none; }
    .ll-page .leads-table-wrap tbody { display: block; }
    .ll-page .leads-table-wrap tr {
        display: block; margin: 0 0 0.85rem; padding: 0.75rem 0.85rem;
        border: 1px solid #e8edf5; border-radius: 14px; background: #fff;
        box-shadow: 0 6px 16px rgba(148, 163, 184, 0.1);
    }
    .ll-page .leads-table-wrap td {
        display: flex !important; align-items: center; justify-content: space-between;
        gap: 0.75rem; width: 100%; padding: 0.45rem 0 !important;
        border: 0 !important; border-bottom: 1px dashed #eef2f7 !important;
        white-space: normal !important; text-align: right;
    }
    .ll-page .leads-table-wrap td:last-child { border-bottom: 0 !important; padding-top: 0.7rem !important; }
    .ll-page .leads-table-wrap td::before {
        content: attr(data-label); flex: 0 0 auto;
        font-size: 0.72rem; font-weight: 700; letter-spacing: .03em;
        text-transform: uppercase; color: #64748b; text-align: left;
    }
    .ll-page .leads-table-wrap td.col-actions { display: block !important; text-align: left; }
    .ll-page .leads-table-wrap td.col-actions::before { display: block; margin-bottom: 0.5rem; }
    .ll-page .leads-table-wrap td.col-empty { display: block !important; text-align: center; border: 0 !important; }
    .ll-page .leads-table-wrap td.col-empty::before { display: none; }
    .ll-page .table-footer-bar { flex-direction: column; align-items: stretch; }
    .ll-page .foot-right { margin-left: 0; width: 100%; justify-content: space-between; }
}
</style>
@endpush

@section('content')
@php
    $statusClass = function ($status) {
        $s = strtolower((string) $status);
        if (str_contains($s, 'closed') || str_contains($s, 'reject') || str_contains($s, 'lost')) return 'closed';
        if (str_contains($s, 'future')) return 'future';
        if (str_contains($s, 'assigned') || str_contains($s, 'contact') || str_contains($s, 'qualified') || str_contains($s, 'appointment')) return 'assigned';
        if (str_contains($s, 'pending') || str_contains($s, 'follow')) return 'pending';
        if (str_contains($s, 'document') || str_contains($s, 'bank') || str_contains($s, 'ready') || str_contains($s, 'create case')) return 'active';
        return '';
    };
    $sourceClass = function ($source) {
        $s = strtolower(trim((string) $source));
        if ($s === 'channel' || str_contains($s, 'channel')) return 'channel';
        if ($s === 'vrm' || str_contains($s, 'vrm')) return 'vrm';
        return 'manual';
    };
    $leadSources = $leadSources ?? collect();
    $defaultSourceName = request()->boolean('channel')
        ? (optional($leadSources->first(fn ($s) => stripos($s->name, 'channel') !== false))->name ?? 'Channel')
        : (optional($leadSources->first(fn ($s) => strcasecmp($s->name, 'Manual') === 0))->name
            ?? optional($leadSources->first())->name
            ?? 'Manual');
    $initials = function (?string $name) {
        $name = trim((string) $name);
        if ($name === '') return '?';
        $parts = preg_split('/\s+/', $name) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $second = mb_substr($parts[1] ?? '', 0, 1);
        return strtoupper($first . $second) ?: '?';
    };
    $defaultSource = old('source', $defaultSourceName);
    $canManage = !empty($canManage);
    $canAllocate = !empty($canAllocate);
    $branchLocked = !empty($branchLocked);
    $branchChangeLocked = !empty($branchChangeLocked) || $branchLocked;
    $leadNextById = $leadNextById ?? [];
    $leadEditableById = $leadEditableById ?? [];
    $tableColCount = 9;
    $createDispositions = $dispositions ?? collect();
    $defaultDisposition = old('disposition')
        ?: optional($createDispositions->firstWhere('name', 'Interested'))->name
        ?: optional($createDispositions->first())->name;
    $defaultBranchId = old('goal_org_unit_id', auth()->user()->goal_org_unit_id);
    $isChannelCreate = request()->boolean('channel') || stripos((string) $defaultSource, 'channel') !== false;
@endphp

<div class="container-fluid p-4 ll-page">
    <div class="page-hero">
        <div class="page-hero-left">
            <span class="page-hero-icon"><i class="bi bi-people-fill"></i></span>
            <div>
                <h1 class="page-title">Loan Leads</h1>
                <div class="page-sub">Track, filter and create loan leads including channel partners.</div>
            </div>
        </div>
        @if($canCreate)
            <button type="button" class="btn btn-create" data-bs-toggle="modal" data-bs-target="#createLeadModal">
                <i class="bi bi-plus-lg"></i> Create Lead
            </button>
        @endif
    </div>

    <div class="filter-card">
        <form method="GET" action="{{ route('goal.leads.index') }}" class="filter-grid" id="llFilterForm">
            <div>
                <label for="q">Search</label>
                <input type="text" name="q" id="q" class="form-control"
                       placeholder="Name, mobile, ref or partner..." value="{{ request('q') }}">
            </div>
            <div>
                <label for="lead_type">Lead Type</label>
                <select name="lead_type" id="lead_type" class="form-select" data-search="false">
                    <option value="">All</option>
                    <option value="immediate" @selected(request('lead_type')==='immediate')>Immediate</option>
                    <option value="future" @selected(request('lead_type')==='future')>Future</option>
                </select>
            </div>
            <div>
                <label for="status">Status</label>
                <select name="status" id="status" class="form-select" data-search="false">
                    <option value="">All</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" @selected(request('status')===$st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="source">Source</label>
                <select name="source" id="source" class="form-select" data-search="false">
                    <option value="">All</option>
                    @foreach($leadSources as $src)
                        <option value="{{ $src->name }}" @selected(request('source')===$src->name)>{{ $src->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn-apply"><i class="bi bi-funnel"></i> Apply</button>
                <a href="{{ route('goal.leads.index') }}" class="btn-reset"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
        </form>
    </div>

    <div class="row g-2 kpi-row">
        <div class="col-6 col-xl-3">
            <div class="stat-tile tone-blue">
                <span class="stat-icon"><i class="bi bi-people-fill"></i></span>
                <div class="stat-meta">
                    <p class="stat-label">Total Leads</p>
                    <span class="stat-chip">In current filters</span>
                </div>
                <p class="stat-value">{{ $totalLeads }}</p>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-tile tone-green">
                <span class="stat-icon"><i class="bi bi-lightning-charge-fill"></i></span>
                <div class="stat-meta">
                    <p class="stat-label">Immediate</p>
                    <span class="stat-chip">Ready to allocate</span>
                </div>
                <p class="stat-value">{{ $immediateCount }}</p>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-tile tone-orange">
                <span class="stat-icon"><i class="bi bi-calendar-event-fill"></i></span>
                <div class="stat-meta">
                    <p class="stat-label">Future</p>
                    <span class="stat-chip">Follow-ups queued</span>
                </div>
                <p class="stat-value">{{ $futureCount }}</p>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-tile tone-purple">
                <span class="stat-icon"><i class="bi bi-diagram-3-fill"></i></span>
                <div class="stat-meta">
                    <p class="stat-label">Channel</p>
                    <span class="stat-chip">Partner sourced</span>
                </div>
                <p class="stat-value">{{ $channelCount }}</p>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-card-head">
            <div class="table-head-left">
                <span class="section-icon"><i class="bi bi-file-earmark-text-fill"></i></span>
                <div>
                    <h5>All Loan Leads</h5>
                    <div class="head-sub">Product, amount, status and assignment at a glance.</div>
                </div>
            </div>
        </div>
        <div class="table-card-body">
            <div class="leads-table-wrap">
                <table class="table align-middle mb-0" id="llLeadsTable">
                    <thead>
                        <tr>
                            <th>Ref</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Amount</th>
                            <th>Source</th>
                            <th>Status</th>
                            <th>Branch</th>
                            <th>Assignee</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($leads as $lead)
                        @php
                            $nextStatuses = $leadNextById[$lead->id] ?? [];
                            $needsAllocation = !empty($canAllocate) && $lead->status === 'Pending BM Allocation';
                            $canStatus = !empty($canManage) && $nextStatuses !== [];
                            $canEditThis = !empty($leadEditableById[$lead->id]);
                            $amountFormatted = $lead->loan_amount !== null
                                ? \App\Helpers\MoneyFormatter::formatIndian((float) $lead->loan_amount, 0)
                                : null;
                            $assigneeRole = optional($lead->assignee)->goalCrmRoleLabel();
                            $creatorRole = optional($lead->creator)->goalCrmRoleLabel();
                            $creatorLabel = trim(($lead->creator->name ?? '') . ($creatorRole && ($lead->creator->name ?? '') !== $creatorRole ? ' ('.$creatorRole.')' : ''));
                        @endphp
                        <tr>
                            <td data-label="Ref">
                                <div class="ref-cell">{{ $lead->ref_no }}</div>
                                <div class="ref-sub">{{ optional($lead->created_at)->format('d M Y, g:i A') }}</div>
                            </td>
                            <td data-label="Customer">
                                <div class="cust-cell">
                                    <span class="cust-avatar">{{ $initials($lead->customer_name) }}</span>
                                    <div>
                                        <div class="cust-name">{{ $lead->customer_name }}</div>
                                        <div class="cust-mobile"><i class="bi bi-phone"></i><span>{{ $lead->mobile ?: '-' }}</span></div>
                                        @if($lead->disposition)
                                            <span class="disp-pill mt-1">{{ $lead->disposition }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td data-label="Product">
                                @if($lead->product)
                                    <span class="product-pill" title="{{ $lead->product }}"><i class="bi bi-box-seam"></i> {{ $lead->product }}</span>
                                @else
                                    <span class="product-pill empty">No product</span>
                                @endif
                            </td>
                            <td data-label="Amount">
                                @if($amountFormatted)
                                    <div class="amount-cell"><span class="currency">Rs.</span>{{ $amountFormatted }}</div>
                                @else
                                    <div class="amount-cell muted">-</div>
                                @endif
                            </td>
                            <td data-label="Source">
                                <span class="source-pill {{ $sourceClass($lead->source) }}">{{ $lead->source ?: '-' }}</span>
                            </td>
                            <td data-label="Status">
                                <span class="status-pill {{ $statusClass($lead->status) }}" title="{{ $lead->status }}">{{ $lead->status }}</span>
                            </td>
                            <td data-label="Branch">
                                <span class="branch-pill">{{ $lead->orgUnit?->name ?? '-' }}</span>
                            </td>
                            <td data-label="Assignee">
                                <div class="meta-stack">
                                    @if($lead->assignee)
                                        <span class="assign-pill" title="{{ $lead->assignee->name }}{{ $assigneeRole ? ' · '.$assigneeRole : '' }}">
                                            <i class="bi bi-person-check"></i> {{ $lead->assignee->name }}
                                        </span>
                                        @if($assigneeRole)
                                            <span class="role-chip" title="Role: {{ $assigneeRole }}">
                                                <i class="bi bi-person-badge"></i>
                                                <span>{{ $assigneeRole }}</span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="assign-pill empty"><i class="bi bi-person-x"></i> Unassigned</span>
                                        @if($creatorLabel !== '')
                                            <span class="created-by" title="Created by {{ $creatorLabel }}">
                                                <i class="bi bi-person-badge"></i>
                                                <span>{{ $creatorLabel }}</span>
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td class="col-actions" data-label="Actions">
                                <div class="action-group">
                                    <a href="{{ route('goal.leads.show', $lead) }}"
                                       class="action-btn view"
                                       data-tip="View details"
                                       aria-label="View details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if(!empty($canManage))
                                        @if($canEditThis)
                                        <button type="button"
                                                class="action-btn edit btn-ll-edit"
                                                data-tip="Edit lead"
                                                aria-label="Edit lead"
                                                data-update-url="{{ route('goal.leads.update', $lead) }}"
                                                data-ref="{{ $lead->ref_no }}"
                                                data-customer="{{ $lead->customer_name }}"
                                                data-mobile="{{ $lead->mobile }}"
                                                data-email="{{ $lead->email }}"
                                                data-lead-type="{{ $lead->lead_type }}"
                                                data-product="{{ $lead->product }}"
                                                data-loan-amount="{{ $lead->loan_amount }}"
                                                data-source="{{ $lead->source }}"
                                                data-branch-id="{{ $lead->goal_org_unit_id }}"
                                                data-branch-name="{{ $lead->orgUnit?->name ?? '' }}"
                                                data-disposition="{{ $lead->disposition }}">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>
                                        @endif
                                        @if($canStatus)
                                        <button type="button"
                                                class="action-btn status btn-ll-status"
                                                data-tip="Update status"
                                                aria-label="Update status"
                                                data-transition-url="{{ route('goal.leads.transition', $lead) }}"
                                                data-ref="{{ $lead->ref_no }}"
                                                data-lead-id="{{ $lead->id }}"
                                                data-customer="{{ $lead->customer_name }}"
                                                data-mobile="{{ $lead->mobile }}"
                                                data-current-status="{{ $lead->status }}"
                                                data-status-tone="{{ $statusClass($lead->status) }}"
                                                data-source="{{ $lead->source }}"
                                                data-source-tone="{{ $sourceClass($lead->source) }}"
                                                data-product="{{ $lead->product }}"
                                                data-amount="{{ $amountFormatted ?? '' }}"
                                                data-branch-name="{{ $lead->orgUnit?->name ?? '' }}"
                                                data-assignee="{{ $lead->assignee?->name ?? '' }}"
                                                data-assignee-role="{{ $assigneeRole ?? '' }}"
                                                data-disposition="{{ $lead->disposition }}"
                                                data-consent="{{ $lead->consent_recorded ? '1' : '0' }}"
                                                data-follow-up="{{ optional($lead->follow_up_at)->format('Y-m-d H:i') }}">
                                            <i class="bi bi-signpost-2"></i>
                                        </button>
                                        @endif
                                    @endif
                                    @if($needsAllocation)
                                        <a href="{{ route('goal.allocation.index', ['q' => $lead->ref_no]) }}"
                                           class="action-btn allocate"
                                           data-tip="Allocate to sales"
                                           aria-label="Allocate to sales">
                                            <i class="bi bi-person-check"></i>
                                        </a>
                                    @endif
                                    @if($lead->loanCase)
                                        <a href="{{ route('goal.cases.show', $lead->loanCase) }}"
                                           class="action-btn case"
                                           data-tip="View case {{ $lead->loanCase->case_no }}"
                                           aria-label="View case {{ $lead->loanCase->case_no }}">
                                            <i class="bi bi-folder2-open"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $tableColCount }}" class="col-empty" data-label="">
                                <div class="empty-state">
                                    <div class="illus"><i class="bi bi-inbox"></i></div>
                                    <div>No leads found.@if($canCreate) Click <strong>Create Lead</strong> to add one.@endif</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-footer-bar">
                <div class="foot-showing">
                    @if($leads->total() > 0)
                        Showing {{ $leads->firstItem() }}-{{ $leads->lastItem() }} of {{ $leads->total() }}
                    @else
                        Showing 0 entries
                    @endif
                </div>
                <div class="foot-right">
                    <form method="GET" action="{{ route('goal.leads.index') }}" class="per-page-wrap">
                        @foreach(request()->except('per_page', 'page') as $key => $value)
                            @if(is_array($value))
                                @foreach($value as $v)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <span>Rows</span>
                        <select name="per_page" class="form-select-compact" data-select2-skip="1" onchange="this.form.submit()" aria-label="Rows per page">
                            @foreach([10, 25, 50, 100] as $n)
                                <option value="{{ $n }}" @selected((int)$perPage === $n)>{{ $n }}</option>
                            @endforeach
                        </select>
                    </form>
                    <div class="foot-pager">
                        {{ $leads->onEachSide(1)->links('vendor.pagination.users') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($canCreate)
<div class="modal fade ll-create-modal" id="createLeadModal" tabindex="-1" aria-labelledby="createLeadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('goal.leads.store') }}" id="createLeadForm" novalidate>
                @csrf
                <input type="hidden" name="source" id="create_source" value="{{ $defaultSource }}">
                <input type="hidden" name="lead_type" id="create_lead_type" value="{{ old('lead_type', 'immediate') }}">

                <div class="modal-header">
                    <div class="modal-title-wrap">
                        <span class="modal-icon"><i class="bi bi-person-plus"></i></span>
                        <div>
                            <h5 class="modal-title" id="createLeadModalLabel">{{ $isChannelCreate ? 'Channel Lead' : 'Create Loan Lead' }}</h5>
                            <div class="modal-sub">Capture customer details and follow-up.</div>
                        </div>
                    </div>
                    <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
                </div>

                <div class="modal-body">
                    <div class="form-section">
                        <div class="section-bar"><i class="bi bi-person"></i> Customer Details</div>
                        <div class="field-grid">
                            <div class="field {{ $errors->has('customer_name') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_customer_name">Customer <span class="req">*</span></label>
                                <div class="input-icon">
                                    <i class="bi bi-person"></i>
                                    <input type="text" name="customer_name" id="create_customer_name"
                                           class="form-control {{ $errors->has('customer_name') ? 'is-invalid' : '' }}"
                                           value="{{ old('customer_name') }}" required maxlength="150"
                                           placeholder="Full name" autocomplete="off">
                                </div>
                                <div class="field-error {{ $errors->has('customer_name') ? 'show' : '' }}">{{ $errors->first('customer_name') }}</div>
                            </div>
                            <div class="field {{ $errors->has('mobile') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_mobile">Mobile <span class="req">*</span></label>
                                <div class="input-icon">
                                    <i class="bi bi-telephone"></i>
                                    <input type="text" name="mobile" id="create_mobile"
                                           class="form-control {{ $errors->has('mobile') ? 'is-invalid' : '' }}"
                                           value="{{ old('mobile') }}" maxlength="10" inputmode="numeric"
                                           pattern="[0-9]{10}" placeholder="10-digit mobile" autocomplete="off" required>
                                </div>
                                <div id="create_party_matches" class="dup-hint" style="display:none;"></div>
                                <div class="field-error {{ $errors->has('mobile') ? 'show' : '' }}">{{ $errors->first('mobile') }}</div>
                            </div>
                            <div class="field {{ $errors->has('email') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_email">Email</label>
                                <div class="input-icon">
                                    <i class="bi bi-envelope"></i>
                                    <input type="email" name="email" id="create_email"
                                           class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                           value="{{ old('email') }}" maxlength="150"
                                           placeholder="Optional email address" autocomplete="off">
                                </div>
                                <div class="field-error {{ $errors->has('email') ? 'show' : '' }}">{{ $errors->first('email') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="section-bar"><i class="bi bi-sliders"></i> Lead Details</div>
                        <div class="field-grid">
                            <div class="field {{ $errors->has('disposition') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_disposition">Disposition <span class="req">*</span></label>
                                <div class="input-icon">
                                    <i class="bi bi-tag"></i>
                                    <select name="disposition" id="create_disposition" class="form-select js-select2"
                                            data-placeholder="Select disposition" data-search="false" required>
                                        <option value="">Select disposition</option>
                                        @foreach($createDispositions as $d)
                                            <option value="{{ $d->name }}"
                                                    data-maps-to-lead-type="{{ $d->maps_to_lead_type ?: ($d->name === 'Callback' ? 'future' : 'immediate') }}"
                                                    @selected($defaultDisposition === $d->name)>{{ $d->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field-error {{ $errors->has('disposition') ? 'show' : '' }}">{{ $errors->first('disposition') }}</div>
                            </div>
                            <div class="field">
                                <label class="form-label" for="create_product">Product</label>
                                <div class="input-icon">
                                    <i class="bi bi-mortarboard"></i>
                                    <select name="product" id="create_product" class="form-select js-select2"
                                            data-placeholder="Select product" data-allow-clear="true">
                                        <option value=""></option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->product_name }}" @selected(old('product')===$p->product_name)>{{ $p->product_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="field">
                                <label class="form-label" for="create_loan_amount">Loan Amount</label>
                                <div class="input-icon">
                                    <span class="rupee">₹</span>
                                    <input name="loan_amount" id="create_loan_amount" type="text" inputmode="decimal"
                                           data-decimals="2" class="form-control js-decimal"
                                           value="{{ old('loan_amount') }}" placeholder="e.g. 5,00,000.00">
                                </div>
                            </div>
                            <div class="field">
                                <label class="form-label" for="create_goal_org_unit_id">Branch</label>
                                @if($branchChangeLocked)
                                    <input type="hidden" name="goal_org_unit_id" value="{{ $defaultBranchId }}">
                                    <div class="input-icon">
                                        <i class="bi bi-building"></i>
                                        <input type="text" id="create_goal_org_unit_id" class="form-control"
                                               value="{{ optional($branches->firstWhere('id', (int) $defaultBranchId))->name ?? optional(auth()->user()->orgUnit)->name ?? 'Your branch' }}"
                                               readonly disabled>
                                    </div>
                                @else
                                    <div class="input-icon">
                                        <i class="bi bi-building"></i>
                                        <select name="goal_org_unit_id" id="create_goal_org_unit_id"
                                                class="form-select js-select2" data-placeholder="Select branch" data-allow-clear="true">
                                            <option value="">Select branch</option>
                                            @foreach($branches as $b)
                                                <option value="{{ $b->id }}" @selected(old('goal_org_unit_id', auth()->user()->goal_org_unit_id)==$b->id)>{{ $b->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>
                            @if($isChannelCreate)
                            <div class="field {{ $errors->has('channel_partner') ? 'is-invalid' : '' }}" id="channelPartnerWrap">
                                <label class="form-label" for="create_channel_partner">Channel Partner <span class="req">*</span></label>
                                <div class="input-icon">
                                    <i class="bi bi-people"></i>
                                    <input type="text" name="channel_partner" id="create_channel_partner"
                                           class="form-control {{ $errors->has('channel_partner') ? 'is-invalid' : '' }}"
                                           value="{{ old('channel_partner') }}" placeholder="Partner name" maxlength="150">
                                </div>
                                <div class="field-error {{ $errors->has('channel_partner') ? 'show' : '' }}">{{ $errors->first('channel_partner') }}</div>
                            </div>
                            @endif
                            <div class="field {{ $errors->has('follow_up_at') ? 'is-invalid' : '' }}">
                                <label class="form-label" for="create_follow_up_at">
                                    Follow-up date &amp; time <span class="req" id="create_follow_req" style="display:none;">*</span>
                                </label>
                                <div class="input-icon">
                                    <i class="bi bi-calendar3"></i>
                                    <input type="text" name="follow_up_at" id="create_follow_up_at"
                                           class="form-control js-datetimepicker {{ $errors->has('follow_up_at') ? 'is-invalid' : '' }}"
                                           data-min-date="today"
                                           value="{{ old('follow_up_at', now()->format('Y-m-d H:i')) }}"
                                           placeholder="dd-mm-yyyy --:--" autocomplete="off">
                                </div>
                                <div class="form-text text-muted">Defaults to now. Required when disposition maps to Future / Callback.</div>
                                <div class="field-error {{ $errors->has('follow_up_at') ? 'show' : '' }}">{{ $errors->first('follow_up_at') }}</div>
                            </div>
                            <div class="field field-span-2">
                                <label class="form-label" for="create_notes">Notes</label>
                                <div class="input-icon textarea-icon">
                                    <i class="bi bi-file-text"></i>
                                    <textarea name="notes" id="create_notes" class="form-control" rows="3"
                                              placeholder="Add notes or remarks...">{{ old('notes') }}</textarea>
                                </div>
                            </div>
                            <div class="field field-span-2">
                                <div class="consent-row">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1" name="consent_recorded"
                                               id="consent_recorded" @checked(old('consent_recorded'))>
                                        <label class="form-check-label" for="consent_recorded">Consent recorded</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-clear" id="btnClearCreateLead">
                        <i class="bi bi-eraser"></i> Clear
                    </button>
                    <div class="footer-actions">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_and_new" value="1" class="btn btn-save-new">
                            <i class="bi bi-plus-lg"></i> Save &amp; New
                        </button>
                        <button type="submit" class="btn btn-save-lead">
                            <i class="bi bi-check-lg"></i> Save Lead
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($canManage)
{{-- Edit lead (details only; status has its own action) --}}
<div class="modal fade ll-lead-modal" id="llEditLeadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" id="llEditLeadForm" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" name="lead_type" id="ll_edit_lead_type" value="immediate">
            <input type="hidden" name="source" id="ll_edit_source" value="">
            <input type="hidden" name="disposition" id="ll_edit_disposition" value="">

            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-pencil-square"></i></span>
                    <div>
                        <h5 class="modal-title">Edit Lead</h5>
                        <div class="modal-sub" id="llEditLeadSub">Update customer and loan details.</div>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>

            <div class="modal-body">
                <div class="form-section">
                    <div class="section-bar"><i class="bi bi-person"></i> Customer Details</div>
                    <div class="field-grid">
                        <div class="field">
                            <label class="form-label" for="ll_edit_customer_name">Customer <span class="req">*</span></label>
                            <div class="input-icon">
                                <i class="bi bi-person"></i>
                                <input type="text" name="customer_name" id="ll_edit_customer_name"
                                       class="form-control" placeholder="Enter customer name"
                                       required maxlength="150" autocomplete="off">
                            </div>
                        </div>
                        <div class="field">
                            <label class="form-label" for="ll_edit_mobile">Mobile <span class="req">*</span></label>
                            <div class="input-icon">
                                <i class="bi bi-telephone"></i>
                                <input type="text" name="mobile" id="ll_edit_mobile"
                                       class="form-control" placeholder="10-digit mobile" maxlength="10"
                                       inputmode="numeric" pattern="[0-9]{10}" required>
                            </div>
                        </div>
                        <div class="field">
                            <label class="form-label" for="ll_edit_email">Email</label>
                            <div class="input-icon">
                                <i class="bi bi-envelope"></i>
                                <input type="email" name="email" id="ll_edit_email"
                                       class="form-control" placeholder="customer@email.com"
                                       maxlength="150" autocomplete="off">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-bar"><i class="bi bi-telephone"></i> Call / Lead Details</div>
                    <div class="field-grid">
                        <div class="field">
                            <label class="form-label" for="ll_edit_disposition_label">Disposition</label>
                            <div class="input-icon">
                                <i class="bi bi-tag"></i>
                                <input type="text" id="ll_edit_disposition_label" class="form-control" value="" readonly disabled>
                            </div>
                        </div>
                        <div class="field">
                            <label class="form-label" for="ll_edit_branch_label">Branch</label>
                            <input type="hidden" name="goal_org_unit_id" id="ll_edit_branch" value="">
                            <div class="input-icon">
                                <i class="bi bi-building"></i>
                                <input type="text" id="ll_edit_branch_label" class="form-control" value="" readonly disabled>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-bar"><i class="bi bi-bullseye"></i> Lead Information</div>
                    <div class="field-grid">
                        <div class="field">
                            <label class="form-label" for="ll_edit_product">Product</label>
                            <select name="product" id="ll_edit_product"
                                    class="form-select js-select2"
                                    data-placeholder="Select product" data-allow-clear="true">
                                <option value=""></option>
                                @foreach($products as $p)
                                    <option value="{{ $p->product_name }}">{{ $p->product_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-bar"><i class="bi bi-cash-coin"></i> Loan Details</div>
                    <div class="field-grid">
                        <div class="field">
                            <label class="form-label" for="ll_edit_loan_amount">Loan Amount</label>
                            <div class="input-icon">
                                <span class="rupee">Rs.</span>
                                <input type="text" inputmode="decimal" data-decimals="2" name="loan_amount"
                                       id="ll_edit_loan_amount" class="form-control js-decimal"
                                       placeholder="Enter loan amount">
                            </div>
                        </div>
                        <div class="field">
                            <label class="form-label" for="ll_edit_notes">Notes</label>
                            <div class="input-icon textarea-icon">
                                <i class="bi bi-file-text"></i>
                                <textarea name="notes" id="ll_edit_notes" class="form-control" rows="3"
                                          placeholder="Add remarks, customer response, or next steps..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-save"><i class="bi bi-floppy"></i> Save changes</button>
            </div>
        </form>
    </div>
</div>

{{-- Update status — right side card --}}
<div class="ll-status-backdrop" id="llStatusBackdrop" hidden></div>
<aside class="ll-status-drawer" id="llStatusLeadModal" aria-hidden="true" aria-labelledby="llStatusLeadTitle">
    <form method="POST" id="llStatusLeadForm" style="display:flex;flex-direction:column;height:100%;min-height:0;">
        @csrf
        <div class="ll-drawer-head">
            <div class="modal-title-wrap">
                <span class="modal-icon"><i class="bi bi-signpost-2"></i></span>
                <div>
                    <h5 class="modal-title" id="llStatusLeadTitle">Update Lead Status</h5>
                    <div class="modal-sub" id="llStatusLeadSub">Move this lead to the next workflow stage.</div>
                </div>
            </div>
            <button type="button" class="modal-close js-ll-status-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="ll-drawer-body">
            <div class="ll-cust-card" id="ll_status_customer_card">
                <div class="ll-cust-top">
                    <span class="ll-cust-avatar" id="ll_status_avatar">?</span>
                    <div class="ll-cust-meta">
                        <div class="ll-cust-name" id="ll_status_customer_name">—</div>
                        <div class="ll-cust-ref" id="ll_status_ref">—</div>
                    </div>
                </div>
                <div class="ll-cust-rows">
                    <div class="ll-cust-row"><i class="bi bi-telephone"></i><span id="ll_status_mobile">—</span></div>
                    <div class="ll-cust-row"><i class="bi bi-building"></i><span id="ll_status_branch">—</span></div>
                    <div class="ll-cust-row"><i class="bi bi-person-badge"></i><span id="ll_status_assignee">—</span></div>
                    <div class="ll-cust-row" id="ll_status_amount_row" style="display:none;"><i class="bi bi-cash-coin"></i><span id="ll_status_amount">—</span></div>
                </div>
                <div class="ll-cust-badges" id="ll_status_badges"></div>
            </div>

            <div class="ll-section-label">Workflow</div>
            <div class="current-status-box mb-3">
                <div>
                    <div class="label">Current status</div>
                    <div id="ll_status_current_wrap" class="mt-1"></div>
                </div>
            </div>
            <div class="field mb-3" id="ll_status_move_wrap">
                <label class="form-label" for="ll_status_to_status">Move to <span class="req">*</span></label>
                <select name="to_status" id="ll_status_to_status" class="form-select js-select2 no-select2"
                        data-select2-skip="1" data-placeholder="Select status" data-search="false" required>
                    <option value="">Select status</option>
                </select>
            </div>
            <div class="field mb-3" id="ll_status_follow_wrap" style="display:none;">
                <label class="form-label" for="ll_status_follow_up">Follow-up <span class="req" id="ll_status_follow_req">*</span></label>
                <div class="input-icon">
                    <i class="bi bi-calendar3"></i>
                    <input type="text" name="follow_up_at" id="ll_status_follow_up"
                           class="form-control js-datetimepicker" data-min-date="today"
                           placeholder="dd-mm-yyyy --:--" autocomplete="off">
                </div>
                <div class="field-error" id="ll_status_follow_err" style="display:none;color:#dc2626;font-size:.76rem;font-weight:600;margin-top:4px;"></div>
                <div class="form-text" id="ll_status_follow_hint">Required for Appointment Fixed / Future Prospect.</div>
            </div>
            <div class="field mb-3">
                <label class="form-label" for="ll_status_product">Product</label>
                <select name="product" id="ll_status_product" class="form-select js-select2 no-select2"
                        data-select2-skip="1" data-placeholder="Select product" data-allow-clear="false" data-search="false">
                    <option value=""></option>
                    @foreach($products as $p)
                        <option value="{{ $p->product_name }}">{{ $p->product_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field mb-3" id="ll_status_consent_wrap">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" name="consent_recorded" value="1" id="ll_status_consent">
                    <label class="form-check-label" for="ll_status_consent">Consent recorded <span class="req d-none" id="ll_status_consent_req">*</span></label>
                </div>
                <div class="form-text" id="ll_status_consent_hint" style="display:none;">Required when moving to Qualified.</div>
            </div>
            <div class="field mb-3" id="ll_status_closure_wrap" style="display:none;">
                <label class="form-label" for="ll_status_closure">Closure reason <span class="req">*</span></label>
                <div class="input-icon">
                    <i class="bi bi-x-octagon"></i>
                    <input name="closure_reason" id="ll_status_closure" class="form-control" placeholder="Required when closing">
                </div>
            </div>
            <div class="field mb-3">
                <label class="form-label" for="ll_status_note">Note</label>
                <textarea name="note" id="ll_status_note" class="form-control" rows="3" maxlength="2000"
                          placeholder="Optional remarks for this status change..."></textarea>
            </div>
            <div class="ll-status-hint">
                <i class="bi bi-info-circle"></i>
                <span>After BM Allocation, move to <strong>Contact Pending</strong> / <strong>Appointment Fixed</strong>. Choosing <strong>Create Case</strong> creates the case.</span>
            </div>
        </div>
        <div class="ll-drawer-foot">
            <button type="button" class="btn-cancel js-ll-status-close">Cancel</button>
            <button type="submit" class="btn-save" id="ll_status_submit"><i class="bi bi-check2"></i> Apply</button>
        </div>
    </form>
</aside>

{{-- Add note --}}
<div class="modal fade ll-lead-modal" id="llNoteLeadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="llNoteLeadForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-journal-plus"></i></span>
                    <div>
                        <h5 class="modal-title">Add Note</h5>
                        <div class="modal-sub" id="llNoteLeadSub">Notes are saved in the lead activity log.</div>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Note <span class="text-danger">*</span></label>
                <textarea name="note" id="ll_note_body" class="form-control" rows="4" required maxlength="2000"
                          placeholder="Add follow-up remarks, customer response, or next steps..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn-save"><i class="bi bi-check2"></i> Save note</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    // Lightweight action tooltips (Bootstrap Tooltip is not bundled in this app)
    (function initLlActionTips() {
        let tipEl = null;
        let showTimer = null;

        function ensureTip() {
            if (tipEl) return tipEl;
            tipEl = document.createElement('div');
            tipEl.className = 'll-action-tip';
            tipEl.setAttribute('role', 'tooltip');
            document.body.appendChild(tipEl);
            return tipEl;
        }

        function hideTip() {
            if (showTimer) {
                clearTimeout(showTimer);
                showTimer = null;
            }
            if (tipEl) tipEl.classList.remove('is-on');
        }

        function showTip(anchor) {
            const text = (anchor.getAttribute('data-tip') || anchor.getAttribute('aria-label') || '').trim();
            if (!text) return;
            const tip = ensureTip();
            tip.textContent = text;
            tip.classList.remove('is-on');
            tip.style.visibility = 'hidden';
            tip.style.display = 'block';
            const rect = anchor.getBoundingClientRect();
            const tipW = tip.offsetWidth || 0;
            const tipH = tip.offsetHeight || 0;
            tip.style.left = Math.round(rect.left + rect.width / 2 - tipW / 2) + 'px';
            tip.style.top = Math.round(rect.top - tipH - 10) + 'px';
            tip.style.visibility = '';
            showTimer = setTimeout(function () {
                tip.classList.add('is-on');
            }, 60);
        }

        document.addEventListener('mouseover', function (e) {
            const anchor = e.target.closest('.ll-page [data-tip]');
            if (!anchor) return;
            showTip(anchor);
        });
        document.addEventListener('mouseout', function (e) {
            const anchor = e.target.closest('.ll-page [data-tip]');
            if (!anchor) return;
            const to = e.relatedTarget;
            if (to && anchor.contains(to)) return;
            hideTip();
        });
        document.addEventListener('focusin', function (e) {
            const anchor = e.target.closest('.ll-page [data-tip]');
            if (anchor) showTip(anchor);
        });
        document.addEventListener('focusout', function (e) {
            const anchor = e.target.closest('.ll-page [data-tip]');
            if (anchor) hideTip();
        });
        document.addEventListener('scroll', hideTip, true);
        window.addEventListener('resize', hideTip);
    })();

    const dispositionEl = document.getElementById('create_disposition');
    const leadTypeEl = document.getElementById('create_lead_type');
    const followUpEl = document.getElementById('create_follow_up_at');
    const followReq = document.getElementById('create_follow_req');
    function syncCreateDisposition() {
        if (!dispositionEl || !leadTypeEl) return;
        const opt = dispositionEl.options[dispositionEl.selectedIndex];
        const mapsTo = (opt && opt.getAttribute('data-maps-to-lead-type')) || 'immediate';
        const leadType = mapsTo === 'future' ? 'future' : 'immediate';
        leadTypeEl.value = leadType;
        if (followUpEl) followUpEl.required = leadType === 'future';
        if (followReq) followReq.style.display = leadType === 'future' ? '' : 'none';
    }
    dispositionEl?.addEventListener('change', syncCreateDisposition);
    if (window.jQuery) {
        window.jQuery(document).on('change select2:select select2:clear', '#create_disposition', syncCreateDisposition);
    }
    syncCreateDisposition();

    function stampCreateFollowUpNow() {
        if (!followUpEl) return;
        const d = new Date();
        const pad = function (n) { return String(n).padStart(2, '0'); };
        // Match flatpickr / VRM datetime value format: Y-m-d H:i
        const nowStr = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate())
            + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
        if (followUpEl._flatpickr) followUpEl._flatpickr.setDate(nowStr, true);
        else followUpEl.value = nowStr;
    }

    function resetCreateLeadForm() {
        const form = document.getElementById('createLeadForm');
        if (!form) return;
        const clearIds = [
            'create_customer_name', 'create_mobile', 'create_email', 'create_loan_amount',
            'create_notes', 'create_channel_partner', 'create_follow_up_at'
        ];
        clearIds.forEach(function (id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.value = '';
            if (el._flatpickr) el._flatpickr.clear();
        });
        const consent = document.getElementById('consent_recorded');
        if (consent) consent.checked = false;
        const matchBox = document.getElementById('create_party_matches');
        if (matchBox) { matchBox.style.display = 'none'; matchBox.innerHTML = ''; }

        const preferredDisp = @json($defaultDisposition);
        if (dispositionEl) {
            dispositionEl.value = preferredDisp || '';
            if (window.jQuery) window.jQuery(dispositionEl).val(preferredDisp || null).trigger('change');
        }
        ['create_product', 'create_goal_org_unit_id'].forEach(function (id) {
            const el = document.getElementById(id);
            if (!el || el.tagName !== 'SELECT' || el.disabled) return;
            const keepBranch = id === 'create_goal_org_unit_id' ? @json((string) ($defaultBranchId ?? '')) : '';
            el.value = keepBranch;
            if (window.jQuery) window.jQuery(el).val(keepBranch || null).trigger('change');
        });
        stampCreateFollowUpNow();
        syncCreateDisposition();
    }

    document.getElementById('btnClearCreateLead')?.addEventListener('click', resetCreateLeadForm);

    const createLeadModalEl = document.getElementById('createLeadModal');
    createLeadModalEl?.addEventListener('shown.bs.modal', function () {
        syncCreateDisposition();
        if (!@json($errors->has('follow_up_at'))) {
            stampCreateFollowUpNow();
        }
    });

    const mobileEl = document.getElementById('create_mobile');
    const matchBox = document.getElementById('create_party_matches');
    let matchTimer = null;
    function renderMatches(data) {
        if (!matchBox) return;
        const leads = (data && data.leads) || [];
        const cases = (data && data.cases) || [];
        if (!leads.length && !cases.length) {
            matchBox.style.display = 'none';
            matchBox.innerHTML = '';
            return;
        }
        const bits = [];
        leads.slice(0, 3).forEach(function (l) {
            bits.push('<a href="' + l.url + '" target="_blank" rel="noopener">' + (l.ref_no || 'Lead') + '</a> · ' + (l.status || ''));
        });
        cases.slice(0, 3).forEach(function (c) {
            bits.push('<a href="' + c.url + '" target="_blank" rel="noopener">' + (c.case_no || 'Case') + '</a> · ' + (c.status || ''));
        });
        matchBox.innerHTML = 'Possible duplicates: ' + bits.join(' · ');
        matchBox.style.display = '';
    }
    function fetchMatches() {
        if (!mobileEl || !matchBox) return;
        const mobile = (mobileEl.value || '').trim();
        if (mobile.replace(/\D+/g, '').length < 8) {
            matchBox.style.display = 'none';
            matchBox.innerHTML = '';
            return;
        }
        const url = @json(route('goal.leads.party-matches')) + '?mobile=' + encodeURIComponent(mobile);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) { if (data) renderMatches(data); })
            .catch(function () {});
    }
    mobileEl?.addEventListener('input', function () {
        clearTimeout(matchTimer);
        matchTimer = setTimeout(fetchMatches, 400);
    });
    mobileEl?.addEventListener('blur', fetchMatches);

    @if(!empty($openCreate) && $canCreate)
    const modalEl = document.getElementById('createLeadModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
    @endif

    function setVal(id, value) {
        const el = document.getElementById(id);
        if (!el) return;
        const v = value == null ? '' : String(value);
        if (el.tagName === 'SELECT' && v && !Array.from(el.options).some(function (o) { return o.value === v; })) {
            el.add(new Option(v, v, true, true));
        }
        el.value = v;
        if (window.jQuery && window.jQuery.fn.select2 && window.jQuery(el).hasClass('select2-hidden-accessible')) {
            window.jQuery(el).val(v || null).trigger('change');
        }
    }

    function normalizeFollowUpValue(raw) {
        let v = String(raw || '').trim();
        if (!v) return '';
        const dm = v.match(/^(\d{2})-(\d{2})-(\d{4})(?:\s+(\d{2}):(\d{2}))?$/);
        if (dm) {
            v = dm[3] + '-' + dm[2] + '-' + dm[1] + (dm[4] ? (' ' + dm[4] + ':' + dm[5]) : '');
        }
        return v;
    }

    function isPastFollowUp(raw) {
        const v = normalizeFollowUpValue(raw);
        if (!v) return false;
        const dt = new Date(v.replace(' ', 'T'));
        if (Number.isNaN(dt.getTime())) return false;
        const startToday = new Date();
        startToday.setHours(0, 0, 0, 0);
        return dt < startToday;
    }

    function setFollowUpVal(id, value) {
        const el = document.getElementById(id);
        if (!el) return;
        let v = normalizeFollowUpValue(value);
        if (isPastFollowUp(v)) v = '';
        if (el._flatpickr) {
            if (v) el._flatpickr.setDate(v, true);
            else el._flatpickr.clear();
            return;
        }
        el.value = v;
        if (window.IsarvaDatepicker && typeof window.IsarvaDatepicker.initOne === 'function') {
            window.IsarvaDatepicker.initOne(el);
            if (el._flatpickr) {
                if (v) el._flatpickr.setDate(v, true);
                else el._flatpickr.clear();
            }
        }
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function statusTone(status) {
        const s = String(status || '').toLowerCase();
        if (s.indexOf('closed') !== -1 || s.indexOf('lost') !== -1) return 'closed';
        if (s.indexOf('future') !== -1) return 'future';
        if (s.indexOf('assigned') !== -1 || s.indexOf('contact') !== -1 || s.indexOf('qualified') !== -1 || s.indexOf('appointment') !== -1) return 'assigned';
        if (s.indexOf('pending') !== -1) return 'pending';
        if (s.indexOf('document') !== -1 || s.indexOf('bank') !== -1 || s.indexOf('ready') !== -1 || s.indexOf('create case') !== -1) return 'active';
        return '';
    }

    const llLeadNextById = @json($leadNextById ?? []);

    function syncLlStatusFields() {
        const to = (document.getElementById('ll_status_to_status')?.value || '');
        const followWrap = document.getElementById('ll_status_follow_wrap');
        const closureWrap = document.getElementById('ll_status_closure_wrap');
        const followInput = document.getElementById('ll_status_follow_up');
        const closureInput = document.getElementById('ll_status_closure');
        const consentReq = document.getElementById('ll_status_consent_req');
        const consentHint = document.getElementById('ll_status_consent_hint');
        const needFollow = to === 'Future Prospect' || to === 'Appointment Fixed';
        const productEl = document.getElementById('ll_status_product');
        if (followWrap) followWrap.style.display = needFollow ? '' : 'none';
        if (closureWrap) closureWrap.style.display = to === 'Closed / Lost' ? '' : 'none';
        if (followInput) followInput.required = needFollow;
        if (closureInput) {
            closureInput.required = to === 'Closed / Lost';
            if (to !== 'Closed / Lost') closureInput.value = '';
        }
        if (productEl) productEl.required = to === 'Create Case';
        const needConsent = to === 'Qualified';
        if (consentReq) consentReq.classList.toggle('d-none', !needConsent);
        if (consentHint) consentHint.style.display = needConsent ? '' : 'none';
        clearLlStatusFollowError();
    }

    function setLlStatusFollowError(msg) {
        const wrap = document.getElementById('ll_status_follow_wrap');
        const input = document.getElementById('ll_status_follow_up');
        const err = document.getElementById('ll_status_follow_err');
        const altInput = input && input._flatpickr ? input._flatpickr.altInput : null;
        if (wrap) wrap.classList.toggle('is-invalid', !!msg);
        if (input) {
            input.classList.toggle('is-invalid', !!msg);
            input.style.borderColor = msg ? '#dc2626' : '';
        }
        if (altInput) {
            altInput.classList.toggle('is-invalid', !!msg);
            altInput.style.borderColor = msg ? '#dc2626' : '';
        }
        if (err) {
            err.textContent = msg || '';
            err.style.display = msg ? 'block' : 'none';
            err.classList.toggle('show', !!msg);
        }
    }

    function clearLlStatusFollowError() {
        setLlStatusFollowError('');
    }

    (function bindLlStatusValidation() {
        const statusForm = document.getElementById('llStatusLeadForm');
        const followInput = document.getElementById('ll_status_follow_up');
        if (followInput) {
            followInput.addEventListener('change', clearLlStatusFollowError);
            followInput.addEventListener('input', clearLlStatusFollowError);
        }
        if (statusForm) {
            statusForm.setAttribute('novalidate', 'novalidate');
            statusForm.addEventListener('submit', function (e) {
                const to = (document.getElementById('ll_status_to_status')?.value || '').trim();
                const needFollow = to === 'Future Prospect' || to === 'Appointment Fixed';
                const val = (followInput?.value || '').trim();
                if (needFollow && val === '') {
                    e.preventDefault();
                    e.stopPropagation();
                    setLlStatusFollowError('Appointment / follow-up date and time is required.');
                    const focusEl = (followInput && followInput._flatpickr && followInput._flatpickr.altInput)
                        ? followInput._flatpickr.altInput
                        : followInput;
                    if (focusEl) focusEl.focus();
                    return;
                }
                clearLlStatusFollowError();
            });
        }
    })();

    function rebuildStatusMoveToOptions(next, modalEl) {
        const toEl = document.getElementById('ll_status_to_status');
        const moveWrap = document.getElementById('ll_status_move_wrap');
        const submitBtn = document.getElementById('ll_status_submit');
        if (!toEl) return;
        const $ = window.jQuery;
        const $to = $ ? $(toEl) : null;
        if ($to && $to.hasClass('select2-hidden-accessible')) {
            $to.select2('destroy');
        }
        toEl.classList.remove('no-select2');
        toEl.removeAttribute('data-select2-skip');

        const options = Array.isArray(next) ? next.slice() : [];
        toEl.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = options.length ? 'Select status' : 'No transitions available';
        toEl.appendChild(placeholder);
        options.forEach(function (s) {
            const opt = document.createElement('option');
            opt.value = s;
            opt.textContent = s;
            toEl.appendChild(opt);
        });
        toEl.value = options.length === 1 ? options[0] : '';
        if (moveWrap) moveWrap.style.display = options.length ? '' : 'none';
        if (submitBtn) submitBtn.disabled = !options.length;

        const parent = modalEl || document.getElementById('llStatusLeadModal') || document.body;
        if ($ && $.fn.select2) {
            $to.select2({
                width: '100%',
                dropdownParent: $(parent),
                minimumResultsForSearch: Infinity,
                placeholder: 'Select status',
                allowClear: false
            });
            $to.val(toEl.value || null).trigger('change');
        }
        syncLlStatusFields();
    }

    function initSelectInModal(el, modalEl, value) {
        if (!el) return;
        const $ = window.jQuery;
        if ($ && $(el).hasClass('select2-hidden-accessible')) {
            $(el).select2('destroy');
        }
        el.classList.remove('no-select2');
        el.removeAttribute('data-select2-skip');
        const parent = modalEl || document.body;
        if (window.IsarvaSelect2 && typeof window.IsarvaSelect2.initOne === 'function') {
            window.IsarvaSelect2.initOne(el, parent);
        } else if ($ && $.fn.select2) {
            const allowClearAttr = el.getAttribute('data-allow-clear');
            const allowClear = allowClearAttr === null
                ? !!el.querySelector('option[value=""]')
                : allowClearAttr !== 'false';
            const searchMode = el.getAttribute('data-search');
            $(el).select2({
                width: '100%',
                dropdownParent: $(parent),
                allowClear: allowClear,
                placeholder: el.getAttribute('data-placeholder') || '',
                minimumResultsForSearch: (searchMode === 'false' || searchMode === '0') ? Infinity : 0
            });
        }
        if ($) {
            $(el).val(value || null).trigger('change');
        } else {
            el.value = value || '';
        }
    }

    function openLlStatusDrawer() {
        const drawer = document.getElementById('llStatusLeadModal');
        const backdrop = document.getElementById('llStatusBackdrop');
        if (!drawer) return;
        if (drawer.parentElement !== document.body) document.body.appendChild(drawer);
        if (backdrop && backdrop.parentElement !== document.body) document.body.appendChild(backdrop);
        if (backdrop) {
            backdrop.hidden = false;
            requestAnimationFrame(function () { backdrop.classList.add('is-open'); });
        }
        drawer.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(function () { drawer.classList.add('is-open'); });
        document.body.classList.add('ll-status-open');
        drawer.dispatchEvent(new CustomEvent('shown.ll.status', { bubbles: true }));
    }

    function closeLlStatusDrawer() {
        const drawer = document.getElementById('llStatusLeadModal');
        const backdrop = document.getElementById('llStatusBackdrop');
        if (drawer) {
            drawer.classList.remove('is-open');
            drawer.setAttribute('aria-hidden', 'true');
        }
        if (backdrop) {
            backdrop.classList.remove('is-open');
            setTimeout(function () {
                if (backdrop && !backdrop.classList.contains('is-open')) backdrop.hidden = true;
            }, 220);
        }
        document.body.classList.remove('ll-status-open');
    }

    document.addEventListener('click', function (e) {
        const editBtn = e.target.closest('.btn-ll-edit');
        if (editBtn) {
            e.preventDefault();
            const form = document.getElementById('llEditLeadForm');
            const modal = document.getElementById('llEditLeadModal');
            if (!form || !modal || typeof bootstrap === 'undefined') return;
            form.action = editBtn.getAttribute('data-update-url') || '';
            document.getElementById('llEditLeadSub').textContent =
                'Update details for ' + (editBtn.getAttribute('data-ref') || 'this lead') + '.';

            setVal('ll_edit_customer_name', editBtn.getAttribute('data-customer'));
            setVal('ll_edit_mobile', editBtn.getAttribute('data-mobile'));
            setVal('ll_edit_email', editBtn.getAttribute('data-email'));
            setVal('ll_edit_lead_type', editBtn.getAttribute('data-lead-type') || 'immediate');
            setVal('ll_edit_product', editBtn.getAttribute('data-product'));
            setVal('ll_edit_loan_amount', editBtn.getAttribute('data-loan-amount'));
            setVal('ll_edit_source', editBtn.getAttribute('data-source') || @json($defaultSourceName));

            const branchId = editBtn.getAttribute('data-branch-id') || '';
            const branchName = editBtn.getAttribute('data-branch-name') || '';
            setVal('ll_edit_branch', branchId);
            const branchLabel = document.getElementById('ll_edit_branch_label');
            if (branchLabel) {
                branchLabel.value = branchName || branchId || 'Your branch';
            }

            const disposition = (editBtn.getAttribute('data-disposition') || '').trim();
            setVal('ll_edit_disposition', disposition);
            const dispositionLabel = document.getElementById('ll_edit_disposition_label');
            if (dispositionLabel) dispositionLabel.value = disposition || 'Not set';
            setVal('ll_edit_notes', '');

            const productEl = document.getElementById('ll_edit_product');
            const onShown = function () {
                modal.removeEventListener('shown.bs.modal', onShown);
                initSelectInModal(productEl, modal, editBtn.getAttribute('data-product'));
            };
            modal.addEventListener('shown.bs.modal', onShown);
            bootstrap.Modal.getOrCreateInstance(modal).show();
            return;
        }

        const statusBtn = e.target.closest('.btn-ll-status');
        if (statusBtn) {
            e.preventDefault();
            const form = document.getElementById('llStatusLeadForm');
            const drawer = document.getElementById('llStatusLeadModal');
            if (!form || !drawer) return;
            form.action = statusBtn.getAttribute('data-transition-url') || '';

            const ref = statusBtn.getAttribute('data-ref') || 'this lead';
            const customer = (statusBtn.getAttribute('data-customer') || '').trim() || 'Customer';
            document.getElementById('llStatusLeadSub').textContent = 'Update status for ' + ref + '.';

            const initials = (function (name) {
                const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                if (!parts.length) return '?';
                return ((parts[0][0] || '') + (parts[1] ? parts[1][0] : '')).toUpperCase() || '?';
            })(customer);

            const setText = function (id, value, fallback) {
                const el = document.getElementById(id);
                if (el) el.textContent = (value && String(value).trim()) ? String(value).trim() : (fallback || '—');
            };
            setText('ll_status_avatar', initials, '?');
            setText('ll_status_customer_name', customer, '—');
            setText('ll_status_ref', ref, '—');
            setText('ll_status_mobile', statusBtn.getAttribute('data-mobile'), 'No mobile');
            setText('ll_status_branch', statusBtn.getAttribute('data-branch-name'), 'No branch');
            const assignee = (statusBtn.getAttribute('data-assignee') || '').trim();
            const assigneeRole = (statusBtn.getAttribute('data-assignee-role') || '').trim();
            setText(
                'll_status_assignee',
                assignee ? (assignee + (assigneeRole ? ' · ' + assigneeRole : '')) : '',
                'Unassigned'
            );
            const amount = (statusBtn.getAttribute('data-amount') || '').trim();
            const amountRow = document.getElementById('ll_status_amount_row');
            if (amountRow) amountRow.style.display = amount ? '' : 'none';
            if (amount) setText('ll_status_amount', 'Rs. ' + amount, '—');

            const current = statusBtn.getAttribute('data-current-status') || '';
            const statusToneClass = statusBtn.getAttribute('data-status-tone') || statusTone(current);
            const source = (statusBtn.getAttribute('data-source') || '').trim();
            const sourceTone = statusBtn.getAttribute('data-source-tone') || 'manual';
            const product = (statusBtn.getAttribute('data-product') || '').trim();
            const disposition = (statusBtn.getAttribute('data-disposition') || '').trim();
            const badges = document.getElementById('ll_status_badges');
            if (badges) {
                const bits = [];
                if (current) bits.push('<span class="status-pill ' + escapeHtml(statusToneClass) + '"><i class="bi bi-flag"></i> ' + escapeHtml(current) + '</span>');
                if (source) bits.push('<span class="source-pill ' + escapeHtml(sourceTone) + '"><i class="bi bi-broadcast"></i> ' + escapeHtml(source) + '</span>');
                if (product) bits.push('<span class="product-pill"><i class="bi bi-box-seam"></i> ' + escapeHtml(product) + '</span>');
                if (disposition) bits.push('<span class="disp-pill"><i class="bi bi-tag"></i> ' + escapeHtml(disposition) + '</span>');
                if (!assignee) bits.push('<span class="assign-pill empty"><i class="bi bi-person-x"></i> Unassigned</span>');
                badges.innerHTML = bits.join('');
            }

            const currentWrap = document.getElementById('ll_status_current_wrap');
            if (currentWrap) {
                currentWrap.innerHTML = '<span class="status-pill ' + statusToneClass + '">' + escapeHtml(current || '-') + '</span>';
            }
            const consent = document.getElementById('ll_status_consent');
            if (consent) consent.checked = statusBtn.getAttribute('data-consent') === '1';
            setFollowUpVal('ll_status_follow_up', statusBtn.getAttribute('data-follow-up'));
            setVal('ll_status_closure', '');
            setVal('ll_status_note', '');

            const leadId = String(statusBtn.getAttribute('data-lead-id') || '');
            const next = llLeadNextById[leadId] || llLeadNextById[Number(leadId)] || [];
            const productEl = document.getElementById('ll_status_product');

            const onShown = function () {
                drawer.removeEventListener('shown.ll.status', onShown);
                rebuildStatusMoveToOptions(next, drawer);
                initSelectInModal(productEl, drawer, product);
            };
            drawer.addEventListener('shown.ll.status', onShown);
            openLlStatusDrawer();
            return;
        }

        const noteBtn = e.target.closest('.btn-ll-note');
        if (noteBtn) {
            e.preventDefault();
            const form = document.getElementById('llNoteLeadForm');
            const modal = document.getElementById('llNoteLeadModal');
            if (!form || !modal || typeof bootstrap === 'undefined') return;
            form.action = noteBtn.getAttribute('data-note-url') || '';
            document.getElementById('llNoteLeadSub').textContent =
                'Add a note on ' + (noteBtn.getAttribute('data-ref') || 'this lead') + '. Saved in activity log.';
            setVal('ll_note_body', '');
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });

    document.getElementById('ll_status_to_status')?.addEventListener('change', syncLlStatusFields);
    if (window.jQuery) {
        window.jQuery(document).on('change', '#ll_status_to_status', syncLlStatusFields);
    }

    document.querySelectorAll('.js-ll-status-close').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            closeLlStatusDrawer();
        });
    });
    document.getElementById('llStatusBackdrop')?.addEventListener('click', closeLlStatusDrawer);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.body.classList.contains('ll-status-open')) {
            closeLlStatusDrawer();
        }
    });
})();
</script>
@endpush
