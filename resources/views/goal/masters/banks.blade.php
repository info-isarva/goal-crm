@extends('layouts.app')

@push('styles')
<style>
.banks-page{color:#1e293b}
.banks-page .page-hero{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:1rem}
.banks-page .hero-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.banks-page .breadcrumb-bk{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0 0 8px;padding:0;list-style:none;font-size:.78rem;color:#64748b}
.banks-page .breadcrumb-bk a{color:var(--theme-primary);text-decoration:none;font-weight:600}
.banks-page .page-title{font-size:1.55rem;font-weight:800;color:#0f172a;margin:0;line-height:1.2}
.banks-page .page-sub{color:#64748b;font-size:.9rem;margin-top:4px}

.banks-page .btn-bk-primary{
    height:40px;border-radius:10px;border:1px solid transparent !important;
    background:var(--theme-primary) !important;color:#fff !important;
    padding:0 16px;font-weight:700;font-size:.88rem;
    display:inline-flex;align-items:center;gap:7px;
    box-shadow:0 8px 18px var(--theme-primary-ring);
}
.banks-page .btn-bk-primary:hover{background:var(--theme-primary-hover) !important;color:#fff !important}
.banks-page .btn-bk-ghost{
    height:40px;border-radius:10px;border:1px solid #cbd5e1 !important;
    background:#fff !important;color:#334155 !important;padding:0 16px;font-weight:600;font-size:.88rem;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;cursor:pointer;
}
.banks-page .btn-bk-ghost:hover{background:#f8fafc !important;border-color:#94a3b8 !important;color:#0f172a !important}

.banks-page .kpi-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:.9rem}
.banks-page .stat-tile{
    --tile-ink:#2563eb;--tile-soft:#dbeafe;--tile-wave:#93c5fd;
    position:relative;overflow:hidden;border:1px solid #e8edf5;border-radius:14px;
    padding:.75rem .9rem;background:#fff;
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 8px 18px rgba(148,163,184,.12);
    display:flex;align-items:center;gap:.85rem;
}
.banks-page .stat-tile::after{
    content:"";position:absolute;right:-12px;bottom:-22px;width:72px;height:56px;
    background:radial-gradient(ellipse at center,var(--tile-wave) 0%,transparent 70%);opacity:.45;pointer-events:none;
}
.banks-page .stat-tile.tone-blue{--tile-ink:#2563eb;--tile-soft:#dbeafe;--tile-wave:#93c5fd}
.banks-page .stat-tile.tone-green{--tile-ink:#16a34a;--tile-soft:#dcfce7;--tile-wave:#86efac}
.banks-page .stat-tile.tone-slate{--tile-ink:#64748b;--tile-soft:#f1f5f9;--tile-wave:#cbd5e1}
.banks-page .stat-icon{
    width:40px;height:40px;border-radius:12px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--tile-soft);color:var(--tile-ink);font-size:1.05rem;position:relative;z-index:1;
}
.banks-page .stat-meta{position:relative;z-index:1}
.banks-page .stat-value{margin:0;font-size:1.55rem;font-weight:800;color:#0f172a;line-height:1}
.banks-page .stat-label{margin:5px 0 0;font-size:.82rem;font-weight:600;color:#64748b}

.banks-page .table-card{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;
    box-shadow:0 10px 28px rgba(148,163,184,.12);margin-bottom:1rem;overflow:hidden;
}
.banks-page .table-card-head{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;
    padding:.85rem 1.15rem;border-bottom:1px solid #eef2f7;
}
.banks-page .table-card-head h5{margin:0;font-size:1.05rem;font-weight:800;display:inline-flex;align-items:center;gap:8px}
.banks-page .table-card-head h5 i{color:var(--theme-primary)}
.banks-page .head-sub{margin:3px 0 0;font-size:.8rem;color:#64748b}
.banks-page .head-tools{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.banks-page .head-badge{
    display:inline-flex;align-items:center;gap:5px;padding:.28rem .7rem;border-radius:999px;
    background:#eff6ff;color:#1d4ed8;font-size:.74rem;font-weight:700;
}
.banks-page .bk-dt-search{position:relative;min-width:220px}
.banks-page .bk-dt-search > i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none}
.banks-page .bk-dt-search .form-control{
    min-height:36px;height:36px;border-radius:10px;border:1px solid #d1d5db;
    padding-left:36px;font-size:.85rem;background:#fff;
}
.banks-page .bk-status-wrap{min-width:140px}
.banks-page .bk-status-wrap .select2-container{width:140px !important}
.banks-page .bk-status-wrap .select2-container .select2-selection--single{
    min-height:36px !important;height:36px !important;border-radius:10px !important;
    border:1px solid #d1d5db !important;background:#fff !important;
    display:flex !important;align-items:center;
}
.banks-page .bk-status-wrap .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:34px !important;padding-left:12px !important;padding-right:28px !important;
    font-size:.85rem !important;font-weight:600;color:#334155 !important;
}
.banks-page .bk-status-wrap .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:34px !important;right:6px !important;
}
.banks-page .bk-status-wrap .select2-container--default.select2-container--focus .select2-selection--single,
.banks-page .bk-status-wrap .select2-container--default.select2-container--open .select2-selection--single{
    border-color:var(--theme-300, #99F6E4) !important;
    box-shadow:0 0 0 3px var(--theme-primary-ring, rgba(13,148,136,.28)) !important;
}
.banks-page .bk-status-wrap .select2-container--default .select2-selection--single .select2-selection__clear{
    margin-right:18px;font-size:1rem;color:#94a3b8;
}
/* Dropdown panel (appended to body) */
.select2-container--open .select2-dropdown.bk-status-dropdown{
    border:1px solid #e2e8f0 !important;border-radius:10px !important;
    box-shadow:0 12px 28px rgba(15,23,42,.14) !important;overflow:hidden;
    margin-top:4px;
}
.select2-container--open .select2-dropdown.bk-status-dropdown .select2-results__option{
    padding:.5rem .75rem;font-size:.85rem;font-weight:600;color:#334155;border-radius:0;
}
.select2-container--open .select2-dropdown.bk-status-dropdown .select2-results__option--highlighted[aria-selected],
.select2-container--open .select2-dropdown.bk-status-dropdown .select2-results__option--highlighted{
    background:var(--theme-primary, #0D9488) !important;color:#fff !important;
}
.select2-container--open .select2-dropdown.bk-status-dropdown .select2-results__option[aria-selected=true]{
    background:var(--theme-50, #F0FDFA);color:var(--theme-primary-hover, #0F766E);
}

.banks-page .bk-table-shell{padding:0}
.banks-page .bk-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;background:#fff}
.banks-page .bk-table-wrap .dataTables_wrapper{width:100%!important;margin:0}
.banks-page table#banksTable,
.banks-page table#banksTable.dataTable{
    width:100%!important;margin:0!important;border-collapse:separate!important;border-spacing:0!important;
    table-layout:fixed;
}
.banks-page table#banksTable thead th{
    font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:#64748b;font-weight:700;
    background:#f1f5f9!important;padding:.48rem .7rem!important;white-space:nowrap;
    border-bottom:1px solid #e2e8f0!important;vertical-align:middle;
}
.banks-page table#banksTable thead > tr > th.sorting,
.banks-page table#banksTable thead > tr > th.sorting_asc,
.banks-page table#banksTable thead > tr > th.sorting_desc{
    padding-right:1.35rem!important;background-position:right .45rem center!important;
}
.banks-page table#banksTable tbody td{
    vertical-align:middle;font-size:.84rem;color:#334155;line-height:1.25;
    border-bottom:1px solid #eef2f7!important;padding:.38rem .7rem!important;background:#fff;
}
.banks-page table#banksTable tbody tr:hover td{background:#f8fbff!important}
.banks-page table#banksTable tbody tr:last-child td{border-bottom:0!important}

.banks-page .col-num{width:48px}
.banks-page .col-code{width:110px}
.banks-page .col-sort{width:80px}
.banks-page .col-status{width:118px}
.banks-page .col-actions{width:72px;text-align:center}

.banks-page .bank-cell{display:inline-flex;align-items:center;gap:8px;min-width:0;max-width:100%}
.banks-page .bank-mark{
    width:28px;height:28px;border-radius:8px;flex-shrink:0;
    background:var(--theme-50, #ecfdf5);color:var(--theme-primary);
    display:inline-flex;align-items:center;justify-content:center;
    font-size:.68rem;font-weight:800;letter-spacing:.02em;
}
.banks-page .bank-name{font-weight:700;color:#0f172a;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.banks-page .bank-desc{font-size:.72rem;color:#94a3b8;margin-top:1px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.banks-page .code-pill{
    display:inline-flex;align-items:center;padding:.12rem .45rem;border-radius:6px;
    background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;
    font-size:.74rem;font-weight:700;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
}
.banks-page .sort-chip{
    display:inline-flex;align-items:center;justify-content:center;min-width:32px;
    padding:.1rem .4rem;border-radius:6px;background:#f1f5f9;color:#475569;font-size:.74rem;font-weight:700;
}
.banks-page .status-pill{display:inline-flex;align-items:center;gap:4px;padding:.14rem .5rem;border-radius:999px;font-size:.7rem;font-weight:700}
.banks-page .status-pill.active{background:#dcfce7;color:#15803d}
.banks-page .status-pill.inactive{background:#f1f5f9;color:#64748b}
.banks-page .actions-cell{display:inline-flex;align-items:center;justify-content:center;gap:4px}
.banks-page .action-btn{
    width:28px;height:28px;border-radius:7px;border:1px solid #e2e8f0;background:#fff;color:#475569;
    display:inline-flex;align-items:center;justify-content:center;padding:0;cursor:pointer;font-size:.82rem;
}
.banks-page .action-btn:hover{background:#f8fafc;color:var(--theme-primary);border-color:#cbd5e1}

.banks-page .bk-dt-foot{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;
    gap:12px 16px;margin:0;padding:.75rem 1.15rem;
    border-top:1px solid #eef2f7;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);
    color:#64748b;font-size:.84rem;
}
.banks-page .bk-dt-foot .dataTables_info{padding:0;float:none;color:#64748b;font-weight:600}
.banks-page .bk-dt-foot .bk-dt-right{display:inline-flex;flex-wrap:wrap;align-items:center;gap:12px 16px;margin-left:auto}
.banks-page .bk-dt-foot .dataTables_length{float:none;padding:0}
.banks-page .bk-dt-foot .dataTables_length label{
    display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;color:#64748b;font-size:.84rem;
}
.banks-page .bk-dt-foot .dataTables_length select{
    min-height:34px;height:34px;min-width:64px;border-radius:10px;border:1px solid #d1d5db !important;
    padding:0 28px 0 12px;font-size:.84rem;font-weight:600;background-color:#fff !important;color:#0f172a;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' d='M4 6l4 4 4-4'/%3E%3C/svg%3E") !important;
    background-repeat:no-repeat !important;background-position:right 10px center !important;background-size:11px 11px !important;
    appearance:none !important;-webkit-appearance:none !important;cursor:pointer;
}
.banks-page .bk-dt-foot .dataTables_length select:focus{
    border-color:var(--theme-300, #99F6E4) !important;
    box-shadow:0 0 0 3px var(--theme-primary-ring, rgba(13,148,136,.28)) !important;
    outline:0;
}
.banks-page .bk-dt-foot .dataTables_paginate{float:none;padding:0;margin:0}
.banks-page .bk-dt-foot .paginate_button{
    display:inline-flex!important;align-items:center;justify-content:center;
    min-width:34px;height:34px;margin:0 2px!important;padding:0 .55rem!important;
    border:0!important;border-radius:8px!important;background:transparent!important;
    color:#475569!important;font-weight:600!important;box-shadow:none!important;
}
.banks-page .bk-dt-foot .paginate_button:hover{background:#f1f5f9!important;color:#0f172a!important}
.banks-page .bk-dt-foot .paginate_button.current,
.banks-page .bk-dt-foot .paginate_button.current:hover{
    background:var(--theme-primary)!important;color:#fff!important;
}
.banks-page .bk-dt-foot .paginate_button.disabled,
.banks-page .bk-dt-foot .paginate_button.disabled:hover{
    opacity:.4;background:transparent!important;color:#94a3b8!important;cursor:default;
}
.banks-page .dataTables_filter{display:none!important}
.banks-page .empty-state{padding:2.5rem 1rem;text-align:center;color:#64748b}
.banks-page .empty-state i{font-size:2rem;display:block;margin-bottom:.6rem;opacity:.45;color:var(--theme-primary)}

/* Modal */
.bk-modal.modal{padding:0 !important;overflow:hidden !important;background:transparent !important}
.bk-modal .modal-dialog{position:absolute !important;margin:0 !important;pointer-events:none;max-width:none !important;transform:none !important}
.bk-modal .modal-content{
    pointer-events:auto;display:flex !important;flex-direction:column !important;
    border:0 !important;border-radius:16px !important;overflow:hidden;
    box-shadow:0 24px 48px rgba(15,23,42,.22) !important;
}
.bk-modal .modal-header{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
    padding:1rem 1.15rem;border-bottom:1px solid #eef2f7;background:#fff;
}
.bk-modal .modal-title-wrap{display:flex;align-items:flex-start;gap:12px;min-width:0}
.bk-modal .modal-icon{
    width:40px;height:40px;border-radius:12px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--theme-50, #ecfdf5);color:var(--theme-primary);font-size:1.1rem;
}
.bk-modal .modal-title{margin:0;font-size:1.05rem;font-weight:800;color:#0f172a}
.bk-modal .modal-sub{margin:2px 0 0;font-size:.8rem;color:#64748b}
.bk-modal .modal-close{
    width:32px;height:32px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;color:#64748b;
    display:inline-flex;align-items:center;justify-content:center;padding:0;cursor:pointer;
}
.bk-modal .modal-body{padding:1.1rem 1.15rem;background:#f8fafc}
.bk-modal .modal-body .form-label{font-size:.78rem;font-weight:700;color:#475569;margin-bottom:6px}
.bk-modal .modal-body .form-control{min-height:40px;border-radius:10px;border:1px solid #d1d5db;font-size:.9rem;background:#fff}
.bk-modal .field-icon{position:relative}
.bk-modal .field-icon > i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none}
.bk-modal .field-icon .form-control{padding-left:38px}
.bk-modal .modal-footer{display:flex;justify-content:flex-end;gap:8px;padding:.9rem 1.15rem;border-top:1px solid #eef2f7;background:#fff}
.bk-modal .btn-bk-cancel{
    height:40px;border-radius:10px;border:1px solid #cbd5e1 !important;
    background:#fff !important;color:#334155 !important;padding:0 16px;font-weight:600;font-size:.88rem;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
}
.bk-modal .btn-bk-save{
    height:40px;border-radius:10px;border:none !important;
    background:var(--theme-primary) !important;color:#fff !important;padding:0 16px;font-weight:700;font-size:.88rem;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
    box-shadow:0 8px 18px var(--theme-primary-ring);
}
@media (min-width:576px){
    .bk-modal .modal-dialog{
        top:50% !important;left:50% !important;
        width:min(640px,calc(100vw - 2rem)) !important;
        transform:translate(-50%,-50%) !important;
    }
}
@media (max-width:575.98px){
    .banks-page.container-fluid{padding:.65rem !important}
    .banks-page .page-title{font-size:1.22rem}
    .banks-page .btn-bk-primary{width:100%;justify-content:center}
    .banks-page .kpi-row{grid-template-columns:1fr;gap:8px}
    .banks-page .bk-dt-search{min-width:100%;width:100%}
    .banks-page .head-tools{width:100%}
    .bk-modal .modal-dialog{
        top:auto !important;bottom:0 !important;left:0 !important;right:0 !important;
        width:100% !important;transform:none !important;
    }
    .bk-modal .modal-content{border-radius:16px 16px 0 0 !important;max-height:92vh}
}
</style>
@endpush

@section('content')
@php
    $activeFilter = $filters['active'] ?? '';
    $bankInitials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $a = strtoupper(substr($parts[0] ?? 'B', 0, 1));
        $b = strtoupper(substr($parts[1] ?? ($parts[0] ?? 'K'), 0, 1));
        return $a.$b;
    };
@endphp

<div class="container-fluid p-4 banks-page">
    <div class="page-hero">
        <div>
            <ol class="breadcrumb-bk">
                <li><a href="{{ route('dashboard') }}">Home</a></li>
                <li>/</li>
                <li>Masters</li>
                <li>/</li>
                <li>Banks</li>
            </ol>
            <h1 class="page-title">Banks</h1>
            <div class="page-sub">Bank name and code master used on BM Recommendation (Suggested Bank).</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('goal.masters.purposes.index') }}" class="btn-bk-ghost"><i class="bi bi-bullseye"></i> Purposes</a>
            <a href="{{ route('goal.masters.sources.index') }}" class="btn-bk-ghost"><i class="bi bi-signpost-2"></i> Sources</a>
            <a href="{{ route('goal.masters.dispositions.index') }}" class="btn-bk-ghost"><i class="bi bi-list-check"></i> Dispositions</a>
            <button type="button" class="btn-bk-primary" data-bs-toggle="modal" data-bs-target="#bankFormModal" data-bank-mode="add">
                <i class="bi bi-plus-lg"></i> Add Bank
            </button>
        </div>
    </div>

    <div class="kpi-row">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-bank2"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total Banks</p>
            </span>
        </div>
        <div class="stat-tile tone-green">
            <span class="stat-icon"><i class="bi bi-check-circle"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['active'] ?? 0) }}</p>
                <p class="stat-label">Active</p>
            </span>
        </div>
        <div class="stat-tile tone-slate">
            <span class="stat-icon"><i class="bi bi-pause-circle"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['inactive'] ?? 0) }}</p>
                <p class="stat-label">Inactive</p>
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 d-flex align-items-center gap-2"><i class="bi bi-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger py-2 d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle"></i> {{ $errors->first() }}</div>
    @endif

    <div class="table-card">
        <div class="table-card-head">
            <div>
                <h5><i class="bi bi-building"></i> Bank Master</h5>
                <p class="head-sub">Suggested banks for BM Recommendation</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="banksCountBadge"><i class="bi bi-collection"></i> {{ $banks->count() }} shown</span>
                <div class="bk-status-wrap">
                    <select id="banksStatusFilter"
                            class="form-select js-select2"
                            data-search="false"
                            data-allow-clear="false"
                            data-placeholder="All status"
                            aria-label="Status filter">
                        <option value="" @selected($activeFilter === '')>All status</option>
                        <option value="1" @selected($activeFilter === '1')>Active</option>
                        <option value="0" @selected($activeFilter === '0')>Inactive</option>
                    </select>
                </div>
                <div class="bk-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="banksTableSearch" class="form-control" placeholder="Search bank or code" value="{{ $filters['q'] ?? '' }}">
                </div>
            </div>
        </div>

        <div class="bk-table-shell">
            <div class="bk-table-wrap">
                <table id="banksTable" class="table align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Bank</th>
                            <th class="col-code">Code</th>
                            <th>Branch</th>
                            <th class="col-sort">Sort</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($banks as $index => $b)
                        <tr data-active="{{ $b->is_active ? '1' : '0' }}">
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <div class="bank-cell">
                                    <span class="bank-mark">{{ $bankInitials($b->name) }}</span>
                                    <span style="min-width:0">
                                        <div class="bank-name" title="{{ $b->name }}">{{ $b->name }}</div>
                                        @if(filled($b->description))
                                            <div class="bank-desc" title="{{ $b->description }}">{{ $b->description }}</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="code-pill">{{ $b->code }}</span>
                            </td>
                            <td>{{ filled($b->branch) ? $b->branch : '—' }}</td>
                            <td data-order="{{ (int) $b->sort_order }}">
                                <span class="sort-chip">{{ $b->sort_order }}</span>
                            </td>
                            <td data-order="{{ $b->is_active ? 1 : 0 }}">
                                <span class="status-pill {{ $b->is_active ? 'active' : 'inactive' }}">
                                    <i class="bi {{ $b->is_active ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                    {{ $b->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    <button
                                        type="button"
                                        class="action-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#bankFormModal"
                                        data-bank-mode="edit"
                                        data-id="{{ $b->id }}"
                                        data-name="{{ $b->name }}"
                                        data-code="{{ $b->code }}"
                                        data-branch="{{ $b->branch }}"
                                        data-description="{{ $b->description }}"
                                        data-sort-order="{{ $b->sort_order }}"
                                        data-is-active="{{ $b->is_active ? '1' : '0' }}"
                                        data-update-url="{{ route('goal.masters.banks.update', $b) }}"
                                        title="Edit bank"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="bi bi-bank"></i>
                                    No banks found. Add your first bank to use on BM Recommendation.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade bk-modal" id="bankFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('goal.masters.banks.store') }}" class="modal-content" id="bankForm">
            @csrf
            <input type="hidden" name="_method" id="bank_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-bank2"></i></span>
                    <div>
                        <h5 class="modal-title" id="bankFormTitle">Add Bank</h5>
                        <p class="modal-sub" id="bankFormSub">Create a bank for BM Recommendation.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="bank_form_name">Bank name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-building"></i>
                            <input type="text" name="name" id="bank_form_name" class="form-control" required maxlength="150" placeholder="e.g. HDFC Bank">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="bank_form_code">Bank code <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-hash"></i>
                            <input type="text" name="code" id="bank_form_code" class="form-control" required maxlength="40" placeholder="e.g. HDFC">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="bank_form_branch">Bank branch</label>
                        <div class="field-icon">
                            <i class="bi bi-geo-alt"></i>
                            <input type="text" name="branch" id="bank_form_branch" class="form-control" maxlength="150" placeholder="e.g. HSR Layout / Indiranagar">
                        </div>
                        <div class="form-text">Used to auto-fill Mail to Bank report.</div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="bank_form_desc">Description</label>
                        <div class="field-icon">
                            <i class="bi bi-text-left"></i>
                            <input type="text" name="description" id="bank_form_desc" class="form-control" maxlength="255" placeholder="Optional short note">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="bank_form_sort">Sort order</label>
                        <div class="field-icon">
                            <i class="bi bi-sort-numeric-down"></i>
                            <input type="number" name="sort_order" id="bank_form_sort" class="form-control" min="0" max="9999" placeholder="10">
                        </div>
                        <div class="form-check mt-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="form-check-input" name="is_active" value="1" id="bank_form_active" checked>
                            <label class="form-check-label" for="bank_form_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-bk-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-bk-save" id="bankFormSubmit"><i class="bi bi-check2"></i> Save Bank</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function ($) {
    var modal = document.getElementById('bankFormModal');
    var form = document.getElementById('bankForm');
    if (modal && form) {
        var storeUrl = @json(route('goal.masters.banks.store'));
        var titleEl = document.getElementById('bankFormTitle');
        var subEl = document.getElementById('bankFormSub');
        var methodEl = document.getElementById('bank_form_method');
        var submitEl = document.getElementById('bankFormSubmit');
        var nameEl = document.getElementById('bank_form_name');
        var codeEl = document.getElementById('bank_form_code');
        var branchEl = document.getElementById('bank_form_branch');
        var descEl = document.getElementById('bank_form_desc');
        var sortEl = document.getElementById('bank_form_sort');
        var activeEl = document.getElementById('bank_form_active');

        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Bank';
            if (subEl) subEl.textContent = 'Create a bank for BM Recommendation.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Bank';
            form.reset();
            if (nameEl) nameEl.value = '';
            if (codeEl) codeEl.value = '';
            if (branchEl) branchEl.value = '';
            if (descEl) descEl.value = '';
            if (sortEl) sortEl.value = '';
            if (activeEl) activeEl.checked = true;
        }

        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Bank';
            if (subEl) subEl.textContent = 'Update bank details used on BM Recommendation.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Bank';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            if (codeEl) codeEl.value = btn.getAttribute('data-code') || '';
            if (branchEl) branchEl.value = btn.getAttribute('data-branch') || '';
            if (descEl) descEl.value = btn.getAttribute('data-description') || '';
            if (sortEl) sortEl.value = btn.getAttribute('data-sort-order') || '';
            if (activeEl) activeEl.checked = btn.getAttribute('data-is-active') === '1';
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) { resetAdd(); return; }
            if ((trigger.getAttribute('data-bank-mode') || 'add') === 'edit') fillEdit(trigger);
            else resetAdd();
        });
        modal.addEventListener('hidden.bs.modal', resetAdd);
    }

    $(function () {
        if (!$.fn.DataTable || !$('#banksTable').length) return;
        if (!$('#banksTable tbody tr').length || $('#banksTable tbody td[colspan]').length) return;

        if ($.fn.dataTable) {
            $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                if (!settings.nTable || settings.nTable.id !== 'banksTable') return true;
                var status = $('#banksStatusFilter').val() || '';
                if (!status) return true;
                var row = settings.aoData[dataIndex] && settings.aoData[dataIndex].nTr;
                if (!row) return true;
                return String(row.getAttribute('data-active') || '') === String(status);
            });
        }

        var dt = $('#banksTable').DataTable({
            paging: true,
            pageLength: 10,
            lengthChange: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
            info: true,
            ordering: true,
            searching: true,
            autoWidth: false,
            pagingType: 'simple_numbers',
            order: [[3, 'asc']],
            columnDefs: [
                { orderable: false, targets: [0, 5] },
                { searchable: false, targets: [0, 5] },
                { width: '56px', targets: 0 },
                { width: '120px', targets: 2 },
                { width: '90px', targets: 3 },
                { width: '130px', targets: 4 },
                { width: '88px', targets: 5 }
            ],
            dom: 't<"bk-dt-foot"i<"bk-dt-right"lp>>',
            language: {
                emptyTable: 'No banks found.',
                zeroRecords: 'No matching banks.',
                info: 'Showing _START_–_END_ of _TOTAL_',
                infoEmpty: 'Showing 0 entries',
                infoFiltered: '(filtered from _MAX_ total)',
                lengthMenu: 'Rows _MENU_',
                paginate: {
                    previous: '<i class="bi bi-chevron-left" aria-hidden="true"></i>',
                    next: '<i class="bi bi-chevron-right" aria-hidden="true"></i>'
                }
            },
            initComplete: function () {
                var api = this.api();
                var $wrap = $(api.table().container());
                var $shell = $wrap.closest('.bk-table-shell');
                var $foot = $wrap.find('.bk-dt-foot');
                if ($shell.length && $foot.length) $shell.append($foot);
                $('#banksTable').find('th, td').css({ width: '', minWidth: '', maxWidth: '' });
            },
            drawCallback: function () {
                var info = this.api().page.info();
                $('#banksCountBadge').html('<i class="bi bi-collection"></i> ' + info.recordsDisplay + ' shown');
                // Keep row index sequential on current page
                this.api().column(0, { search: 'applied', order: 'applied', page: 'current' }).nodes().each(function (cell, i) {
                    cell.innerHTML = info.start + i + 1;
                });
            }
        });

        var initialQ = $('#banksTableSearch').val();
        if (initialQ) dt.search(initialQ).draw();

        $('#banksTableSearch').on('keyup input', function () {
            dt.search(this.value).draw();
        });

        var $status = $('#banksStatusFilter');
        if ($status.length && $.fn.select2 && !$status.hasClass('select2-hidden-accessible')) {
            if (window.IsarvaSelect2 && typeof window.IsarvaSelect2.initOne === 'function') {
                window.IsarvaSelect2.initOne($status[0]);
            } else {
                $status.select2({
                    width: '100%',
                    minimumResultsForSearch: Infinity,
                    allowClear: false
                });
            }
        }

        $status.on('change select2:select', function () {
            var val = this.value || '';
            try {
                var url = new URL(window.location.href);
                if (val === '') url.searchParams.delete('active');
                else url.searchParams.set('active', val);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
            dt.draw();
        });
    });
})(jQuery);
</script>
@endpush
