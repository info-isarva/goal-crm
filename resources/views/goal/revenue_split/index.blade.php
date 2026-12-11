@extends('layouts.app')

@section('title', 'Revenue Split')

@section('content')
@php
    $inr = function ($n) {
        $num = (float) $n;
        $neg = $num < 0;
        $parts = explode('.', number_format(abs($num), 2, '.', ''));
        $int = $parts[0];
        $dec = $parts[1];
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3));
            $int = $rest.','.$last3;
        }
        return ($neg ? '-₹ ' : '₹ ').$int.'.'.$dec;
    };
    $cleanPct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp
<div class="container-fluid px-3 px-lg-4 py-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color:#0f172a;">
                <i class="bi bi-pie-chart-fill me-2" style="color:#059669;"></i>Revenue Split
            </h4>
            <div class="text-muted small">Split net revenue from completed cases across BM, Sales, and VRM handlers — automatically updates Revenue Ledger, User Targets, and Branch Targets.</div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show small py-2" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show small py-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- KPI Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
                <div class="card-body py-3 d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:42px;height:42px;background:#eff6ff;color:#2563eb;font-size:1.15rem;"><i class="bi bi-briefcase"></i></span>
                    <div>
                        <div class="small text-muted" style="font-size:.74rem;">Completed Cases</div>
                        <div class="fw-bold fs-5" style="color:#0f172a;">{{ $stats['total'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
                <div class="card-body py-3 d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:42px;height:42px;background:#fffbeb;color:#d97706;font-size:1.15rem;"><i class="bi bi-hourglass-split"></i></span>
                    <div>
                        <div class="small text-muted" style="font-size:.74rem;">Pending Split</div>
                        <div class="fw-bold fs-5" style="color:#b45309;">{{ $stats['pending'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
                <div class="card-body py-3 d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:42px;height:42px;background:#f0fdf4;color:#059669;font-size:1.15rem;"><i class="bi bi-check2-circle"></i></span>
                    <div>
                        <div class="small text-muted" style="font-size:.74rem;">Split Completed</div>
                        <div class="fw-bold fs-5" style="color:#059669;">{{ $stats['completed'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
                <div class="card-body py-3 d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:42px;height:42px;background:#f0fdf4;color:#047857;font-size:1.15rem;"><i class="bi bi-currency-rupee"></i></span>
                    <div>
                        <div class="small text-muted" style="font-size:.74rem;">Total Net Revenue Pool</div>
                        <div class="fw-bold fs-5" style="color:#065f46;">{{ $inr($stats['net_pool']) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('goal.revenue-split.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Search</label>
                    <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Case No / Customer / Lender">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Branch</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string) $branchId === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Source</label>
                    <select name="source" class="form-select form-select-sm">
                        <option value="">All Sources</option>
                        <option value="Direct Source" @selected($sourceFilter === 'Direct Source')>Direct Source</option>
                        <option value="VRM Source" @selected($sourceFilter === 'VRM Source')>VRM Source</option>
                        <option value="Connector Source" @selected($sourceFilter === 'Connector Source')>Connector Source</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Split Status</label>
                    <select name="split_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="pending" @selected($splitStatus === 'pending')>Pending Split</option>
                        <option value="completed" @selected($splitStatus === 'completed')>Split Completed</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm text-white flex-grow-1" style="background:#059669;border-color:#059669;font-weight:600;">Apply</button>
                    <a href="{{ route('goal.revenue-split.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold" style="color:#0f172a;">Completed Cases — Revenue Split Queue</h6>
            <span class="badge rounded-pill" style="background:#f1f5f9;color:#334155;">{{ count($rows) }} records</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead style="background:#f8fafc;">
                    <tr class="text-muted text-uppercase" style="font-size:.7rem;letter-spacing:.04em;">
                        <th class="ps-4">#</th>
                        <th>Case Ref</th>
                        <th>Customer</th>
                        <th>Branch</th>
                        <th>Source</th>
                        <th class="text-end">Pay-in (₹)</th>
                        <th class="text-end">Connector Payout (₹)</th>
                        <th class="text-end">Net Revenue Pool (₹)</th>
                        <th>Handlers</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $idx => $r)
                    @php
                        $c = $r['case'];
                        $it = $r['item'];
                        $srcBadge = match ($r['source_label']) {
                            'Direct Source' => 'background:#ecfdf5;color:#047857;',
                            'VRM Source' => 'background:#eff6ff;color:#1d4ed8;',
                            default => 'background:#fff7ed;color:#c2410c;',
                        };
                    @endphp
                    <tr>
                        <td class="ps-4 text-muted">{{ $idx + 1 }}</td>
                        <td>
                            <a href="{{ route('goal.cases.show', $c) }}" class="fw-bold text-decoration-none" style="color:#059669;">{{ $c->case_no }}</a>
                        </td>
                        <td class="fw-semibold" style="color:#0f172a;">{{ $c->customer_name ?: '—' }}</td>
                        <td>{{ $c->orgUnit?->name ?: '—' }}</td>
                        <td><span class="badge rounded-pill" style="{{ $srcBadge }}font-weight:700;">{{ $r['source_label'] }}</span></td>
                        <td class="text-end fw-semibold">{{ $inr($r['payin_amt']) }}</td>
                        <td class="text-end text-muted">{{ $r['payout_paid'] > 0 ? $inr($r['payout_paid']) : '—' }}</td>
                        <td class="text-end fw-bold" style="color:#065f46;">{{ $inr($r['net_pool']) }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach($r['members'] as $m)
                                    <span class="badge rounded-pill border" style="background:#f8fafc;color:#334155;font-weight:600;">
                                        {{ $m['role'] }}: {{ $m['name'] }} ({{ $cleanPct($m['share_pct']) }}%)
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            @if($r['is_split_done'])
                                <span class="badge rounded-pill" style="background:#dcfce7;color:#065f46;font-weight:700;">Split Completed</span>
                            @else
                                <span class="badge rounded-pill" style="background:#fef3c7;color:#b45309;font-weight:700;">Pending Split</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <button type="button"
                                    class="btn btn-sm {{ $r['is_split_done'] ? 'btn-outline-secondary' : 'text-white' }} js-open-rev-split"
                                    @if(!$r['is_split_done']) style="background:#059669;border-color:#059669;border-radius:8px;font-weight:600;" @else style="border-radius:8px;font-weight:600;" @endif
                                    data-action="{{ route('goal.revenue-split.store', $it) }}"
                                    data-case="{{ $c->case_no }}"
                                    data-customer="{{ $c->customer_name }}"
                                    data-source="{{ $r['source_label'] }}"
                                    data-payin="{{ $r['payin_amt'] }}"
                                    data-payout="{{ $r['payout_paid'] }}"
                                    data-net="{{ $r['net_pool'] }}"
                                    data-done="{{ $r['is_split_done'] ? '1' : '0' }}"
                                    data-members='@json($r['members'])'>
                                <i class="bi bi-{{ $r['is_split_done'] ? 'eye' : 'pie-chart' }} me-1"></i>
                                {{ $r['is_split_done'] ? 'View Split' : 'Split Revenue' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center text-muted py-4">No completed cases found for revenue split.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Split Revenue Modal --}}
<div class="modal fade" id="modalRevSplit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:600px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <form method="POST" action="" id="formRevSplit">
                @csrf
                <div class="modal-header border-bottom px-4 py-3" style="background:#f8fafc;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:34px;height:34px;background:#dcfce7;color:#059669;font-size:1rem;">
                            <i class="bi bi-pie-chart-fill"></i>
                        </span>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold" style="font-size:1rem;color:#0f172a;">Split Net Revenue — <span id="rsCaseNo"></span></h5>
                            <div class="text-muted" style="font-size:.75rem;" id="rsSub"></div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="p-2 px-3 rounded-3 border" style="background:#f8fafc;">
                                <div class="small text-muted" style="font-size:.7rem;">Pay-in Amount</div>
                                <div class="fw-bold small" id="rsPayin">₹ 0.00</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 px-3 rounded-3 border" style="background:#fff7ed;border-color:#fed7aa !important;">
                                <div class="small text-muted" style="font-size:.7rem;">Connector Payout</div>
                                <div class="fw-bold small" style="color:#c2410c;" id="rsPayout">₹ 0.00</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 px-3 rounded-3 border" style="background:#f0fdf4;border-color:#bbf7d0 !important;">
                                <div class="small text-muted" style="font-size:.7rem;">Net Revenue Pool</div>
                                <div class="fw-bold small" style="color:#065f46;" id="rsNet">₹ 0.00</div>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded-3 overflow-hidden" style="border-color:#d1fae5 !important;">
                        <div class="px-3 py-2 small fw-semibold d-flex align-items-center justify-content-between" style="background:#ecfdf5;color:#065f46;border-bottom:1px solid #d1fae5;">
                            <span><i class="bi bi-people me-1"></i> Case Handlers (BM / Sales / VRM)</span>
                            <button type="button" id="rsBtnEqual" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:.74rem;border-radius:6px;">
                                <i class="bi bi-distribute-horizontal me-1"></i> Split Equally
                            </button>
                        </div>
                        <div class="p-3 bg-white d-flex flex-column gap-2" id="rsMembersList"></div>
                        <div class="px-3 py-2 bg-light border-top d-flex align-items-center justify-content-between flex-wrap gap-2 small">
                            <div>
                                <span class="text-muted">Total:</span> <strong id="rsTotalPct">0%</strong>
                                <span class="text-muted mx-2">·</span>
                                <span class="text-muted">Allocated:</span> <strong id="rsTotalAmt" style="color:#059669;">₹ 0.00</strong>
                                <span class="text-muted mx-2">·</span>
                                <span class="text-muted">Remaining:</span> <strong id="rsRemAmt" style="color:#b45309;">₹ 0.00</strong>
                            </div>
                            <span id="rsWarn" class="text-danger fw-semibold" style="display:none;font-size:.74rem;">Cannot exceed 100%</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3" style="background:#f8fafc;">
                    <button type="button" class="btn btn-outline-secondary px-3" style="border-radius:8px;font-weight:600;" data-bs-dismiss="modal">Close</button>
                    <button type="submit" id="rsBtnSave" class="btn px-4 text-white" style="background:#059669;border-color:#059669;border-radius:8px;font-weight:600;">
                        <i class="bi bi-check2-circle me-1"></i> Save &amp; Update Targets
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalRevSplit');
    const form = document.getElementById('formRevSplit');
    const listEl = document.getElementById('rsMembersList');
    const eqBtn = document.getElementById('rsBtnEqual');
    const saveBtn = document.getElementById('rsBtnSave');
    let currentNet = 0;
    let isDone = false;

    const fmtInr = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function recalc() {
        const inputs = listEl.querySelectorAll('.js-rs-pct');
        let sumPct = 0, sumAmt = 0;
        inputs.forEach(function (inp) {
            let v = String(inp.value || '').replace(/[^0-9.]/g, '');
            const parts = v.split('.');
            if (parts.length > 2) v = parts[0] + '.' + parts.slice(1).join('');
            if (parts.length === 2 && parts[1].length > 2) v = parts[0] + '.' + parts[1].slice(0, 2);
            if (inp.value !== v) inp.value = v;
            const p = parseFloat(v) || 0;
            const amt = +(currentNet * p / 100).toFixed(2);
            sumPct += p;
            sumAmt += amt;
            const out = listEl.querySelector('.js-rs-amt[data-uid="' + inp.dataset.uid + '"]');
            if (out) out.textContent = fmtInr(amt);
        });
        sumPct = +sumPct.toFixed(2);
        const rem = Math.max(0, +(currentNet - sumAmt).toFixed(2));
        document.getElementById('rsTotalPct').textContent = sumPct + '%';
        document.getElementById('rsTotalAmt').textContent = fmtInr(sumAmt);
        document.getElementById('rsRemAmt').textContent = fmtInr(rem);
        document.getElementById('rsWarn').style.display = sumPct > 100 ? '' : 'none';
        if (saveBtn) saveBtn.disabled = isDone || sumPct > 100 || sumPct <= 0;
    }

    document.querySelectorAll('.js-open-rev-split').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.dataset.action;
            currentNet = parseFloat(btn.dataset.net || '0') || 0;
            isDone = btn.dataset.done === '1';
            document.getElementById('rsCaseNo').textContent = btn.dataset.case || '';
            document.getElementById('rsSub').textContent = (btn.dataset.customer || '') + ' · ' + (btn.dataset.source || '');
            document.getElementById('rsPayin').textContent = fmtInr(btn.dataset.payin);
            document.getElementById('rsPayout').textContent = fmtInr(btn.dataset.payout);
            document.getElementById('rsNet').textContent = fmtInr(currentNet);

            const members = JSON.parse(btn.dataset.members || '[]');
            listEl.innerHTML = '';
            if (!members.length) {
                listEl.innerHTML = '<div class="text-muted small">No eligible BM / Sales / VRM handlers found on this case.</div>';
            } else {
                members.forEach(function (m) {
                    const row = document.createElement('div');
                    row.className = 'd-flex align-items-center justify-content-between gap-2 py-1 border-bottom';
                    row.innerHTML = '<div class="d-flex align-items-center gap-2 small">'
                        + '<span class="badge rounded-pill" style="background:#f1f5f9;color:#334155;font-weight:700;">' + m.role + '</span>'
                        + '<strong style="color:#0f172a;">' + m.name + '</strong>'
                        + '</div>'
                        + '<div class="d-flex align-items-center gap-2">'
                        + '<div class="input-group input-group-sm" style="width:118px;">'
                        + '<input type="text" inputmode="decimal" autocomplete="off" name="member_shares[' + m.user_id + ']" class="form-control js-rs-pct" data-uid="' + m.user_id + '" value="' + (m.share_pct ?? 0) + '" ' + (isDone ? 'readonly style="background:#f8fafc;"' : '') + '>'
                        + '<span class="input-group-text bg-light text-muted fw-semibold">%</span>'
                        + '</div>'
                        + '<span class="small fw-bold js-rs-amt" data-uid="' + m.user_id + '" style="min-width:105px;text-align:right;color:#059669;">' + fmtInr(m.amount) + '</span>'
                        + '</div>';
                    listEl.appendChild(row);
                });
                listEl.querySelectorAll('.js-rs-pct').forEach(function (inp) {
                    inp.addEventListener('input', recalc);
                });
            }
            if (eqBtn) eqBtn.style.display = isDone ? 'none' : '';
            if (saveBtn) saveBtn.style.display = isDone ? 'none' : '';
            recalc();
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });

    if (eqBtn) {
        eqBtn.addEventListener('click', function () {
            const inputs = listEl.querySelectorAll('.js-rs-pct');
            const n = inputs.length;
            if (!n) return;
            const each = Math.floor((100 / n) * 100) / 100;
            let run = 0;
            inputs.forEach(function (inp, idx) {
                const val = idx === n - 1 ? +(100 - run).toFixed(2) : each;
                run = +(run + val).toFixed(2);
                inp.value = String(val).replace(/\.00$/, '');
            });
            recalc();
        });
    }
});
</script>
@endsection
