{{-- Shared masters hub styles (Banks / Purposes / Sources / Dispositions) --}}
<style>
.ms-page{color:#1e293b}
.ms-page .page-hero{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:1rem}
.ms-page .hero-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.ms-page .breadcrumb-ms{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0 0 8px;padding:0;list-style:none;font-size:.78rem;color:#64748b}
.ms-page .breadcrumb-ms a{color:var(--theme-primary);text-decoration:none;font-weight:600}
.ms-page .page-title{font-size:1.55rem;font-weight:800;color:#0f172a;margin:0;line-height:1.2}
.ms-page .page-sub{color:#64748b;font-size:.9rem;margin-top:4px}
.ms-page .btn-ms-primary{
    height:40px;border-radius:10px;border:1px solid transparent !important;
    background:var(--theme-primary) !important;color:#fff !important;
    padding:0 16px;font-weight:700;font-size:.88rem;
    display:inline-flex;align-items:center;gap:7px;
    box-shadow:0 8px 18px var(--theme-primary-ring);
}
.ms-page .btn-ms-primary:hover{background:var(--theme-primary-hover) !important;color:#fff !important}
.ms-page .btn-ms-ghost{
    height:40px;border-radius:10px;border:1px solid #cbd5e1 !important;
    background:#fff !important;color:#334155 !important;padding:0 16px;font-weight:600;font-size:.88rem;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;cursor:pointer;
}
.ms-page .btn-ms-ghost:hover{background:#f8fafc !important;border-color:#94a3b8 !important;color:#0f172a !important}
.ms-page .kpi-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:.9rem}
.ms-page .kpi-row.cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}
.ms-page .stat-tile{
    --tile-ink:#2563eb;--tile-soft:#dbeafe;--tile-wave:#93c5fd;
    position:relative;overflow:hidden;border:1px solid #e8edf5;border-radius:14px;
    padding:.75rem .9rem;background:#fff;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 8px 18px rgba(148,163,184,.12);
    display:flex;align-items:center;gap:.85rem;
}
.ms-page .stat-tile::after{
    content:"";position:absolute;right:-12px;bottom:-22px;width:72px;height:56px;
    background:radial-gradient(ellipse at center,var(--tile-wave) 0%,transparent 70%);opacity:.45;pointer-events:none;
}
.ms-page .stat-tile.tone-blue{--tile-ink:#2563eb;--tile-soft:#dbeafe;--tile-wave:#93c5fd}
.ms-page .stat-tile.tone-green{--tile-ink:#16a34a;--tile-soft:#dcfce7;--tile-wave:#86efac}
.ms-page .stat-tile.tone-slate{--tile-ink:#64748b;--tile-soft:#f1f5f9;--tile-wave:#cbd5e1}
.ms-page .stat-tile.tone-orange{--tile-ink:#ea580c;--tile-soft:#ffedd5;--tile-wave:#fdba74}
.ms-page .stat-icon{
    width:40px;height:40px;border-radius:12px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--tile-soft);color:var(--tile-ink);font-size:1.05rem;position:relative;z-index:1;
}
.ms-page .stat-meta{position:relative;z-index:1}
.ms-page .stat-value{margin:0;font-size:1.55rem;font-weight:800;color:#0f172a;line-height:1}
.ms-page .stat-label{margin:5px 0 0;font-size:.82rem;font-weight:600;color:#64748b}
.ms-page .table-card{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;
    box-shadow:0 10px 28px rgba(148,163,184,.12);margin-bottom:1rem;overflow:hidden;
}
.ms-page .table-card-head{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;
    padding:.85rem 1.15rem;border-bottom:1px solid #eef2f7;
}
.ms-page .table-card-head h5{margin:0;font-size:1.05rem;font-weight:800;display:inline-flex;align-items:center;gap:8px}
.ms-page .table-card-head h5 i{color:var(--theme-primary)}
.ms-page .head-sub{margin:3px 0 0;font-size:.8rem;color:#64748b}
.ms-page .head-tools{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.ms-page .head-badge{
    display:inline-flex;align-items:center;gap:5px;padding:.28rem .7rem;border-radius:999px;
    background:#eff6ff;color:#1d4ed8;font-size:.74rem;font-weight:700;
}
.ms-page .ms-dt-search{position:relative;min-width:220px}
.ms-page .ms-dt-search > i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none}
.ms-page .ms-dt-search .form-control{
    min-height:36px;height:36px;border-radius:10px;border:1px solid #d1d5db;
    padding-left:36px;font-size:.85rem;background:#fff;
}
.ms-page .ms-status-wrap{min-width:140px}
.ms-page .ms-status-wrap .select2-container{width:140px !important}
.ms-page .ms-status-wrap .select2-container .select2-selection--single{
    min-height:36px !important;height:36px !important;border-radius:10px !important;
    border:1px solid #d1d5db !important;background:#fff !important;
    display:flex !important;align-items:center;
}
.ms-page .ms-status-wrap .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:34px !important;padding-left:12px !important;padding-right:28px !important;
    font-size:.85rem !important;font-weight:600;color:#334155 !important;
}
.ms-page .ms-status-wrap .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:34px !important;right:6px !important;
}
.ms-page .ms-status-wrap .select2-container--default.select2-container--focus .select2-selection--single,
.ms-page .ms-status-wrap .select2-container--default.select2-container--open .select2-selection--single{
    border-color:var(--theme-300, #99F6E4) !important;
    box-shadow:0 0 0 3px var(--theme-primary-ring, rgba(13,148,136,.28)) !important;
}
.ms-page .ms-table-shell{padding:0}
.ms-page .ms-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;background:#fff}
.ms-page .ms-table-wrap .dataTables_wrapper{width:100%!important;margin:0}
.ms-page table.ms-datatable,
.ms-page table.ms-datatable.dataTable{
    width:100%!important;margin:0!important;border-collapse:separate!important;border-spacing:0!important;
    table-layout:fixed;
}
.ms-page table.ms-datatable thead th{
    font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:#64748b;font-weight:700;
    background:#f1f5f9!important;padding:.48rem .7rem!important;white-space:nowrap;
    border-bottom:1px solid #e2e8f0!important;vertical-align:middle;
}
.ms-page table.ms-datatable thead > tr > th.sorting,
.ms-page table.ms-datatable thead > tr > th.sorting_asc,
.ms-page table.ms-datatable thead > tr > th.sorting_desc{
    padding-right:1.35rem!important;background-position:right .45rem center!important;
}
.ms-page table.ms-datatable tbody td{
    vertical-align:middle;font-size:.84rem;color:#334155;line-height:1.25;
    border-bottom:1px solid #eef2f7!important;padding:.38rem .7rem!important;background:#fff;
}
.ms-page table.ms-datatable tbody tr:hover td{background:#f8fbff!important}
.ms-page table.ms-datatable tbody tr:last-child td{border-bottom:0!important}
.ms-page .col-num{width:48px}
.ms-page .col-sort{width:80px}
.ms-page .col-status{width:118px}
.ms-page .col-actions{width:88px;text-align:center}
.ms-page .name-cell{display:inline-flex;align-items:center;gap:8px;min-width:0;max-width:100%}
.ms-page .name-mark{
    width:28px;height:28px;border-radius:8px;flex-shrink:0;
    background:var(--theme-50, #ecfdf5);color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;
    font-size:.68rem;font-weight:800;letter-spacing:.02em;
}
.ms-page .name-title{font-weight:700;color:#0f172a;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ms-page .name-desc{font-size:.72rem;color:#94a3b8;margin-top:1px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ms-page .sort-chip{
    display:inline-flex;align-items:center;justify-content:center;min-width:32px;
    padding:.1rem .4rem;border-radius:6px;background:#f1f5f9;color:#475569;font-size:.74rem;font-weight:700;
}
.ms-page .type-pill{
    display:inline-flex;align-items:center;padding:.12rem .5rem;border-radius:999px;
    font-size:.7rem;font-weight:700;background:#eff6ff;color:#1d4ed8;
}
.ms-page .type-pill.future{background:#f5f3ff;color:#6d28d9}
.ms-page .type-pill.muted{background:#f1f5f9;color:#64748b}
.ms-page .flag-pill{
    display:inline-flex;align-items:center;gap:4px;padding:.12rem .5rem;border-radius:999px;
    font-size:.7rem;font-weight:700;
}
.ms-page .flag-pill.yes{background:#dcfce7;color:#15803d}
.ms-page .flag-pill.no{background:#f1f5f9;color:#64748b}
.ms-page .status-pill{display:inline-flex;align-items:center;gap:4px;padding:.14rem .5rem;border-radius:999px;font-size:.7rem;font-weight:700}
.ms-page .status-pill.active{background:#dcfce7;color:#15803d}
.ms-page .status-pill.inactive{background:#f1f5f9;color:#64748b}
.ms-page .actions-cell{display:inline-flex;align-items:center;justify-content:center;gap:4px}
.ms-page .action-btn{
    width:28px;height:28px;border-radius:7px;border:1px solid #e2e8f0;background:#fff;color:#475569;
    display:inline-flex;align-items:center;justify-content:center;padding:0;cursor:pointer;font-size:.82rem;text-decoration:none;
}
.ms-page .action-btn:hover{background:#f8fafc;color:var(--theme-primary);border-color:#cbd5e1}
.ms-page .ms-dt-foot{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;
    gap:12px 16px;margin:0;padding:.75rem 1.15rem;
    border-top:1px solid #eef2f7;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);
    color:#64748b;font-size:.84rem;
}
.ms-page .ms-dt-foot .dataTables_info{padding:0;float:none;color:#64748b;font-weight:600}
.ms-page .ms-dt-foot .ms-dt-right{display:inline-flex;flex-wrap:wrap;align-items:center;gap:12px 16px;margin-left:auto}
.ms-page .ms-dt-foot .dataTables_length{float:none;padding:0}
.ms-page .ms-dt-foot .dataTables_length label{
    display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;color:#64748b;font-size:.84rem;
}
.ms-page .ms-dt-foot .dataTables_length select{
    min-height:34px;height:34px;min-width:64px;border-radius:10px;border:1px solid #d1d5db !important;
    padding:0 28px 0 12px;font-size:.84rem;font-weight:600;background-color:#fff !important;color:#0f172a;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' d='M4 6l4 4 4-4'/%3E%3C/svg%3E") !important;
    background-repeat:no-repeat !important;background-position:right 10px center !important;background-size:11px 11px !important;
    appearance:none !important;-webkit-appearance:none !important;cursor:pointer;
}
.ms-page .ms-dt-foot .dataTables_length select:focus{
    border-color:var(--theme-300, #99F6E4) !important;
    box-shadow:0 0 0 3px var(--theme-primary-ring, rgba(13,148,136,.28)) !important;outline:0;
}
.ms-page .ms-dt-foot .dataTables_paginate{float:none;padding:0;margin:0}
.ms-page .ms-dt-foot .paginate_button{
    display:inline-flex!important;align-items:center;justify-content:center;
    min-width:34px;height:34px;margin:0 2px!important;padding:0 .55rem!important;
    border:0!important;border-radius:8px!important;background:transparent!important;
    color:#475569!important;font-weight:600!important;box-shadow:none!important;
}
.ms-page .ms-dt-foot .paginate_button:hover{background:#f1f5f9!important;color:#0f172a!important}
.ms-page .ms-dt-foot .paginate_button.current,
.ms-page .ms-dt-foot .paginate_button.current:hover{background:var(--theme-primary)!important;color:#fff!important}
.ms-page .ms-dt-foot .paginate_button.disabled,
.ms-page .ms-dt-foot .paginate_button.disabled:hover{opacity:.4;background:transparent!important;color:#94a3b8!important;cursor:default}
.ms-page .dataTables_filter{display:none!important}
.ms-page .empty-state{padding:2.5rem 1rem;text-align:center;color:#64748b}
.ms-page .empty-state i{font-size:2rem;display:block;margin-bottom:.6rem;opacity:.45;color:var(--theme-primary)}
.ms-modal.modal{padding:0 !important;overflow:hidden !important;background:transparent !important}
.ms-modal .modal-dialog{position:absolute !important;margin:0 !important;pointer-events:none;max-width:none !important;transform:none !important}
.ms-modal .modal-content{
    pointer-events:auto;display:flex !important;flex-direction:column !important;
    border:0 !important;border-radius:16px !important;overflow:hidden;
    box-shadow:0 24px 48px rgba(15,23,42,.22) !important;
}
.ms-modal .modal-header{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
    padding:1rem 1.15rem;border-bottom:1px solid #eef2f7;background:#fff;
}
.ms-modal .modal-title-wrap{display:flex;align-items:flex-start;gap:12px;min-width:0}
.ms-modal .modal-icon{
    width:40px;height:40px;border-radius:12px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--theme-50, #ecfdf5);color:var(--theme-primary);font-size:1.1rem;
}
.ms-modal .modal-title{margin:0;font-size:1.05rem;font-weight:800;color:#0f172a}
.ms-modal .modal-sub{margin:2px 0 0;font-size:.8rem;color:#64748b}
.ms-modal .modal-close{
    width:32px;height:32px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;padding:0;cursor:pointer;
}
.ms-modal .modal-body{padding:1.1rem 1.15rem;background:#f8fafc}
.ms-modal .modal-body .form-label{font-size:.78rem;font-weight:700;color:#475569;margin-bottom:6px}
.ms-modal .modal-body .form-control,
.ms-modal .modal-body .form-select{min-height:40px;border-radius:10px;border:1px solid #d1d5db;font-size:.9rem;background:#fff}
.ms-modal .field-icon{position:relative}
.ms-modal .field-icon > i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none}
.ms-modal .field-icon .form-control,
.ms-modal .field-icon .form-select{padding-left:38px}
.ms-modal .modal-footer{display:flex;justify-content:flex-end;gap:8px;padding:.9rem 1.15rem;border-top:1px solid #eef2f7;background:#fff}
.ms-modal .btn-ms-cancel{
    height:40px;border-radius:10px;border:1px solid #cbd5e1 !important;
    background:#fff !important;color:#334155 !important;padding:0 16px;font-weight:600;font-size:.88rem;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
}
.ms-modal .btn-ms-save{
    height:40px;border-radius:10px;border:none !important;
    background:var(--theme-primary) !important;color:#fff !important;padding:0 16px;font-weight:700;font-size:.88rem;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
    box-shadow:0 8px 18px var(--theme-primary-ring);
}
@media (min-width:576px){
    .ms-modal .modal-dialog{
        top:50% !important;left:50% !important;
        width:min(640px,calc(100vw - 2rem)) !important;
        transform:translate(-50%,-50%) !important;
    }
}
@media (max-width:991.98px){
    .ms-page .kpi-row.cols-4{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width:575.98px){
    .ms-page.container-fluid{padding:.65rem !important}
    .ms-page .page-title{font-size:1.22rem}
    .ms-page .btn-ms-primary{width:100%;justify-content:center}
    .ms-page .kpi-row,.ms-page .kpi-row.cols-4{grid-template-columns:1fr;gap:8px}
    .ms-page .ms-dt-search{min-width:100%;width:100%}
    .ms-page .head-tools{width:100%}
    .ms-modal .modal-dialog{
        top:auto !important;bottom:0 !important;left:0 !important;right:0 !important;
        width:100% !important;transform:none !important;
    }
    .ms-modal .modal-content{border-radius:16px 16px 0 0 !important;max-height:92vh}
}
</style>
