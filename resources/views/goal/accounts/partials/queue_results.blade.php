@php
    $tab = $filters['tab'] ?? 'all';
    $fmtPill = function (?string $status) {
        $s = (string) $status;
        return match (true) {
            in_array($s, ['Paid', 'Payout Completed', 'Completed (No Payout)', 'Matched', 'Approved', 'Verified'], true) => 'ok',
            in_array($s, ['Eligible', 'Payout Eligible'], true) => 'eligible',
            in_array($s, ['Processing', 'Payout Processing', 'BM Payout Requested'], true) => 'processing',
            in_array($s, ['Report Pending', 'Bank Invoice Pending', 'Company Invoice Pending'], true) => 'report',
            in_array($s, ['On Hold', 'Pending', 'Pay-in Pending', 'Pay-in Partial', 'Awaiting Report', 'Report Entered', 'Partial', 'Awaiting BM', 'Awaiting BM Request', 'BM Requested'], true) => 'warn',
            in_array($s, ['Exception', 'Rejected'], true) => 'bad',
            default => 'info',
        };
    };
    $displayPayoutStatus = function ($item, $payout) {
        $st = (string) ($payout?->status ?: '');
        if ($st === 'Exception') {
            return 'Exception';
        }
        if ($st === 'Paid') {
            return 'Payout Completed';
        }
        if (! $item->bankInvoiceReceived()) {
            return 'Bank Invoice Pending';
        }
        if (! $item->companyInvoiceSent()) {
            return 'Company Invoice Pending';
        }
        if ($item->payin_status !== 'Completed') {
            return $item->payin_status === 'Partial' ? 'Pay-in Partial' : 'Pay-in Pending';
        }
        $srcRaw = strtolower(trim((string) (
            data_get($item->loanCase?->customer_details, 'case_source')
            ?: data_get($item->loanCase?->customer_details, 'lead_source')
            ?: $item->loanCase?->lead?->source
            ?: ''
        )));
        if (str_contains($srcRaw, 'direct')) {
            return 'Completed (No Payout)';
        }
        if ($st === 'Processing') {
            return 'Payout Processing';
        }
        if ($item->payout_request_status === 'Released' || $st === 'Eligible') {
            return 'Payout Eligible';
        }
        if ($item->payout_request_status === 'Requested') {
            return 'BM Payout Requested';
        }

        return 'Awaiting BM Request';
    };
    $qs = fn (array $extra = []) => array_filter(array_merge(request()->except(['page', 'partial']), $extra), fn ($v) => $v !== null && $v !== '');
    $total = max(1, (int) ($kpis['total'] ?? 0));
    $pct = fn ($n) => number_format(((int) $n / $total) * 100, 1).'%';
    $dateFromLabel = !empty($filters['date_from']) ? \Carbon\Carbon::parse($filters['date_from'])->format('d M Y') : '';
    $dateToLabel = !empty($filters['date_to']) ? \Carbon\Carbon::parse($filters['date_to'])->format('d M Y') : '';
    $dateRangeLabel = ($dateFromLabel && $dateToLabel) ? ($dateFromLabel.' – '.$dateToLabel) : ($dateFromLabel ?: $dateToLabel);
    $showingLabel = $items->total()
        ? ('Showing '.$items->firstItem().' to '.$items->lastItem().' of '.number_format($items->total()).' records')
        : 'Showing 0 records';
