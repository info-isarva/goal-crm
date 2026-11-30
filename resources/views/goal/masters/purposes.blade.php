@extends('layouts.app')

@push('styles')
@include('goal.partials.masters_page_styles')
@endpush

@section('content')
@php
    $activeFilter = $filters['active'] ?? '';
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'P', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'U'), 0, 1));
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
                <li>Purposes</li>
            </ol>
            <h1 class="page-title">Purposes</h1>
            <div class="page-sub">Loan purpose options used on Create Loan Case (why the customer needs the loan).</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('goal.masters.banks.index') }}" class="btn-ms-ghost"><i class="bi bi-bank2"></i> Banks</a>
            <a href="{{ route('goal.masters.sources.index') }}" class="btn-ms-ghost"><i class="bi bi-signpost-2"></i> Sources</a>
            <button type="button" class="btn-ms-primary" data-bs-toggle="modal" data-bs-target="#purposeFormModal" data-mode="add">
                <i class="bi bi-plus-lg"></i> Add Purpose
            </button>
        </div>
    </div>

    <div class="kpi-row">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-bullseye"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total Purposes</p>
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
                <h5><i class="bi bi-bullseye"></i> Purpose Master</h5>
                <p class="head-sub">Used on Create Loan Case · Loan Requirement</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="msCountBadge"><i class="bi bi-collection"></i> {{ $purposes->count() }} shown</span>
                <div class="ms-status-wrap">
                    <select id="msStatusFilter" class="form-select js-select2" data-search="false" data-allow-clear="false" data-placeholder="All status" aria-label="Status filter">
                        <option value="" @selected($activeFilter === '')>All status</option>
                        <option value="1" @selected($activeFilter === '1')>Active</option>
                        <option value="0" @selected($activeFilter === '0')>Inactive</option>
                    </select>
                </div>
                <div class="ms-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="msTableSearch" class="form-control" placeholder="Search purpose" value="{{ $filters['q'] ?? '' }}">
                </div>
            </div>
        </div>
        <div class="ms-table-shell">
            <div class="ms-table-wrap">
                <table id="msTable" class="table align-middle ms-datatable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Purpose</th>
                            <th class="col-sort">Sort</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($purposes as $i => $p)
                        <tr data-active="{{ $p->is_active ? '1' : '0' }}">
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="name-cell">
                                    <span class="name-mark">{{ $initials($p->name) }}</span>
                                    <span style="min-width:0">
                                        <div class="name-title" title="{{ $p->name }}">{{ $p->name }}</div>
                                        @if(filled($p->description))
                                            <div class="name-desc" title="{{ $p->description }}">{{ $p->description }}</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td data-order="{{ (int) $p->sort_order }}"><span class="sort-chip">{{ $p->sort_order }}</span></td>
                            <td data-order="{{ $p->is_active ? 1 : 0 }}">
                                <span class="status-pill {{ $p->is_active ? 'active' : 'inactive' }}">
                                    <i class="bi {{ $p->is_active ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                    {{ $p->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    <button type="button" class="action-btn" title="Edit"
                                        data-bs-toggle="modal" data-bs-target="#purposeFormModal" data-mode="edit"
                                        data-name="{{ $p->name }}" data-description="{{ $p->description }}"
                                        data-sort-order="{{ $p->sort_order }}" data-is-active="{{ $p->is_active ? '1' : '0' }}"
                                        data-update-url="{{ route('goal.masters.purposes.update', $p) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><i class="bi bi-bullseye"></i>No purposes found.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade ms-modal" id="purposeFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('goal.masters.purposes.store') }}" class="modal-content" id="purposeForm">
            @csrf
            <input type="hidden" name="_method" id="purpose_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-bullseye"></i></span>
                    <div>
                        <h5 class="modal-title" id="purposeFormTitle">Add Purpose</h5>
                        <p class="modal-sub" id="purposeFormSub">Create a loan purpose option.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="purpose_name">Name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-tag"></i>
                            <input type="text" name="name" id="purpose_name" class="form-control" required maxlength="100" placeholder="e.g. Home Renovation">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="purpose_sort">Sort order</label>
                        <div class="field-icon">
                            <i class="bi bi-sort-numeric-down"></i>
                            <input type="number" name="sort_order" id="purpose_sort" class="form-control" min="0" max="9999" placeholder="10">
                        </div>
                    </div>
                    <div class="col-sm-8">
                        <label class="form-label" for="purpose_desc">Description</label>
                        <div class="field-icon">
                            <i class="bi bi-text-left"></i>
                            <input type="text" name="description" id="purpose_desc" class="form-control" maxlength="255" placeholder="Optional short note">
                        </div>
                    </div>
                    <div class="col-sm-4 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="form-check-input" name="is_active" value="1" id="purpose_active" checked>
                            <label class="form-check-label" for="purpose_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ms-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-ms-save" id="purposeFormSubmit"><i class="bi bi-check2"></i> Save Purpose</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function ($) {
    var storeUrl = @json(route('goal.masters.purposes.store'));
    var modal = document.getElementById('purposeFormModal');
    var form = document.getElementById('purposeForm');
    if (modal && form) {
        var titleEl = document.getElementById('purposeFormTitle');
        var subEl = document.getElementById('purposeFormSub');
        var methodEl = document.getElementById('purpose_form_method');
        var submitEl = document.getElementById('purposeFormSubmit');
        var nameEl = document.getElementById('purpose_name');
        var descEl = document.getElementById('purpose_desc');
        var sortEl = document.getElementById('purpose_sort');
        var activeEl = document.getElementById('purpose_active');

        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Purpose';
            if (subEl) subEl.textContent = 'Create a loan purpose option.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Purpose';
            form.reset();
            if (nameEl) nameEl.value = '';
            if (descEl) descEl.value = '';
            if (sortEl) sortEl.value = '';
            if (activeEl) activeEl.checked = true;
        }
        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Purpose';
            if (subEl) subEl.textContent = 'Update purpose used on Create Loan Case.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Purpose';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            if (descEl) descEl.value = btn.getAttribute('data-description') || '';
            if (sortEl) sortEl.value = btn.getAttribute('data-sort-order') || '';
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
            pagingType: 'simple_numbers', order: [[2, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: [0, 4] },
                { width: '48px', targets: 0 }, { width: '80px', targets: 2 },
                { width: '118px', targets: 3 }, { width: '72px', targets: 4 }
            ],
            dom: 't<"ms-dt-foot"i<"ms-dt-right"lp>>',
            language: {
                emptyTable: 'No purposes found.', zeroRecords: 'No matching purposes.',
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
