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
    $canTypes = $isSuper || $u->hasCrmPermission('manage_crm_product_category_guard');
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'C', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'A'), 0, 1));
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
                <li>Categories</li>
            </ol>
            <h1 class="page-title">Product Categories</h1>
            <div class="page-sub">Category master used on Products (Category dropdown).</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('products.index') }}" class="btn-ms-ghost"><i class="bi bi-box-seam"></i> Products</a>
            <a href="{{ route('tax_rates.index') }}" class="btn-ms-ghost"><i class="bi bi-percent"></i> Tax Rates</a>
            @if($canTypes)
                <a href="{{ route('product_category_types.index') }}" class="btn-ms-ghost"><i class="bi bi-diagram-3"></i> Types</a>
            @endif
            @if($canCreate)
                <button type="button" class="btn-ms-primary" data-bs-toggle="modal" data-bs-target="#categoryFormModal" data-mode="add">
                    <i class="bi bi-plus-lg"></i> Add Category
                </button>
            @endif
        </div>
    </div>

    <div class="kpi-row">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-tags"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total Categories</p>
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
                <h5><i class="bi bi-tags"></i> Category Master</h5>
                <p class="head-sub">Organize products by category</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="msCountBadge"><i class="bi bi-collection"></i> {{ $categories->count() }} shown</span>
                <div class="ms-status-wrap">
                    <select id="msStatusFilter" class="form-select js-select2" data-search="false" data-allow-clear="false" data-placeholder="All status">
                        <option value="">All status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="ms-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="msTableSearch" class="form-control" placeholder="Search category">
                </div>
            </div>
        </div>
        <div class="ms-table-shell">
            <div class="ms-table-wrap">
                <table id="msTable" class="table align-middle ms-datatable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Category</th>
                            <th style="width:140px">Type</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($categories as $i => $category)
                        @php $isActive = (int) $category->status === 1; @endphp
                        <tr data-active="{{ $isActive ? '1' : '0' }}">
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="name-cell">
                                    <span class="name-mark">{{ $initials($category->category_name) }}</span>
                                    <span style="min-width:0">
                                        <div class="name-title">{{ $category->category_name }}</div>
                                        @if(filled($category->description))
                                            <div class="name-desc">{{ $category->description }}</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td>
                                @if($category->type)
                                    <span class="type-pill">{{ $category->type }}</span>
                                @else
                                    <span class="type-pill muted">—</span>
                                @endif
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
                                            data-bs-toggle="modal" data-bs-target="#categoryFormModal" data-mode="edit"
                                            data-name="{{ $category->category_name }}"
                                            data-description="{{ $category->description }}"
                                            data-type="{{ $category->type }}"
                                            data-status="{{ $isActive ? '1' : '0' }}"
                                            data-update-url="{{ route('product_categories.update', $category) }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('product_categories.destroy', $category) }}" method="POST" class="d-inline js-cat-delete">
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
                                    <i class="bi bi-tags"></i>
                                    No categories yet. Add one to use on Products.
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
<div class="modal fade ms-modal" id="categoryFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('product_categories.store') }}" class="modal-content" id="categoryForm" novalidate>
            @csrf
            <input type="hidden" name="_method" id="cat_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-tags"></i></span>
                    <div>
                        <h5 class="modal-title" id="catFormTitle">Add Category</h5>
                        <p class="modal-sub" id="catFormSub">Create a product category.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="cat_name">Name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-tag"></i>
                            <input type="text" name="category_name" id="cat_name" class="form-control" maxlength="150" placeholder="e.g. Housing Finance" data-required="true" data-label="Name">
                        </div>
                        <div class="field-error" data-error-for="cat_name"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="cat_type">Type</label>
                        <select name="type" id="cat_type" class="form-select js-select2" data-search="false" data-allow-clear="true" data-placeholder="Optional type">
                            <option value="">— None —</option>
                            @foreach($types as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="cat_desc">Description</label>
                        <div class="field-icon">
                            <i class="bi bi-text-left"></i>
                            <input type="text" name="description" id="cat_desc" class="form-control" maxlength="500" placeholder="Optional">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="status" value="0">
                            <input type="checkbox" class="form-check-input" name="status" value="1" id="cat_status" checked>
                            <label class="form-check-label" for="cat_status">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ms-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-ms-save" id="catFormSubmit"><i class="bi bi-check2"></i> Save Category</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function ($) {
    var storeUrl = @json(route('product_categories.store'));
    var modal = document.getElementById('categoryFormModal');
    var form = document.getElementById('categoryForm');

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
        var titleEl = document.getElementById('catFormTitle');
        var subEl = document.getElementById('catFormSub');
        var methodEl = document.getElementById('cat_form_method');
        var submitEl = document.getElementById('catFormSubmit');
        var nameEl = document.getElementById('cat_name');
        var typeEl = document.getElementById('cat_type');
        var descEl = document.getElementById('cat_desc');
        var statusEl = document.getElementById('cat_status');

        function setType(val) {
            if (!typeEl) return;
            typeEl.value = val || '';
            if ($(typeEl).hasClass('select2-hidden-accessible')) {
                $(typeEl).val(typeEl.value || null).trigger('change.select2');
            }
        }
        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Category';
            if (subEl) subEl.textContent = 'Create a product category.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Category';
            form.reset();
            if (nameEl) nameEl.value = '';
            setType('');
            if (descEl) descEl.value = '';
            if (statusEl) statusEl.checked = true;
            clearErr(nameEl);
        }
        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Category';
            if (subEl) subEl.textContent = 'Update category used on products.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Category';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            setType(btn.getAttribute('data-type') || '');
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
        $(document).on('submit', 'form.js-cat-delete', function (e) {
            e.preventDefault();
            var form = this;
            if (typeof Swal === 'undefined') {
                if (confirm('Delete this category?')) form.submit();
                return;
            }
            Swal.fire({
                title: 'Delete category?',
                text: 'Products using this category may need updating.',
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
            pagingType: 'simple_numbers', order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: [0, 4] },
                { width: '48px', targets: 0 }, { width: '140px', targets: 2 },
                { width: '118px', targets: 3 }, { width: '88px', targets: 4 }
            ],
            dom: 't<"ms-dt-foot"i<"ms-dt-right"lp>>',
            language: {
                emptyTable: 'No categories found.', zeroRecords: 'No matching categories.',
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
