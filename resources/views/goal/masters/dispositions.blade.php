@extends('layouts.app')

@push('styles')
@include('goal.partials.masters_page_styles')
@endpush

@section('content')
@php
    $activeFilter = $filters['active'] ?? '';
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'D', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'P'), 0, 1));
    };
@endphp

<div class="container-fluid p-4 ms-page">
    <div class="page-hero">
        <div>
            <ol class="breadcrumb-ms">
                <li><a href="{{ route('dashboard') }}">Home</a></li>
                <li>/</li>
                <li>Masters</li>
                <li>/</li>
                <li>Dispositions</li>
            </ol>
            <h1 class="page-title">Dispositions</h1>
            <div class="page-sub">Call dispositions used on VRM. Lead type is derived from each disposition when a lead is created.</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('goal.masters.banks.index') }}" class="btn-ms-ghost"><i class="bi bi-bank2"></i> Banks</a>
            <a href="{{ route('goal.masters.sources.index') }}" class="btn-ms-ghost"><i class="bi bi-signpost-2"></i> Sources</a>
            <button type="button" class="btn-ms-primary" data-bs-toggle="modal" data-bs-target="#dispositionFormModal" data-mode="add">
                <i class="bi bi-plus-lg"></i> Add Disposition
            </button>
        </div>
    </div>

    <div class="kpi-row cols-4">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-list-check"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total</p>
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
        <div class="stat-tile tone-orange">
            <span class="stat-icon"><i class="bi bi-person-plus"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['creates_lead'] ?? 0) }}</p>
                <p class="stat-label">Can create lead</p>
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
                <h5><i class="bi bi-list-check"></i> Disposition Master</h5>
                <p class="head-sub">Used on VRM Log Call · Lead Type auto-mapped</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="msCountBadge"><i class="bi bi-collection"></i> {{ $dispositions->count() }} shown</span>
                <div class="ms-status-wrap">
                    <select id="msStatusFilter" class="form-select js-select2" data-search="false" data-allow-clear="false" data-placeholder="All status" aria-label="Status filter">
                        <option value="" @selected($activeFilter === '')>All status</option>
                        <option value="1" @selected($activeFilter === '1')>Active</option>
                        <option value="0" @selected($activeFilter === '0')>Inactive</option>
                    </select>
                </div>
                <div class="ms-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="msTableSearch" class="form-control" placeholder="Search disposition" value="{{ $filters['q'] ?? '' }}">
                </div>
            </div>
        </div>
        <div class="ms-table-shell">
            <div class="ms-table-wrap">
                <table id="msTable" class="table align-middle ms-datatable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Disposition</th>
                            <th style="width:130px">Creates lead</th>
                            <th style="width:120px">Lead type</th>
                            <th class="col-sort">Sort</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($dispositions as $i => $d)
                        <tr data-active="{{ $d->is_active ? '1' : '0' }}">
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="name-cell">
                                    <span class="name-mark">{{ $initials($d->name) }}</span>
                                    <span style="min-width:0">
                                        <div class="name-title" title="{{ $d->name }}">{{ $d->name }}</div>
                                    </span>
                                </div>
                            </td>
                            <td data-order="{{ $d->creates_lead ? 1 : 0 }}">
                                <span class="flag-pill {{ $d->creates_lead ? 'yes' : 'no' }}">
                                    <i class="bi {{ $d->creates_lead ? 'bi-check-lg' : 'bi-dash' }}"></i>
                                    {{ $d->creates_lead ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td>
                                @if($d->maps_to_lead_type === 'immediate')
                                    <span class="type-pill">Immediate</span>
                                @elseif($d->maps_to_lead_type === 'future')
                                    <span class="type-pill future">Future</span>
                                @else
                                    <span class="type-pill muted">Auto</span>
                                @endif
                            </td>
                            <td data-order="{{ (int) $d->sort_order }}"><span class="sort-chip">{{ $d->sort_order }}</span></td>
                            <td data-order="{{ $d->is_active ? 1 : 0 }}">
                                <span class="status-pill {{ $d->is_active ? 'active' : 'inactive' }}">
                                    <i class="bi {{ $d->is_active ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                    {{ $d->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    <button type="button" class="action-btn" title="Edit"
                                        data-bs-toggle="modal" data-bs-target="#dispositionFormModal" data-mode="edit"
                                        data-name="{{ $d->name }}"
                                        data-creates-lead="{{ $d->creates_lead ? '1' : '0' }}"
                                        data-lead-type="{{ $d->maps_to_lead_type }}"
                                        data-sort-order="{{ $d->sort_order }}"
                                        data-is-active="{{ $d->is_active ? '1' : '0' }}"
                                        data-update-url="{{ route('goal.masters.dispositions.update', $d) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-list-check"></i>No dispositions found.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade ms-modal" id="dispositionFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('goal.masters.dispositions.store') }}" class="modal-content" id="dispositionForm">
            @csrf
            <input type="hidden" name="_method" id="disp_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-list-check"></i></span>
                    <div>
                        <h5 class="modal-title" id="dispFormTitle">Add Disposition</h5>
                        <p class="modal-sub" id="dispFormSub">Create a VRM call disposition.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="disp_name">Name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-tag"></i>
                            <input type="text" name="name" id="disp_name" class="form-control" required maxlength="100" placeholder="e.g. Follow-up Later">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="disp_lead_type">Maps to Lead Type</label>
                        <select name="maps_to_lead_type" id="disp_lead_type" class="form-select js-select2" data-search="false" data-allow-clear="false">
                            <option value="">— Auto —</option>
                            <option value="immediate">Immediate</option>
                            <option value="future">Future</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="disp_sort">Sort order</label>
                        <div class="field-icon">
                            <i class="bi bi-sort-numeric-down"></i>
                            <input type="number" name="sort_order" id="disp_sort" class="form-control" min="0" max="9999" placeholder="10">
                        </div>
                    </div>
                    <div class="col-sm-6 d-flex flex-column justify-content-end gap-2 pb-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="creates_lead" value="1" id="disp_creates_lead">
                            <label class="form-check-label" for="disp_creates_lead">Can create lead</label>
                        </div>
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="form-check-input" name="is_active" value="1" id="disp_active" checked>
                            <label class="form-check-label" for="disp_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ms-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-ms-save" id="dispFormSubmit"><i class="bi bi-check2"></i> Save Disposition</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function ($) {
    var storeUrl = @json(route('goal.masters.dispositions.store'));
    var modal = document.getElementById('dispositionFormModal');
    var form = document.getElementById('dispositionForm');
    if (modal && form) {
        var titleEl = document.getElementById('dispFormTitle');
        var subEl = document.getElementById('dispFormSub');
        var methodEl = document.getElementById('disp_form_method');
        var submitEl = document.getElementById('dispFormSubmit');
        var nameEl = document.getElementById('disp_name');
        var leadTypeEl = document.getElementById('disp_lead_type');
        var sortEl = document.getElementById('disp_sort');
        var createsEl = document.getElementById('disp_creates_lead');
        var activeEl = document.getElementById('disp_active');

        function setLeadType(val) {
            if (!leadTypeEl) return;
            leadTypeEl.value = val || '';
            if (window.jQuery && jQuery(leadTypeEl).hasClass('select2-hidden-accessible')) {
                jQuery(leadTypeEl).val(val || '').trigger('change.select2');
            }
        }
        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Disposition';
            if (subEl) subEl.textContent = 'Create a VRM call disposition.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Disposition';
            form.reset();
            if (nameEl) nameEl.value = '';
            setLeadType('');
            if (sortEl) sortEl.value = '';
            if (createsEl) createsEl.checked = false;
            if (activeEl) activeEl.checked = true;
        }
        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Disposition';
            if (subEl) subEl.textContent = 'Update disposition used on VRM Log Call.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Disposition';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            setLeadType(btn.getAttribute('data-lead-type') || '');
            if (sortEl) sortEl.value = btn.getAttribute('data-sort-order') || '';
            if (createsEl) createsEl.checked = btn.getAttribute('data-creates-lead') === '1';
            if (activeEl) activeEl.checked = btn.getAttribute('data-is-active') === '1';
        }
        modal.addEventListener('show.bs.modal', function (e) {
            var t = e.relatedTarget;
            if (t && t.getAttribute('data-mode') === 'edit') fillEdit(t); else resetAdd();
        });
        modal.addEventListener('hidden.bs.modal', resetAdd);
    }

    $(function () {
        if (!$.fn.DataTable || !$('#msTable tbody tr').length || $('#msTable tbody td[colspan]').length) return;
        if ($.fn.dataTable) {
            $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                if (!settings.nTable || settings.nTable.id !== 'msTable') return true;
                var status = $('#msStatusFilter').val() || '';
                if (!status) return true;
                var row = settings.aoData[dataIndex] && settings.aoData[dataIndex].nTr;
                return row ? String(row.getAttribute('data-active') || '') === String(status) : true;
            });
        }
        var dt = $('#msTable').DataTable({
            paging: true, pageLength: 10, lengthChange: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
            info: true, ordering: true, searching: true, autoWidth: false,
            pagingType: 'simple_numbers', order: [[4, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: [0, 6] },
                { width: '48px', targets: 0 },
                { width: '130px', targets: 2 },
                { width: '120px', targets: 3 },
                { width: '80px', targets: 4 },
                { width: '118px', targets: 5 },
                { width: '72px', targets: 6 }
            ],
            dom: 't<"ms-dt-foot"i<"ms-dt-right"lp>>',
            language: {
                emptyTable: 'No dispositions found.', zeroRecords: 'No matching dispositions.',
                info: 'Showing _START_–_END_ of _TOTAL_', infoEmpty: 'Showing 0 entries',
                infoFiltered: '(filtered from _MAX_ total)', lengthMenu: 'Rows _MENU_',
                paginate: { previous: '<i class="bi bi-chevron-left"></i>', next: '<i class="bi bi-chevron-right"></i>' }
            },
            initComplete: function () {
                var $wrap = $(this.api().table().container());
                var $shell = $wrap.closest('.ms-table-shell');
                var $foot = $wrap.find('.ms-dt-foot');
                if ($shell.length && $foot.length) $shell.append($foot);
            },
            drawCallback: function () {
                var info = this.api().page.info();
                $('#msCountBadge').html('<i class="bi bi-collection"></i> ' + info.recordsDisplay + ' shown');
                this.api().column(0, { search: 'applied', order: 'applied', page: 'current' }).nodes().each(function (cell, i) {
                    cell.innerHTML = info.start + i + 1;
                });
            }
        });
        var q = $('#msTableSearch').val();
        if (q) dt.search(q).draw();
        $('#msTableSearch').on('keyup input', function () { dt.search(this.value).draw(); });
        var $status = $('#msStatusFilter');
        if ($status.length && $.fn.select2 && !$status.hasClass('select2-hidden-accessible') && window.IsarvaSelect2) {
            window.IsarvaSelect2.initOne($status[0]);
        }
        $status.on('change select2:select', function () { dt.draw(); });
    });
})(jQuery);
</script>
@endpush
