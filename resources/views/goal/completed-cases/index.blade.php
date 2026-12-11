@extends('layouts.app')

@push('styles')
<style>
.lc-page{color:#1e293b}
.lc-page .lc-hero-banner{
    position:relative;overflow:hidden;
    display:flex;align-items:center;justify-content:space-between;gap:1.25rem;
    min-height:118px;margin-bottom:1.15rem;padding:1.15rem 1.35rem;
    border-radius:20px;border:1px solid #e8e4f8;
    background:linear-gradient(118deg,#f4f0ff 0%,#eef4ff 48%,#f7f9ff 100%);
    box-shadow:0 10px 28px rgba(148,163,184,.12);
}
.lc-page .lc-hero-waves{position:absolute;inset:0;pointer-events:none;z-index:0;opacity:.9}
.lc-page .lc-hero-waves svg{width:100%;height:100%;display:block}
.lc-page .lc-hero-links{display:flex;flex-wrap:wrap;gap:8px;margin-top:.75rem}
.lc-page .lc-hero-link{
    height:34px;padding:0 12px;border-radius:9px;border:1px solid #dbe3f0;background:#fff;color:#334155;
    font-size:.78rem;font-weight:650;text-decoration:none;display:inline-flex;align-items:center;gap:5px;
}
.lc-page .lc-hero-link:hover{background:#f8fafc;color:#0f172a}
.lc-page .lc-hero-main{position:relative;z-index:1;display:flex;align-items:center;gap:14px;min-width:0}
.lc-page .page-hero-icon{
    width:52px;height:52px;border-radius:14px;flex-shrink:0;
    background:linear-gradient(145deg,#4f46e5 0%,var(--theme-primary) 55%,#7c3aed 100%);
    color:#fff;display:inline-flex;align-items:center;justify-content:center;
    font-size:1.3rem;box-shadow:0 12px 24px rgba(79,70,229,.28);
}
.lc-page .page-title{font-size:1.55rem;font-weight:800;color:#0f172a;margin:0;line-height:1.2;letter-spacing:-.02em}
.lc-page .page-sub{color:#64748b;font-size:.9rem;margin-top:4px;line-height:1.4}
.lc-page .kpi-row{margin-bottom:.85rem}
.lc-page .stat-tile{
    --tile-ink:var(--theme-primary-hover);--tile-soft:var(--theme-100);--tile-fill:#fff;--tile-ring:var(--theme-primary-ring);
    position:relative;overflow:hidden;height:100%;
    border:1px solid var(--theme-card-border, #E2E8F0);border-radius:12px;padding:.7rem .85rem;
    background:var(--tile-fill);
    box-shadow:0 1px 2px rgba(15,23,42,.04),0 6px 14px rgba(148,163,184,.10);
    display:flex;flex-direction:row;align-items:center;gap:.75rem;
}
.lc-page a.stat-tile{text-decoration:none;color:inherit}
.lc-page a.stat-tile:hover{border-color:var(--tile-soft);box-shadow:0 4px 14px var(--tile-ring)}
.lc-page a.stat-tile.is-active{outline:2px solid var(--theme-primary);outline-offset:1px}
.lc-page .stat-tile.tone-blue{border-left:3px solid var(--theme-primary)}
.lc-page .stat-tile.tone-green{border-left:3px solid #16a34a}
.lc-page .stat-tile.tone-purple{border-left:3px solid #7c3aed}
.lc-page .stat-icon{
    width:34px;height:34px;border-radius:10px;flex-shrink:0;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--theme-100);color:var(--theme-primary-hover);font-size:.95rem;
}
.lc-page .stat-label{margin:0;font-size:.72rem;font-weight:700;color:#64748b;letter-spacing:.02em;text-transform:uppercase}
.lc-page .stat-chip{display:block;margin-top:2px;color:#94a3b8;font-size:.68rem;font-weight:500}
.lc-page .stat-meta{min-width:0;flex:1 1 auto}
.lc-page .stat-value{margin:0 0 0 auto;font-size:1.35rem;font-weight:800;color:#0f172a;line-height:1}
.lc-page .lc-filter-card{
    background:#fff;border:1px solid #e8edf5;border-radius:16px;
    box-shadow:0 10px 28px rgba(148,163,184,.14);
    padding:1rem 1.15rem;margin-bottom:1rem;
}
.lc-page .filter-grid{
    display:grid;
    grid-template-columns:minmax(200px,1.5fr) repeat(3,minmax(130px,1fr)) minmax(180px,1.1fr) auto;
    gap:12px;align-items:end;
}
.lc-page .filter-grid label{display:block;font-size:.78rem;font-weight:600;color:#64748b;margin:0 0 6px}
.lc-page .filter-grid .form-control,.lc-page .filter-grid .form-select{
    min-height:40px;height:40px;border-radius:10px;border:1px solid #d1d5db;font-size:.9rem;background:#fff;
}
.lc-page .lc-search{position:relative}
.lc-page .lc-search > i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;z-index:2}
.lc-page .lc-search .form-control{padding-left:38px}
.lc-page .lc-date{position:relative}
.lc-page .lc-date > i{position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#94a3b8}
.lc-page .filter-actions{display:flex;align-items:end;gap:8px;flex-wrap:wrap}
.lc-page .btn-reset{
    height:40px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;color:#334155;
    padding:0 14px;font-weight:600;font-size:.85rem;text-decoration:none;
    display:inline-flex;align-items:center;gap:6px;
}
.lc-page .table-card{
    background:#fff;border:1px solid #e2e8f0;border-radius:16px;
    box-shadow:0 10px 28px rgba(148,163,184,.14);overflow:hidden;
}
.lc-page .table-card-head{
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;
    gap:.65rem;padding:.85rem 1.15rem;border-bottom:1px solid #eef2f7;
}
.lc-page .table-head-left{display:flex;align-items:flex-start;gap:12px;min-width:0}
.lc-page .table-card-head h5{margin:0;font-size:1.08rem;font-weight:800;color:#0f172a}
.lc-page .section-icon{
    width:42px;height:42px;border-radius:12px;
    background:linear-gradient(145deg,var(--theme-100),var(--theme-200));color:var(--theme-primary-hover);
    display:inline-flex;align-items:center;justify-content:center;font-size:1.1rem;
}
.lc-page .head-sub{margin:4px 0 0;font-size:.82rem;color:#64748b}
.lc-page .cases-table-wrap{overflow-x:auto;background:#fff}
.lc-page .cases-table-wrap table{min-width:1100px;width:100%;margin:0}
.lc-page table thead th{
    font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;
    color:#64748b;font-weight:700;background:#f1f5f9;
    border-bottom:1px solid #e2e8f0;white-space:nowrap;padding:.8rem .9rem;
}
.lc-page table tbody td{
    vertical-align:middle;font-size:.875rem;color:#334155;
    border-color:#eef2f7;padding:.85rem .9rem;white-space:nowrap;
}
.lc-page table tbody tr:hover{background:#f8fbff}
.lc-page .case-link{
    font-weight:800;color:var(--theme-primary);text-decoration:none;
    font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.82rem;
}
.lc-page .case-link:hover{text-decoration:underline}
.lc-page .cust-cell{display:flex;align-items:center;gap:10px}
.lc-page .cust-avatar{
    width:36px;height:36px;border-radius:999px;
    display:inline-flex;align-items:center;justify-content:center;
    background:linear-gradient(145deg,var(--theme-100),var(--theme-200));color:var(--theme-primary-hover);
    font-size:.72rem;font-weight:800;
}
.lc-page .cust-name{font-weight:700;color:#0f172a}
.lc-page .cust-mobile{font-size:.78rem;color:#64748b}
.lc-page .product-pill{
    display:inline-flex;align-items:center;gap:6px;
    padding:.28rem .7rem;border-radius:999px;font-size:.74rem;font-weight:700;
    background:#ecfdf5;color:#059669;
}
.lc-page .branch-cell{display:inline-flex;align-items:center;gap:6px;color:#475569;font-weight:600}
.lc-page .person-cell{display:flex;flex-direction:column;gap:2px}
.lc-page .person-cell .p-name{font-weight:700;color:#0f172a}
.lc-page .person-cell .p-role{font-size:.72rem;color:#64748b;font-weight:600}
.lc-page .muted-dash{color:#94a3b8}
.lc-page .lead-ref{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.78rem;font-weight:700;color:#475569;text-decoration:none}
.lc-page .amount-cell,.lc-page .reco-cell{font-weight:700;color:#0f172a}
.lc-page .status-pill{
    display:inline-flex;align-items:center;padding:.3rem .75rem;border-radius:999px;
    font-size:.74rem;font-weight:700;background:#dcfce7;color:#15803d;
}
.lc-page .status-pill.is-released{background:#ccfbf1;color:#0f766e}
.lc-page .updated-cell{display:inline-flex;align-items:center;gap:6px;color:#64748b}
.lc-page .action-btn{
    width:34px;height:34px;border-radius:10px;border:1px solid #dbe3f0;background:#fff;
    display:inline-flex;align-items:center;justify-content:center;color:var(--theme-primary);text-decoration:none;
}
.lc-page .table-footer-bar{
    display:flex;justify-content:space-between;align-items:center;gap:12px;
    padding:.75rem 1.15rem;border-top:1px solid #eef2f7;font-size:.82rem;color:#64748b;
}
.lc-page .empty-state{padding:2.2rem 1rem;text-align:center;color:#64748b}
@media (max-width: 991px){
    .lc-page .filter-grid{grid-template-columns:1fr 1fr}
}
</style>
@endpush

@section('content')
@php
    $roleLabel = function ($user) {
        if (! $user) {
            return null;
        }
        return match ((int) ($user->crm_role_type ?? -1)) {
            8 => 'BM', 10 => 'JSM', 11 => 'SM', 12 => 'SSM',
            default => strtoupper((string) ($user->job_role ?: 'User')),
        };
    };
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $a = strtoupper(substr($parts[0] ?? 'C', 0, 1));
        $b = strtoupper(substr($parts[1] ?? ($parts[0] ?? 'S'), 0, 1));
        return $a.$b;
    };
    $bmReco = function ($case) {
        return \App\Helpers\MoneyFormatter::parseAmount(data_get($case->bm_reco, 'amount'));
    };
    $fmtInr = function ($amount) {
        return '₹ '.number_format((float) $amount, 0);
    };
@endphp

<div class="container-fluid p-4 lc-page">
    <div class="lc-hero-banner">
        <div class="lc-hero-waves" aria-hidden="true">
            <svg viewBox="0 0 900 140" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 90 C120 50 220 120 340 70 C460 20 560 110 700 60 C800 30 860 80 900 55 L900 140 L0 140 Z" fill="rgba(167,139,250,.18)"/>
                <path d="M0 105 C140 75 250 130 390 95 C530 60 620 120 760 85 C840 65 880 95 900 80 L900 140 L0 140 Z" fill="rgba(96,165,250,.14)"/>
            </svg>
        </div>
        <div class="lc-hero-main">
            <span class="page-hero-icon"><i class="bi bi-check2-circle"></i></span>
            <div>
                <h1 class="page-title">Completed Cases</h1>
                <div class="page-sub">Cases close here after Accounts releases payout. Open a case to review the full journey.</div>
                <div class="lc-hero-links">
                    @if(auth()->user()?->hasCrmPermission('view_loan_cases_guard'))
                        <a class="lc-hero-link" href="{{ route('goal.cases.index') }}"><i class="bi bi-briefcase"></i> Active Loan Cases</a>
                    @endif
                    <a class="lc-hero-link" style="background:#059669;color:#fff;border-color:#059669;"
                       href="{{ route('goal.mis-reports.export', array_filter([
                           'report' => 'completed_cases',
                           'format' => 'xlsx',
                           'plain' => 1,
                           'branch' => request('branch_id'),
                           'product' => request('product'),
                           'date_from' => request('date_from'),
                           'date_to' => request('date_to'),
                       ])) }}">
                        <i class="bi bi-file-earmark-excel-fill"></i> Export to Excel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row kpi-row g-2">
        <div class="col-6 col-md-4">
            <a class="stat-tile tone-blue {{ ! request('status') ? 'is-active' : '' }}" href="{{ route('goal.completed-cases.index') }}">
                <span class="stat-icon"><i class="bi bi-collection"></i></span>
                <div class="stat-meta"><p class="stat-label">Completed</p><span class="stat-chip">All closed journeys</span></div>
                <div class="stat-value">{{ number_format($kpis['total'] ?? 0) }}</div>
            </a>
        </div>
        <div class="col-6 col-md-4">
            <a class="stat-tile tone-purple {{ request('status') === 'Payout Released' ? 'is-active' : '' }}" href="{{ route('goal.completed-cases.index', ['status' => 'Payout Released']) }}">
                <span class="stat-icon"><i class="bi bi-shield-check"></i></span>
                <div class="stat-meta"><p class="stat-label">Payout Released</p><span class="stat-chip">Accounts released</span></div>
                <div class="stat-value">{{ number_format($kpis['released'] ?? 0) }}</div>
            </a>
        </div>
        <div class="col-6 col-md-4">
            <a class="stat-tile tone-green {{ request('status') === 'Case Completed' ? 'is-active' : '' }}" href="{{ route('goal.completed-cases.index', ['status' => 'Case Completed']) }}">
                <span class="stat-icon"><i class="bi bi-cash-stack"></i></span>
                <div class="stat-meta"><p class="stat-label">Payout Paid</p><span class="stat-chip">Branch payout done</span></div>
                <div class="stat-value">{{ number_format($kpis['paid'] ?? 0) }}</div>
            </a>
        </div>
    </div>

    <div class="lc-filter-card">
        <form method="GET" action="{{ route('goal.completed-cases.index') }}" class="filter-grid" id="lcFilterForm">
            <input type="hidden" name="date_from" id="date_from" value="{{ request('date_from') }}">
            <input type="hidden" name="date_to" id="date_to" value="{{ request('date_to') }}">
            <div>
                <label for="lc_q">Search</label>
                <div class="lc-search">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" id="lc_q" class="form-control" placeholder="Search by Case No. / Customer..." value="{{ request('q') }}">
                </div>
            </div>
            <div>
                <label for="lc_branch">Branch</label>
                <select name="branch" id="lc_branch" class="form-select">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" @selected((string) request('branch') === (string) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lc_status">Status</label>
                <select name="status" id="lc_status" class="form-select">
                    <option value="">All Status</option>
                    <option value="Payout Released" @selected(request('status') === 'Payout Released')>Payout Released</option>
                    <option value="Case Completed" @selected(request('status') === 'Case Completed')>Case Completed</option>
                </select>
            </div>
            <div>
                <label for="lc_product">Product</label>
                <select name="product" id="lc_product" class="form-select">
                    <option value="">All Products</option>
                    @foreach($products as $p)
                        <option value="{{ $p->product_name }}" @selected(request('product') === $p->product_name)>{{ $p->product_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lcDateRange">Date Range</label>
                <div class="lc-date">
                    <input type="text" id="lcDateRange" class="form-control" placeholder="Select Date Range" autocomplete="off" readonly>
                    <i class="bi bi-calendar3"></i>
                </div>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn-reset"><i class="bi bi-funnel"></i> Apply</button>
                <a href="{{ route('goal.completed-cases.index') }}" class="btn-reset"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="table-card-head">
            <div class="table-head-left">
                <span class="section-icon"><i class="bi bi-table"></i></span>
                <div>
                    <h5>Completed Case List</h5>
                    <p class="head-sub">{{ number_format($cases->total()) }} case{{ $cases->total() === 1 ? '' : 's' }} — click a case to view the full journey</p>
                </div>
            </div>
        </div>
        <div class="cases-table-wrap">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Case No.</th>
                        <th>Customer</th>
                        <th>Product</th>
                        <th>Lead Ref</th>
                        <th>Amount</th>
                        <th>Branch</th>
                        <th>Branch Manager</th>
                        <th>Assigned To</th>
                        <th>BM Reco</th>
                        <th>Case Status</th>
                        <th>Updated On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($cases as $case)
                    @php
                        $reco = $bmReco($case);
                        $bmId = (int) ($caseBranchManagerIds[$case->id] ?? 0);
                        $bmUser = $bmId ? ($branchManagersById[$bmId] ?? null) : null;
                        $owner = $case->owner;
                        $listStatus = $case->listStageLabel() ?: 'Payout Released';
                        $journeyUrl = route('goal.completed-cases.show', $case);
                    @endphp
                    <tr>
                        <td><a class="case-link" href="{{ $journeyUrl }}">{{ $case->case_no }}</a></td>
                        <td>
                            <div class="cust-cell">
                                <span class="cust-avatar">{{ $initials($case->customer_name) }}</span>
                                <div>
                                    <div class="cust-name">{{ $case->customer_name }}</div>
                                    @if($case->mobile)<div class="cust-mobile">{{ $case->mobile }}</div>@endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($case->product)
                                <span class="product-pill"><i class="bi bi-house-door"></i> {{ $case->product }}</span>
                            @else
                                <span class="muted-dash">—</span>
                            @endif
                        </td>
                        <td>
                            @if($case->lead)
                                <a class="lead-ref" href="{{ route('goal.leads.show', $case->lead) }}">{{ $case->lead->ref_no }}</a>
                            @else
                                <span class="muted-dash">—</span>
                            @endif
                        </td>
                        <td class="amount-cell">{{ $case->loan_amount !== null ? $fmtInr($case->loan_amount) : '—' }}</td>
                        <td><span class="branch-cell"><i class="bi bi-building"></i> {{ $case->orgUnit?->name ?? '—' }}</span></td>
                        <td>
                            @if($bmUser)
                                <div class="person-cell">
                                    <span class="p-name">{{ $bmUser->name }}</span>
                                    <span class="p-role">{{ $roleLabel($bmUser) }}</span>
                                </div>
                            @else
                                <span class="muted-dash">—</span>
                            @endif
                        </td>
                        <td>
                            @if($owner)
                                <div class="person-cell">
                                    <span class="p-name">{{ $owner->name }}</span>
                                    <span class="p-role">{{ $roleLabel($owner) }}</span>
                                </div>
                            @else
                                <span class="muted-dash">—</span>
                            @endif
                        </td>
                        <td class="reco-cell">{{ $reco !== null ? $fmtInr($reco) : '—' }}</td>
                        <td>
                            <span class="status-pill {{ $listStatus === 'Payout Released' ? 'is-released' : '' }}">{{ $listStatus }}</span>
                        </td>
                        <td><span class="updated-cell"><i class="bi bi-calendar3"></i> {{ optional($case->updated_at)->format('d M Y') ?? '—' }}</span></td>
                        <td>
                            <a href="{{ $journeyUrl }}" class="action-btn" title="View complete journey"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12">
                            <div class="empty-state">
                                <i class="bi bi-check2-circle" style="font-size:1.6rem;display:block;margin-bottom:8px;opacity:.5"></i>
                                No completed cases yet. A case appears here after Accounts releases payout.
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($cases->total() > 0)
            <div class="table-footer-bar">
                <div>Showing {{ $cases->firstItem() }}—{{ $cases->lastItem() }} of {{ $cases->total() }}</div>
                <div>{{ $cases->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('lcFilterForm');
    var rangeEl = document.getElementById('lcDateRange');
    var fromEl = document.getElementById('date_from');
    var toEl = document.getElementById('date_to');
    if (rangeEl && window.flatpickr) {
        var defaultDates = [];
        if (fromEl && fromEl.value) defaultDates.push(fromEl.value);
        if (toEl && toEl.value) defaultDates.push(toEl.value);
        flatpickr(rangeEl, {
            mode: 'range',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd-m-Y',
            allowInput: false,
            defaultDate: defaultDates.length ? defaultDates : null,
            onClose: function (selectedDates) {
                if (!fromEl || !toEl || !form) return;
                if (selectedDates.length === 1) {
                    fromEl.value = toEl.value = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                } else if (selectedDates.length >= 2) {
                    fromEl.value = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                    toEl.value = flatpickr.formatDate(selectedDates[1], 'Y-m-d');
                } else {
                    fromEl.value = '';
                    toEl.value = '';
                }
            }
        });
    }
})();
</script>
@endpush
