@extends('layouts.app')

@push('styles')
@include('goal.partials.masters_page_styles')
@endpush

@section('content')
@php
    $u = auth()->user();
    $isSuper = (int) ($u->crm_role_type ?? -1) === 0;
    $canCreate = $isSuper || $u->hasCrmPermission('create_crm_product_category_guard') || $u->hasCrmPermission('manage_crm_product_category_guard');
    $canEdit = $isSuper || $u->hasCrmPermission('edit_crm_product_category_guard') || $u->hasCrmPermission('manage_crm_product_category_guard');
    $canDelete = $isSuper || $u->hasCrmPermission('delete_crm_product_category_guard') || $u->hasCrmPermission('manage_crm_product_category_guard');
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'T', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'Y'), 0, 1));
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
                <li><a href="{{ route('product_categories.index') }}">Categories</a></li>
                <li>/</li>
                <li>Types</li>
            </ol>
            <h1 class="page-title">Category Types</h1>
            <div class="page-sub">Options for the Type dropdown when adding a product category.</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('product_categories.index') }}" class="btn-ms-ghost"><i class="bi bi-tags"></i> Categories</a>
            <a href="{{ route('products.index') }}" class="btn-ms-ghost"><i class="bi bi-box-seam"></i> Products</a>
            @if($canCreate)
                <button type="button" class="btn-ms-primary" data-bs-toggle="modal" data-bs-target="#typeFormModal" data-mode="add">
                    <i class="bi bi-plus-lg"></i> Add Type
                </button>
            @endif
        </div>
    </div>

    <div class="kpi-row">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-diagram-3"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total Types</p>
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
                <h5><i class="bi bi-diagram-3"></i> Type Master</h5>
                <p class="head-sub">Used on Product Categories → Type</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="msCountBadge"><i class="bi bi-collection"></i> {{ $types->count() }} shown</span>
                <div class="ms-status-wrap">
                    <select id="msStatusFilter" class="form-select js-select2" data-search="false" data-allow-clear="false" data-placeholder="All status">
                        <option value="">All status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="ms-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="msTableSearch" class="form-control" placeholder="Search type">
                </div>
            </div>
        </div>
        <div class="ms-table-shell">
            <div class="ms-table-wrap">
                <table id="msTable" class="table align-middle ms-datatable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Type</th>
                            <th style="width:100px">Order</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($types as $i => $type)
                        @php
                            $isActive = (bool) $type->is_active;
                            $label = ucwords(str_replace(['_', '-'], ' ', (string) $type->name));
                        @endphp
                        <tr data-active="{{ $isActive ? '1' : '0' }}">
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="name-cell">
                                    <span class="name-mark">{{ $initials($label) }}</span>
                                    <span style="min-width:0">
                                        <div class="name-title">{{ $label }}</div>
                                        @if(filled($type->description))
                                            <div class="name-desc">{{ $type->description }}</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td data-order="{{ (int) $type->sort_order }}">
                                <span class="type-pill">{{ (int) $type->sort_order }}</span>
                            </td>
                            <td data-order="{{ $isActive ? 1 : 0 }}">
                                <span class="status-pill {{ $isActive ? 'active' : 'inactive' }}">
                                    <i class="bi {{ $isActive ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    @if($canEdit)
                                        <button type="button" class="action-btn" title="Edit"
                                            data-bs-toggle="modal" data-bs-target="#typeFormModal" data-mode="edit"
                                            data-name="{{ $type->name }}"
                                            data-description="{{ $type->description }}"
                                            data-sort="{{ (int) $type->sort_order }}"
                                            data-status="{{ $isActive ? '1' : '0' }}"
                                            data-update-url="{{ route('product_category_types.update', $type) }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('product_category_types.destroy', $type) }}" method="POST" class="d-inline js-type-delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn" title="Delete" style="color:#b91c1c"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="bi bi-diagram-3"></i>
                                    No types yet. Add one for the Category Type dropdown.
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

