@extends('layouts.app')

@push('styles')
@include('goal.partials.masters_page_styles')
<style>
.ms-page .col-code{width:110px}
.ms-page .col-price{width:120px}
.ms-page .col-owner{width:140px}
.ms-page .code-pill{
    display:inline-flex;align-items:center;padding:.12rem .45rem;border-radius:6px;
    background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;
    font-size:.74rem;font-weight:700;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
}
.ms-page .price-cell{font-weight:700;color:#0f172a;white-space:nowrap;font-variant-numeric:tabular-nums}
.ms-page .muted-cell{color:#64748b;font-size:.82rem}
.ms-page .col-actions{width:100px}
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
    $canDeleteProduct = $u->hasCrmPermission('delete_crm_product_guard') || $canGoalMasters;
    $kpis = $kpis ?? ['total' => $products->count(), 'active' => 0, 'inactive' => 0];
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'P', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'R'), 0, 1));
    };
    $fmtInr = function ($n) {
        $parsed = \App\Helpers\MoneyFormatter::parseAmount($n);
        if ($parsed === null) {
            return '—';
        }
        return '₹ '.\App\Helpers\MoneyFormatter::formatIndian($parsed, 2);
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
            <a href="{{ route('product_categories.index') }}" class="btn-ms-ghost"><i class="bi bi-tags"></i> Categories</a>
            <a href="{{ route('tax_rates.index') }}" class="btn-ms-ghost"><i class="bi bi-percent"></i> Tax Rates</a>
            @if($canCreateProduct)
                <a href="{{ route('products.create') }}" class="btn-ms-primary"><i class="bi bi-plus-lg"></i> Add Product</a>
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
                <p class="head-sub">Name, code, pricing and tax configuration</p>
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
                            <th>Category</th>
                            <th class="col-owner">Owner</th>
                            <th class="col-price">Unit Price</th>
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
                                        @if($product->tax_status)
                                            <div class="name-desc">
                                                Taxable
                                                @if($product->taxRate->isNotEmpty())
                                                    · {{ $product->taxRate->pluck('name')->join(', ') }}
                                                @endif
                                            </div>
                                        @elseif(filled($product->commission_rate))
                                            <div class="name-desc">Commission {{ $product->commission_rate }}%</div>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td><span class="code-pill">{{ $product->product_code }}</span></td>
                            <td>
                                <span class="muted-cell">{{ optional($product->category)->category_name ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="muted-cell">{{ optional($product->owner)->name ?? '—' }}</span>
                            </td>
                            <td data-order="{{ (float) $product->unit_price }}">
                                <span class="price-cell">{{ $fmtInr($product->unit_price) }}</span>
                            </td>
                            <td data-order="{{ $isActive ? 1 : 0 }}">
                                <span class="status-pill {{ $isActive ? 'active' : 'inactive' }}">
                                    <i class="bi {{ $isActive ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    @if($canEditProduct)
                                        <a href="{{ route('products.edit', $product->id) }}" class="action-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    @if($canDeleteProduct)
                                        <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="d-inline js-product-delete">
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
                            <td colspan="8">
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
@endsection

@push('scripts')
<script>
(function ($) {
    $(function () {
        $(document).on('submit', 'form.js-product-delete', function (event) {
            event.preventDefault();
            var form = this;
            if (typeof Swal === 'undefined') {
                if (confirm('Delete this product?')) form.submit();
                return;
            }
            Swal.fire({
                title: 'Delete product?',
                text: "You won't be able to revert this.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0D9488',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it'
            }).then(function (result) {
                if (result.isConfirmed) form.submit();
            });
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
                { orderable: false, searchable: false, targets: [0, 7] },
                { width: '48px', targets: 0 },
                { width: '110px', targets: 2 },
                { width: '140px', targets: 4 },
                { width: '120px', targets: 5 },
                { width: '118px', targets: 6 },
                { width: '100px', targets: 7 }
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