@endphp
<div class="acc-layout" id="accLayout" data-tab="{{ $tab }}">
    <div class="acc-main">
        <div class="acc-flow" aria-label="Accounts workflow">
            <div class="acc-step tone-green">
                <span class="acc-step-ico"><i class="bi bi-check-lg"></i></span>
                <div>
                    <p class="acc-step-label"><span class="full">Verified Disbursement</span><span class="short">Verified</span></p>
                    <p class="acc-step-sub">PD-01</p>
                </div>
            </div>
            <span class="acc-flow-arr"><i class="bi bi-arrow-right"></i></span>
            <div class="acc-step tone-blue">
                <span class="acc-step-ico"><i class="bi bi-layers"></i></span>
                <div>
                    <p class="acc-step-label"><span class="full">Accounts Queue Created</span><span class="short">Queue Created</span></p>
                    <p class="acc-step-sub"><span class="full">After PMS verified</span><span class="short">After PMS</span></p>
                </div>
            </div>
            <span class="acc-flow-arr"><i class="bi bi-arrow-right"></i></span>
            <div class="acc-step tone-teal">
                <span class="acc-step-ico"><i class="bi bi-file-earmark-text"></i></span>
                <div>
                    <p class="acc-step-label"><span class="full">Report Number Captured</span><span class="short">Report Captured</span></p>
                </div>
            </div>
            <span class="acc-flow-arr"><i class="bi bi-arrow-right"></i></span>
            <div class="acc-step tone-emerald">
                <span class="acc-step-ico"><i class="bi bi-shield-check"></i></span>
                <div>
                    <p class="acc-step-label"><span class="full">Confirmations Complete</span><span class="short">Confirmed</span></p>
                </div>
            </div>
            <span class="acc-flow-arr"><i class="bi bi-arrow-right"></i></span>
            <div class="acc-step tone-mint">
                <span class="acc-step-ico"><i class="bi bi-currency-rupee"></i></span>
                <div>
                    <p class="acc-step-label"><span class="full">Payout Eligible</span><span class="short">Eligible</span></p>
                </div>
            </div>
        </div>

        <div class="acc-hold-banner" role="status">
            <i class="bi bi-exclamation-circle-fill"></i>
            <div>Payout remains On Hold until required confirmations and report processing are complete.</div>
        </div>

        <div class="acc-kpi-row">
            <a class="acc-kpi tone-red {{ $tab === 'on_hold' ? 'is-active' : '' }}" href="{{ route('goal.accounts.index', $qs(['tab' => 'on_hold'])) }}" data-acc-nav data-tab="on_hold">
                <span class="acc-kpi-ico"><i class="bi bi-lock"></i></span>
                <div class="acc-kpi-body">
                    <p class="acc-kpi-label"><span class="full">Payout On Hold</span><span class="short">On Hold</span></p>
                    <p class="acc-kpi-value">{{ number_format($kpis['on_hold'] ?? 0) }}</p>
                    <p class="acc-kpi-pct">Cases ({{ $pct($kpis['on_hold'] ?? 0) }})</p>
                </div>
            </a>
            <a class="acc-kpi tone-blue {{ $tab === 'report_pending' ? 'is-active' : '' }}" href="{{ route('goal.accounts.index', $qs(['tab' => 'report_pending'])) }}" data-acc-nav data-tab="report_pending">
                <span class="acc-kpi-ico"><i class="bi bi-file-earmark-text"></i></span>
                <div class="acc-kpi-body">
                    <p class="acc-kpi-label"><span class="full">Report Number Pending</span><span class="short">Report Pending</span></p>
                    <p class="acc-kpi-value">{{ number_format($kpis['report_pending'] ?? 0) }}</p>
                    <p class="acc-kpi-pct">Cases ({{ $pct($kpis['report_pending'] ?? 0) }})</p>
                </div>
            </a>
            <a class="acc-kpi tone-green {{ $tab === 'eligible' ? 'is-active' : '' }}" href="{{ route('goal.accounts.index', $qs(['tab' => 'eligible'])) }}" data-acc-nav data-tab="eligible">
                <span class="acc-kpi-ico"><i class="bi bi-shield-check"></i></span>
                <div class="acc-kpi-body">
                    <p class="acc-kpi-label"><span class="full">Payout Eligible</span><span class="short">Eligible</span></p>
                    <p class="acc-kpi-value">{{ number_format($kpis['eligible'] ?? 0) }}</p>
                    <p class="acc-kpi-pct">Cases ({{ $pct($kpis['eligible'] ?? 0) }})</p>
                </div>
            </a>
            <a class="acc-kpi tone-purple {{ $tab === 'processing' ? 'is-active' : '' }}" href="{{ route('goal.accounts.index', $qs(['tab' => 'processing'])) }}" data-acc-nav data-tab="processing">
                <span class="acc-kpi-ico"><i class="bi bi-layers"></i></span>
                <div class="acc-kpi-body">
                    <p class="acc-kpi-label"><span class="full">Processing / Outstanding</span><span class="short">Outstanding</span></p>
                    <p class="acc-kpi-value">{{ number_format($kpis['processing'] ?? 0) }}</p>
                    <p class="acc-kpi-pct">Cases ({{ $pct($kpis['processing'] ?? 0) }})</p>
                </div>
            </a>
        </div>

        <div class="acc-tabs" role="tablist">
            @foreach([
                'all' => ['All Accounts', 'All', 'bi-folder2-open'],
                'on_hold' => ['On Hold', 'On Hold', 'bi-lock'],
                'report_pending' => ['Report Pending', 'Report', 'bi-file-earmark'],
                'eligible' => ['Eligible', 'Eligible', 'bi-shield-check'],
                'processing' => ['Processing', 'Process', 'bi-layers'],
                'paid' => ['Paid', 'Paid', 'bi-currency-rupee'],
                'exception' => ['Exception', 'Exception', 'bi-exclamation-triangle'],
            ] as $key => [$label, $short, $icon])
                <a class="acc-tab {{ $tab === $key ? 'active' : '' }}" href="{{ route('goal.accounts.index', $qs(['tab' => $key])) }}" data-acc-nav data-tab="{{ $key }}">
                    <i class="bi {{ $icon }}"></i>
                    <span class="full">{{ $label }}</span><span class="short">{{ $short }}</span>
                    <span class="cnt">({{ $tabCounts[$key] ?? 0 }})</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('goal.accounts.index') }}" class="acc-filters" id="accFilters">
            <input type="hidden" name="tab" id="accTabInput" value="{{ $tab }}">
            <div class="acc-filters-row top">
                <div>
                    <label for="acc-q">Search</label>
                    <div class="acc-search">
                        <i class="bi bi-search"></i>
                        <input id="acc-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Case / Customer / Report Number">
                    </div>
                </div>
                <div>
                    <label for="acc-branch">Branch</label>
                    <select id="acc-branch" name="branch_id" class="form-select">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string)($filters['branch_id'] ?? '') === (string)$b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="acc-lender">Lender / Bank</label>
                    <select id="acc-lender" name="lender" class="form-select">
                        <option value="">All Lenders</option>
                        @foreach($lenders as $lender)
                            <option value="{{ $lender }}" @selected(($filters['lender'] ?? '') === $lender)>{{ $lender }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="accDateRange">Disbursement Date Range</label>
                    <input type="hidden" name="date_from" id="accDateFrom" value="{{ $filters['date_from'] ?? '' }}">
                    <input type="hidden" name="date_to" id="accDateTo" value="{{ $filters['date_to'] ?? '' }}">
                    <div class="acc-date-wrap">
                        <i class="bi bi-calendar3"></i>
                        <input type="text" id="accDateRange" class="form-control" placeholder="Select date range" value="{{ $dateRangeLabel }}" readonly>
                    </div>
                </div>
            </div>
            <div class="acc-filters-row bottom">
                <div>
                    <label for="acc-pstatus">Payout Status</label>
                    <select id="acc-pstatus" name="payout_status" class="form-select">
                        <option value="">All Status</option>
                        @foreach(['On Hold','Eligible','Processing','Paid','Exception'] as $st)
                            <option value="{{ $st }}" @selected(($filters['payout_status'] ?? '') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="acc-rstatus">Reconciliation Status</label>
                    <select id="acc-rstatus" name="reconciliation_status" class="form-select">
                        <option value="">All Status</option>
                        @foreach(['Pending','Partial','Matched','Exception','Approved'] as $st)
                            <option value="{{ $st }}" @selected(($filters['reconciliation_status'] ?? '') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="acc-filter-actions">
                    <button type="submit" class="pd-btn" id="accApplyBtn"><i class="bi bi-funnel"></i> Apply</button>
                    <a href="{{ route('goal.accounts.index', ['tab' => $tab]) }}" class="pd-btn-ghost" id="accResetBtn"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                </div>
            </div>
        </form>

        <div class="pd-card acc-qcard">
            <div class="pd-card-head">
                <div class="acc-qhead">
                    <span class="acc-qico"><i class="bi bi-table"></i></span>
                    <div>
                        <h5 class="acc-qtitle">
                            Accounts Queue – Case List
                            <span class="acc-qcount">({{ $showingLabel }})</span>
                        </h5>
                    </div>
                </div>
                <div class="dropdown acc-col-dd">
                    <button class="acc-col-btn dropdown-toggle" type="button" id="accColBtn"
                            data-bs-toggle="dropdown" data-bs-auto-close="outside"
                            aria-expanded="false" aria-controls="accColMenu">
                        <i class="bi bi-layout-three-columns"></i> Columns
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end acc-col-menu" id="accColMenu">
                        @foreach([
                            'case' => 'Case Reference',
                            'customer' => 'Customer',
                            'branch' => 'Branch',
                            'lender' => 'Lender',
                            'disb_date' => 'Disbursement Date',
                            'report' => 'Report Number',
                            'expected' => 'Expected Payout',
                            'received' => 'Received',
                            'outstanding' => 'Outstanding',
                            'status' => 'Accounts Status',
                        ] as $colKey => $colLabel)
                            <li>
                                <label class="acc-col-item" for="acc-col-{{ $colKey }}">
                                    <input type="checkbox" id="acc-col-{{ $colKey }}" class="form-check-input acc-col-toggle" data-col="{{ $colKey }}" checked>
                                    <span>{{ $colLabel }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="pd-table-wrap">
                <table class="pd-table acc-qtable align-middle" id="accQueueTable">
                    <thead>
                        <tr>
                            <th class="acc-col-num">#</th>
                            <th data-col="case">Case Reference</th>
                            <th data-col="customer">Customer</th>
                            <th data-col="branch">Branch</th>
                            <th data-col="lender">Lender</th>
                            <th data-col="disb_date">Disbursement Date</th>
                            <th data-col="report">Report Number</th>
                            <th data-col="expected" class="text-end">Expected Payout (₹)</th>
                            <th data-col="received" class="text-end">Received (₹)</th>
                            <th data-col="outstanding" class="text-end">Outstanding (₹)</th>
                            <th data-col="status">Accounts Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($items as $item)
                        @php
                            $case = $item->loanCase;
                            $disb = $item->disbursement;
                            $payout = $item->payout;
                            $srcRawRow = strtolower(trim((string) (
                                data_get($case?->customer_details, 'case_source')
                                ?: data_get($case?->customer_details, 'lead_source')
                                ?: $case?->lead?->source
                                ?: ''
                            )));
                            $isDirectRow = str_contains($srcRawRow, 'direct');
                            $expected = $isDirectRow ? 0.0 : (float) ($payout?->expected_amount ?? 0);
                            $received = $isDirectRow ? 0.0 : (float) ($payout?->received_amount ?? 0);
                            $adj = $isDirectRow ? 0.0 : (float) ($payout?->adjustments?->sum('amount') ?? 0);
                            $outstanding = max(0, $expected - $received - $adj);
                            $rowStatus = $displayPayoutStatus($item, $payout);
                            $rowNo = ($items->firstItem() ?? 1) + $loop->index;
                        @endphp
                        <tr>
                            <td class="acc-col-num" data-label="#">{{ $rowNo }}</td>
                            <td data-col="case" data-label="Case Reference">
                                <a class="pd-case" href="{{ route('goal.accounts.show', $item) }}" title="Open case processing">{{ $case?->case_no ?: '—' }}</a>
                            </td>
                            <td data-col="customer" data-label="Customer">{{ $case?->customer_name ?: '—' }}</td>
                            <td data-col="branch" data-label="Branch">{{ $case?->orgUnit?->name ?: '—' }}</td>
                            <td data-col="lender" data-label="Lender">{{ $case?->lender_name ?: '—' }}</td>
                            <td data-col="disb_date" data-label="Disbursement Date">{{ optional($disb?->disbursed_on)->format('d M Y') ?: '—' }}</td>
                            <td data-col="report" data-label="Report Number">{{ $item->report_number ?: '—' }}</td>
                            <td data-col="expected" data-label="Expected Payout" class="text-end"><span class="acc-amt">{{ number_format($expected, 0) }}</span></td>
                            <td data-col="received" data-label="Received" class="text-end"><span class="acc-amt">{{ number_format($received, 0) }}</span></td>
                            <td data-col="outstanding" data-label="Outstanding" class="text-end"><span class="acc-amt">{{ number_format($outstanding, 0) }}</span></td>
                            <td data-col="status" data-label="Accounts Status"><span class="acc-status {{ $fmtPill($rowStatus) }}">{{ $rowStatus }}</span></td>
                            <td class="pd-col-actions" data-label="Actions">
                                <div class="acc-qacts">
                                    <a href="{{ route('goal.accounts.show', $item) }}" class="acc-abtn process"><i class="bi bi-box-arrow-in-right"></i> Process</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="pd-col-empty">
                                <div class="pd-empty"><i class="bi bi-inbox"></i> No accounts items match. Verified disbursements create queue entries via PD-01.</div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="acc-qfoot">
                <div>{{ $showingLabel }}</div>
                <div class="acc-pager">{{ $items->links() }}</div>
            </div>
        </div>
    </div>
</div>