@if($canCreate || $canEdit)
<div class="modal fade ms-modal" id="typeFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('product_category_types.store') }}" class="modal-content" id="typeForm" novalidate>
            @csrf
            <input type="hidden" name="_method" id="type_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-diagram-3"></i></span>
                    <div>
                        <h5 class="modal-title" id="typeFormTitle">Add Type</h5>
                        <p class="modal-sub" id="typeFormSub">Create a category type option.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-8">
                        <label class="form-label" for="type_name">Name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-tag"></i>
                            <input type="text" name="name" id="type_name" class="form-control" maxlength="100" placeholder="e.g. Products" data-required="true" data-label="Name">
                        </div>
                        <div class="field-error" data-error-for="type_name"></div>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="type_sort">Order</label>
                        <div class="field-icon">
                            <i class="bi bi-sort-numeric-down"></i>
                            <input type="number" name="sort_order" id="type_sort" class="form-control" min="0" max="9999" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="type_desc">Description</label>
                        <div class="field-icon">
                            <i class="bi bi-text-left"></i>
                            <input type="text" name="description" id="type_desc" class="form-control" maxlength="255" placeholder="Optional">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="form-check-input" name="is_active" value="1" id="type_status" checked>
                            <label class="form-check-label" for="type_status">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ms-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-ms-save" id="typeFormSubmit"><i class="bi bi-check2"></i> Save Type</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function ($) {
    var storeUrl = @json(route('product_category_types.store'));
    var modal = document.getElementById('typeFormModal');
    var form = document.getElementById('typeForm');

    function clearErr(el) {
        if (!el) return;
        el.classList.remove('is-invalid');
        var err = document.querySelector('.field-error[data-error-for="' + el.id + '"]');
        if (err) { err.classList.remove('show'); err.textContent = ''; }
    }
    function showErr(el, msg) {
        if (!el) return;
        el.classList.add('is-invalid');
        var err = document.querySelector('.field-error[data-error-for="' + el.id + '"]');
        if (err) { err.textContent = msg; err.classList.add('show'); }
    }

    if (modal && form) {
        var titleEl = document.getElementById('typeFormTitle');
        var subEl = document.getElementById('typeFormSub');
        var methodEl = document.getElementById('type_form_method');
        var submitEl = document.getElementById('typeFormSubmit');
        var nameEl = document.getElementById('type_name');
        var sortEl = document.getElementById('type_sort');
        var descEl = document.getElementById('type_desc');
        var statusEl = document.getElementById('type_status');

        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Type';
            if (subEl) subEl.textContent = 'Create a category type option.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Type';
            form.reset();
            if (nameEl) nameEl.value = '';
            if (sortEl) sortEl.value = '0';
            if (descEl) descEl.value = '';
            if (statusEl) statusEl.checked = true;
            clearErr(nameEl);
        }
        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Type';
            if (subEl) subEl.textContent = 'Update type used on product categories.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Type';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            if (sortEl) sortEl.value = btn.getAttribute('data-sort') || '0';
            if (descEl) descEl.value = btn.getAttribute('data-description') || '';
            if (statusEl) statusEl.checked = btn.getAttribute('data-status') === '1';
        }
        modal.addEventListener('show.bs.modal', function (e) {
            var t = e.relatedTarget;
            if (t && t.getAttribute('data-mode') === 'edit') fillEdit(t); else resetAdd();
        });
        modal.addEventListener('hidden.bs.modal', resetAdd);
        form.addEventListener('submit', function (e) {
            clearErr(nameEl);
            if (!String(nameEl.value || '').trim()) {
                showErr(nameEl, 'Name is required.');
                e.preventDefault();
            }
        });
    }

    $(function () {
        $(document).on('submit', 'form.js-type-delete', function (e) {
            e.preventDefault();
            var form = this;
            if (typeof Swal === 'undefined') {
                if (confirm('Delete this type?')) form.submit();
                return;
            }
            Swal.fire({
                title: 'Delete type?',
                text: 'Categories using this type may show an empty Type.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0D9488',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete'
            }).then(function (r) { if (r.isConfirmed) form.submit(); });
        });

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
                { width: '48px', targets: 0 }, { width: '100px', targets: 2 },
                { width: '118px', targets: 3 }, { width: '88px', targets: 4 }
            ],
            dom: 't<"ms-dt-foot"i<"ms-dt-right"lp>>',
            language: {
                emptyTable: 'No types found.', zeroRecords: 'No matching types.',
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
