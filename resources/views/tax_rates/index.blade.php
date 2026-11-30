@extends('layouts.app')

@push('styles')
@include('goal.partials.masters_page_styles')
<style>
.ms-page .rate-chip{
    display:inline-flex;align-items:center;padding:.12rem .5rem;border-radius:6px;
    background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;
    font-size:.78rem;font-weight:700;font-variant-numeric:tabular-nums;
}
.ms-page .type-pill.fixed{background:#ffedd5;color:#c2410c}
</style>
@endpush

@section('content')
@php
    $u = auth()->user();
    $isSuper = (int) ($u->crm_role_type ?? -1) === 0;
    $canCreate = $isSuper || $u->hasCrmPermission('create_crm_tax_guard') || $u->hasCrmPermission('manage_crm_tax_guard');
    $canEdit = $isSuper || $u->hasCrmPermission('edit_crm_tax_guard') || $u->hasCrmPermission('manage_crm_tax_guard');
    $canDelete = $isSuper || $u->hasCrmPermission('delete_crm_tax_guard') || $u->hasCrmPermission('manage_crm_tax_guard');
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        return strtoupper(substr($parts[0] ?? 'T', 0, 1).substr($parts[1] ?? ($parts[0] ?? 'X'), 0, 1));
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
                <li>Tax Rates</li>
            </ol>
            <h1 class="page-title">Tax Rates</h1>
            <div class="page-sub">Tax master used on Products (Taxable / Tax dropdown).</div>
        </div>
        <div class="hero-actions">
            <a href="{{ route('products.index') }}" class="btn-ms-ghost"><i class="bi bi-box-seam"></i> Products</a>
            <a href="{{ route('product_categories.index') }}" class="btn-ms-ghost"><i class="bi bi-tags"></i> Categories</a>
            @if($canCreate)
                <button type="button" class="btn-ms-primary" data-bs-toggle="modal" data-bs-target="#taxFormModal" data-mode="add">
                    <i class="bi bi-plus-lg"></i> Add Tax
                </button>
            @endif
        </div>
    </div>

    <div class="kpi-row">
        <div class="stat-tile tone-blue">
            <span class="stat-icon"><i class="bi bi-percent"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</p>
                <p class="stat-label">Total Taxes</p>
            </span>
        </div>
        <div class="stat-tile tone-green">
            <span class="stat-icon"><i class="bi bi-pie-chart"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['percentage'] ?? 0) }}</p>
                <p class="stat-label">Percentage</p>
            </span>
        </div>
        <div class="stat-tile tone-orange">
            <span class="stat-icon"><i class="bi bi-cash-coin"></i></span>
            <span class="stat-meta">
                <p class="stat-value">{{ number_format($kpis['fixed'] ?? 0) }}</p>
                <p class="stat-label">Fixed</p>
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
                <h5><i class="bi bi-receipt"></i> Tax Master</h5>
                <p class="head-sub">Add GST / tax rates for product pricing</p>
            </div>
            <div class="head-tools">
                <span class="head-badge" id="msCountBadge"><i class="bi bi-collection"></i> {{ $taxRates->count() }} shown</span>
                <div class="ms-status-wrap">
                    <select id="msTypeFilter" class="form-select js-select2" data-search="false" data-allow-clear="false" data-placeholder="All types">
                        <option value="">All types</option>
                        <option value="percentage">Percentage</option>
                        <option value="fixed">Fixed</option>
                    </select>
                </div>
                <div class="ms-dt-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="msTableSearch" class="form-control" placeholder="Search tax name">
                </div>
            </div>
        </div>
        <div class="ms-table-shell">
            <div class="ms-table-wrap">
                <table id="msTable" class="table align-middle ms-datatable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="col-num">#</th>
                            <th>Tax</th>
                            <th style="width:110px">Rate</th>
                            <th style="width:120px">Type</th>
                            <th style="width:140px">Country</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($taxRates as $i => $tax)
                        <tr data-type="{{ $tax->type }}">
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="name-cell">
                                    <span class="name-mark">{{ $initials($tax->name) }}</span>
                                    <span class="name-title">{{ $tax->name }}</span>
                                </div>
                            </td>
                            <td data-order="{{ (float) $tax->rate }}">
                                <span class="rate-chip">
                                    {{ rtrim(rtrim(number_format((float) $tax->rate, 2, '.', ''), '0'), '.') }}{{ $tax->type === 'percentage' ? '%' : '' }}
                                </span>
                            </td>
                            <td>
                                <span class="type-pill {{ $tax->type === 'fixed' ? 'fixed' : '' }}">
                                    {{ $tax->type === 'fixed' ? 'Fixed' : 'Percentage' }}
                                </span>
                            </td>
                            <td><span class="muted-cell" style="color:#64748b;font-size:.82rem">{{ $tax->country ?: '—' }}</span></td>
                            <td class="col-actions">
                                <div class="actions-cell">
                                    @if($canEdit)
                                        <button type="button" class="action-btn" title="Edit"
                                            data-bs-toggle="modal" data-bs-target="#taxFormModal" data-mode="edit"
                                            data-name="{{ $tax->name }}" data-rate="{{ $tax->rate }}"
                                            data-type="{{ $tax->type }}" data-country="{{ $tax->country }}"
                                            data-update-url="{{ route('tax_rates.update', $tax) }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('tax_rates.destroy', $tax) }}" method="POST" class="d-inline js-tax-delete">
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
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="bi bi-percent"></i>
                                    No tax rates yet. Add GST 5%, 12%, 18% to use on Products.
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
<div class="modal fade ms-modal" id="taxFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('tax_rates.store') }}" class="modal-content" id="taxForm" novalidate>
            @csrf
            <input type="hidden" name="_method" id="tax_form_method" value="POST">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <span class="modal-icon"><i class="bi bi-percent"></i></span>
                    <div>
                        <h5 class="modal-title" id="taxFormTitle">Add Tax</h5>
                        <p class="modal-sub" id="taxFormSub">Create a tax rate for products.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="tax_name">Name <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-tag"></i>
                            <input type="text" name="name" id="tax_name" class="form-control" maxlength="100" placeholder="e.g. GST 18%" data-required="true" data-label="Name">
                        </div>
                        <div class="field-error" data-error-for="tax_name"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="tax_rate">Rate <span class="text-danger">*</span></label>
                        <div class="field-icon">
                            <i class="bi bi-123"></i>
                            <input type="number" name="rate" id="tax_rate" class="form-control" step="0.01" min="0" max="100" placeholder="18" data-required="true" data-label="Rate">
                        </div>
                        <div class="field-error" data-error-for="tax_rate"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="tax_type">Type <span class="text-danger">*</span></label>
                        <select name="type" id="tax_type" class="form-select js-select2" data-search="false" data-allow-clear="false" data-required="true" data-label="Type">
                            <option value="percentage">Percentage</option>
                            <option value="fixed">Fixed</option>
                        </select>
                        <div class="field-error" data-error-for="tax_type"></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="tax_country">Country</label>
                        <div class="field-icon">
                            <i class="bi bi-geo-alt"></i>
                            <input type="text" name="country" id="tax_country" class="form-control" maxlength="100" placeholder="e.g. India">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ms-cancel" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancel</button>
                <button type="submit" class="btn-ms-save" id="taxFormSubmit"><i class="bi bi-check2"></i> Save Tax</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function ($) {
    var storeUrl = @json(route('tax_rates.store'));
    var modal = document.getElementById('taxFormModal');
    var form = document.getElementById('taxForm');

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
        var titleEl = document.getElementById('taxFormTitle');
        var subEl = document.getElementById('taxFormSub');
        var methodEl = document.getElementById('tax_form_method');
        var submitEl = document.getElementById('taxFormSubmit');
        var nameEl = document.getElementById('tax_name');
        var rateEl = document.getElementById('tax_rate');
        var typeEl = document.getElementById('tax_type');
        var countryEl = document.getElementById('tax_country');

        function setType(val) {
            if (!typeEl) return;
            typeEl.value = val || 'percentage';
            if ($(typeEl).hasClass('select2-hidden-accessible')) {
                $(typeEl).val(typeEl.value).trigger('change.select2');
            }
        }
        function resetAdd() {
            form.setAttribute('action', storeUrl);
            methodEl.value = 'POST';
            titleEl.textContent = 'Add Tax';
            if (subEl) subEl.textContent = 'Create a tax rate for products.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Save Tax';
            form.reset();
            if (nameEl) nameEl.value = '';
            if (rateEl) rateEl.value = '';
            setType('percentage');
            if (countryEl) countryEl.value = 'India';
            [nameEl, rateEl, typeEl].forEach(clearErr);
        }
        function fillEdit(btn) {
            form.setAttribute('action', btn.getAttribute('data-update-url') || storeUrl);
            methodEl.value = 'PUT';
            titleEl.textContent = 'Edit Tax';
            if (subEl) subEl.textContent = 'Update tax rate used on products.';
            submitEl.innerHTML = '<i class="bi bi-check2"></i> Update Tax';
            if (nameEl) nameEl.value = btn.getAttribute('data-name') || '';
            if (rateEl) rateEl.value = btn.getAttribute('data-rate') || '';
            setType(btn.getAttribute('data-type') || 'percentage');
            if (countryEl) countryEl.value = btn.getAttribute('data-country') || '';
        }
        modal.addEventListener('show.bs.modal', function (e) {
            var t = e.relatedTarget;
            if (t && t.getAttribute('data-mode') === 'edit') fillEdit(t); else resetAdd();
        });
        modal.addEventListener('hidden.bs.modal', resetAdd);

        form.addEventListener('submit', function (e) {
            var ok = true;
            [nameEl, rateEl, typeEl].forEach(clearErr);
            if (!String(nameEl.value || '').trim()) { showErr(nameEl, 'Name is required.'); ok = false; }
            var rate = String(rateEl.value || '').trim();
            if (!rate) { showErr(rateEl, 'Rate is required.'); ok = false; }
            else if (isNaN(Number(rate)) || Number(rate) < 0 || Number(rate) > 100) { showErr(rateEl, 'Rate must be between 0 and 100.'); ok = false; }
            if (!String(typeEl.value || '').trim()) { showErr(typeEl, 'Type is required.'); ok = false; }
            if (!ok) { e.preventDefault(); }
        });
    }

    $(function () {
        $(document).on('submit', 'form.js-tax-delete', function (e) {
            e.preventDefault();
            var form = this;
            if (typeof Swal === 'undefined') {
                if (confirm('Delete this tax rate?')) form.submit();
                return;
            }
            Swal.fire({
                title: 'Delete tax rate?',
                text: 'Products using this tax may need updating.',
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
                var type = $('#msTypeFilter').val() || '';
                if (!type) return true;
                var row = settings.aoData[dataIndex] && settings.aoData[dataIndex].nTr;
                return row ? String(row.getAttribute('data-type') || '') === String(type) : true;
            });
        }
        var dt = $('#msTable').DataTable({
            paging: true, pageLength: 10, lengthChange: true,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
            info: true, ordering: true, searching: true, autoWidth: false,
            pagingType: 'simple_numbers', order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: [0, 5] },
                { width: '48px', targets: 0 }, { width: '110px', targets: 2 },
                { width: '120px', targets: 3 }, { width: '140px', targets: 4 }, { width: '88px', targets: 5 }
            ],
            dom: 't<"ms-dt-foot"i<"ms-dt-right"lp>>',
            language: {
                emptyTable: 'No tax rates found.', zeroRecords: 'No matching tax rates.',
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
        var $type = $('#msTypeFilter');
        if ($type.length && $.fn.select2 && !$type.hasClass('select2-hidden-accessible') && window.IsarvaSelect2) {
            window.IsarvaSelect2.initOne($type[0]);
        }
        $type.on('change select2:select', function () { dt.draw(); });
    });
})(jQuery);
</script>
@endpush
