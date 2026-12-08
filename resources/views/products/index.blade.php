@extends('layouts.app')

@push('styles')
@include('goal.partials.masters_page_styles')
<style>
.ms-page .col-code{width:120px}
.ms-page .col-actions{width:72px}
.ms-page .code-pill{
    display:inline-flex;align-items:center;padding:.12rem .45rem;border-radius:6px;
    background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;
    font-size:.74rem;font-weight:700;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
}
.ms-page .name-desc{color:#64748b;font-size:.78rem;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:360px}
.ms-page .action-btn.action-edit{
    color:#2563eb;border-color:#bfdbfe;background:#eff6ff;
}
.ms-page .action-btn.action-edit:hover{
    color:#1d4ed8;border-color:#93c5fd;background:#dbeafe;
}
.ms-modal .modal-body textarea.form-control{min-height:72px;resize:vertical}
</style>
@endpush

@section('content')
@php
    $u = auth()->user();
    $canGoalMasters = (int) ($u->crm_role_type ?? -1) === 0
        || $u->hasCrmPermission('manage_products_guard')
        || $u->hasCrmPermission('manage_crm_product_guard');
    $canCreateProduct = $u->hasCrmPermission('create_crm_product_guard') || $canGoalMasters;
    $canEditProduct = $u->hasCrmPermission('edit_crm_product_guard') || $canGoalMasters;
    $kpis = $kpis ?? ['total' => $products->count(), 'active' => 0, 'inactive' => 0];
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'P', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'R'), 0, 1));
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
                <li>Products</li>
            </ol>
            <h1 class="page-title">Products</h1>
            <div class="page-sub">Product catalogue used across leads, quotations and loan cases.</div>
        </div>
        <div class="hero-actions">
            @if($canCreateProduct)
                <button type="button" class="btn-ms-primary" data-bs-toggle="modal" data-bs-target="#productFormModal" data-mode="add">
                    <i class="bi bi-plus-lg"></i> Add Product
                </button>
            @endif
        </div>
    </div>

    <div class="kpi-row">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-box-seam"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total Products</p>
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
                <h5><i class="bi bi-box-seam"></i> Product Master</h5>
                <p class="head-sub">Name, code and status for loan products</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="msCountBadge"><i class="bi bi-collection"></i> {{ $products->count() }} shown</span>
                <div class="ms-status-wrap">
                    <select id="msStatusFilter" class="form-select js-select2" data-search="false" data-allow-clear="false" data-placeholder="All status" aria-label="Status filter">
                        <option value="">All status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="ms-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="msTableSearch" class="form-control" placeholder="Search product or code">
                </div>
            </div>
        </div>
        <div class="ms-table-shell">
            <div class="ms-table-wrap">
                <table id="msTable" class="table align-middle ms-datatable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Product</th>
                            <th class="col-code">Code</th>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($products as $i => $product)
                        @php $isActive = (bool) $product->product_status; @endphp
                        <tr data-active="{{ $isActive ? '1' : '0' }}">
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="name-cell">
                                    <span class="name-mark">{{ $initials($product->product_name) }}</span>
                                    <span style="min-width:0">
                                        <div class="name-title" title="{{ $product->product_name }}">{{ $product->product_name }}</div>
                                        @if(filled($product->product_description))
                                            <div class="name-desc" title="{{ $product->product_description }}">{{ \Illuminate\Support\Str::limit($product->product_description, 80) }}</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td><span class="code-pill">{{ $product->product_code }}</span></td>
                            <td data-order="{{ $isActive ? 1 : 0 }}">
                                <span class="status-pill {{ $isActive ? 'active' : 'inactive' }}">
                                    <i class="bi {{ $isActive ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    @if($canEditProduct)
                                        <button type="button"
                                            class="action-btn action-edit"
                                            title="Edit"
                                            data-bs-toggle="modal"
                                            data-bs-target="#productFormModal"
                                            data-mode="edit"
                                            data-update-url="{{ route('products.update', $product->id) }}"
                                            data-name="{{ $product->product_name }}"
                                            data-code="{{ $product->product_code }}"
                                            data-status="{{ $isActive ? '1' : '0' }}"
                                            data-description="{{ $product->product_description }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="bi bi-box-seam"></i>
                                    No products found.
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

