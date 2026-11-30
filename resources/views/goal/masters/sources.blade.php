@extends('layouts.app')

@push('styles')
@include('goal.partials.masters_page_styles')
@endpush

@section('content')
@php
    $trashedFilter = $filters['trashed'] ?? '';
    $statusFilter = $trashedFilter === '1' ? '0' : ($trashedFilter === '0' ? '1' : '');
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'S', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'R'), 0, 1));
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
                <li>Sources</li>
            </ol>
            <h1 class="page-title">Sources</h1>
            <div class="page-sub">Lead source options used on Create Lead, filters and VRM-created leads.</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('goal.masters.banks.index') }}" class="btn-ms-ghost"><i class="bi bi-bank2"></i> Banks</a>
            <a href="{{ route('goal.masters.purposes.index') }}" class="btn-ms-ghost"><i class="bi bi-bullseye"></i> Purposes</a>
            <button type="button" class="btn-ms-primary" data-bs-toggle="modal" data-bs-target="#sourceFormModal" data-mode="add">
                <i class="bi bi-plus-lg"></i> Add Source
            </button>
        </div>
    </div>

    <div class="kpi-row">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-signpost-2"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total Sources</p>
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
                <h5><i class="bi bi-signpost-2"></i> Source Master</h5>
                <p class="head-sub">Used on Create Lead · Loan Leads filters</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="msCountBadge"><i class="bi bi-collection"></i> {{ $sources->count() }} shown</span>
                <div class="ms-status-wrap">
                    <select id="msStatusFilter" class="form-select js-select2" data-search="false" data-allow-clear="false" data-placeholder="All status" aria-label="Status filter">
                        <option value="" @selected($statusFilter === '')>All status</option>
                        <option value="1" @selected($statusFilter === '1')>Active</option>
                        <option value="0" @selected($statusFilter === '0')>Inactive</option>
                    </select>
                </div>
                <div class="ms-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="msTableSearch" class="form-control" placeholder="Search source" value="{{ $filters['q'] ?? '' }}">
                </div>
            </div>
        </div>
        <div class="ms-table-shell">
            <div class="ms-table-wrap">
                <table id="msTable" class="table align-middle ms-datatable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Source</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($sources as $i => $s)
                        @php $isActive = ! $s->trashed(); @endphp
                        <tr data-active="{{ $isActive ? '1' : '0' }}">
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="name-cell">
                                    <span class="name-mark">{{ $initials($s->name) }}</span>
                                    <span style="min-width:0">
                                        <div class="name-title" title="{{ $s->name }}">{{ $s->name }}</div>
                                        @if(filled($s->description))
                                            <div class="name-desc" title="{{ $s->description }}">{{ $s->description }}</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td data-order="{{ $isActive ? 1 : 0 }}">
                                <span class="status-pill {{ $isActive ? 'active' : 'inactive' }}">
                                    <i class="bi {{ $isActive ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    @if($isActive)
                                        <button type="button" class="action-btn" title="Edit"
                                            data-bs-toggle="modal" data-bs-target="#sourceFormModal" data-mode="edit"
                                            data-name="{{ $s->name }}" data-description="{{ $s->description }}"
                                            data-is-active="1"
                                            data-update-url="{{ route('goal.masters.sources.update', $s) }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('goal.masters.sources.restore', $s->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="action-btn" title="Restore"><i class="bi bi-arrow-counterclockwise"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><i class="bi bi-signpost-2"></i>No sources found.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade ms-modal" id="sourceFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('goal.masters.sources.store') }}" class="modal-content" id="sourceForm">
            @csrf
            <input type="hidden" name="_method" id="source_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-signpost-2"></i></span>
                    <div>
                        <h5 class="modal-title" id="sourceFormTitle">Add Source</h5>
                        <p class="modal-sub" id="sourceFormSub">Create a lead source option.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="source_name">Name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-tag"></i>
                            <input type="text" name="name" id="source_name" class="form-control" required maxlength="100" placeholder="e.g. Digital Ads">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="source_desc">Description</label>
                        <div class="field-icon">
                            <i class="bi bi-text-left"></i>
                            <input type="text" name="description" id="source_desc" class="form-control" maxlength="255" placeholder="Optional">
                        </div>
                    </div>
                    <div class="col-12" id="sourceActiveWrap" style="display:none">
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="form-check-input" name="is_active" value="1" id="source_active" checked>
                            <label class="form-check-label" for="source_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ms-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-ms-save" id="sourceFormSubmit"><i class="bi bi-check2"></i> Save Source</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function ($) {
    var storeUrl = @json(route('goal.masters.sources.store'));
    var modal = document.getElementById('sourceFormModal');
    var form = document.getElementById('sourceForm');
    if (modal && form) {
        var titleEl = document.getElementById('sourceFormTitle');
        var subEl = document.getElementById('sourceFormSub');
        var methodEl = document.getElementById('source_form_method');
        var submitEl = document.getElementById('sourceFormSubmit');
        var nameEl = document.getElementById('source_name');
        var descEl = document.getElementById('source_desc');
        var activeEl = document.getElementById('source_active');
        var activeWrap = document.getElementById('sourceActiveWrap');

        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Source';
            if (subEl) subEl.textContent = 'Create a lead source option.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Source';
            form.reset();
            if (nameEl) nameEl.value = '';
            if (descEl) descEl.value = '';
            if (activeEl) activeEl.checked = true;
            if (activeWrap) activeWrap.style.display = 'none';
        }
        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Source';
            if (subEl) subEl.textContent = 'Update source used on Create Lead.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Source';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            if (descEl) descEl.value = btn.getAttribute('data-description') || '';
            if (activeEl) activeEl.checked = btn.getAttribute('data-is-active') === '1';
            if (activeWrap) activeWrap.style.display = '';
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
            pagingType: 'simple_numbers', order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: [0, 3] },
                { width: '48px', targets: 0 }, { width: '118px', targets: 2 }, { width: '72px', targets: 3 }
            ],
            dom: 't<"ms-dt-foot"i<"ms-dt-right"lp>>',
            language: {
                emptyTable: 'No sources found.', zeroRecords: 'No matching sources.',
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