@if($canCreateProduct || $canEditProduct)
<div class="modal fade ms-modal" id="productFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('products.store') }}" class="modal-content" id="productForm" novalidate>
            @csrf
            <input type="hidden" name="_method" id="product_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-box-seam"></i></span>
                    <div>
                        <h5 class="modal-title" id="productFormTitle">Add Product</h5>
                        <p class="modal-sub" id="productFormSub">Create a product for leads and loan cases.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="product_name">Product name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-box-seam"></i>
                            <input type="text" name="product_name" id="product_name" class="form-control" maxlength="150" placeholder="e.g. Home Loan" data-required="true" data-label="Product name">
                        </div>
                        <div class="field-error" data-error-for="product_name"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="product_code">Product code <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-hash"></i>
                            <input type="text" name="product_code" id="product_code" class="form-control" maxlength="150" placeholder="e.g. HL-001" data-required="true" data-label="Product code">
                        </div>
                        <div class="field-error" data-error-for="product_code"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="product_description">Description</label>
                        <textarea name="product_description" id="product_description" class="form-control" rows="3" maxlength="5000" placeholder="Optional short description"></textarea>
                        <div class="field-error" data-error-for="product_description"></div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="product_status" value="0">
                            <input type="checkbox" class="form-check-input" name="product_status" value="1" id="product_status" checked>
                            <label class="form-check-label" for="product_status">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ms-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-ms-save" id="productFormSubmit"><i class="bi bi-check2"></i> Save Product</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function ($) {
    var storeUrl = @json(route('products.store'));
    var modal = document.getElementById('productFormModal');
    var form = document.getElementById('productForm');

    function clearErr(el) {
        if (!el) return;
        el.classList.remove('is-invalid');
        var err = document.querySelector('#productFormModal .field-error[data-error-for="' + el.id + '"]');
        if (err) { err.classList.remove('show'); err.textContent = ''; }
    }
    function showErr(el, msg) {
        if (!el) return;
        el.classList.add('is-invalid');
        var err = document.querySelector('#productFormModal .field-error[data-error-for="' + el.id + '"]');
        if (err) { err.textContent = msg; err.classList.add('show'); }
    }

    if (modal && form) {
        var titleEl = document.getElementById('productFormTitle');
        var subEl = document.getElementById('productFormSub');
        var methodEl = document.getElementById('product_form_method');
        var submitEl = document.getElementById('productFormSubmit');
        var nameEl = document.getElementById('product_name');
        var codeEl = document.getElementById('product_code');
        var descEl = document.getElementById('product_description');
        var statusEl = document.getElementById('product_status');

        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Product';
            if (subEl) subEl.textContent = 'Create a product for leads and loan cases.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Product';
            form.reset();
            if (nameEl) nameEl.value = '';
            if (codeEl) codeEl.value = '';
            if (descEl) descEl.value = '';
            if (statusEl) statusEl.checked = true;
            clearErr(nameEl);
            clearErr(codeEl);
        }

        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Product';
            if (subEl) subEl.textContent = 'Update product used across leads and loan cases.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Product';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            if (codeEl) codeEl.value = btn.getAttribute('data-code') || '';
            if (descEl) descEl.value = btn.getAttribute('data-description') || '';
            if (statusEl) statusEl.checked = btn.getAttribute('data-status') === '1';
            clearErr(nameEl);
            clearErr(codeEl);
        }

        modal.addEventListener('show.bs.modal', function (e) {
            var t = e.relatedTarget;
            if (t && t.getAttribute('data-mode') === 'edit') fillEdit(t); else resetAdd();
        });
        modal.addEventListener('hidden.bs.modal', resetAdd);

        [nameEl, codeEl, descEl].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', function () { clearErr(el); });
        });

        form.addEventListener('submit', function (e) {
            var ok = true;
            clearErr(nameEl);
            clearErr(codeEl);
            if (!String(nameEl.value || '').trim()) {
                showErr(nameEl, 'Product name is required.');
                ok = false;
            }
            if (!String(codeEl.value || '').trim()) {
                showErr(codeEl, 'Product code is required.');
                ok = false;
            }
            if (!ok) {
                e.preventDefault();
                (document.querySelector('#productFormModal .is-invalid') || nameEl).focus();
            }
        });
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
            paging: true,
            pageLength: 10,
            lengthChange: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
            info: true,
            ordering: true,
            searching: true,
            autoWidth: false,
            pagingType: 'simple_numbers',
            order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: [0, 4] },
                { width: '48px', targets: 0 },
                { width: '120px', targets: 2 },
                { width: '118px', targets: 3 },
                { width: '72px', targets: 4 }
            ],
            dom: 't<"ms-dt-foot"i<"ms-dt-right"lp>>',
            language: {
                emptyTable: 'No products found.',
                zeroRecords: 'No matching products.',
                info: 'Showing _START_–_END_ of _TOTAL_',
                infoEmpty: 'Showing 0 entries',
                infoFiltered: '(filtered from _MAX_ total)',
                lengthMenu: 'Rows _MENU_',
                paginate: {
                    previous: '<i class="bi bi-chevron-left"></i>',
                    next: '<i class="bi bi-chevron-right"></i>'
                }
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
