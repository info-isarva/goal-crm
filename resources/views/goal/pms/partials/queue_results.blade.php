@php
    $tab = $filters['tab'] ?? 'all';
    $fmtPill = $fmtPill ?? function (?string $status) {
        $s = (string) $status;
        return match (true) {
            in_array($s, ['Verified', 'Completed'], true) => 'ok',
            in_array($s, ['Pending Verification', 'Pending', 'In Progress', 'On Hold', 'Due', 'Scheduled', 'Awaiting Bank Reply'], true) => 'warn',
            in_array($s, ['Rejected', 'Overdue', 'Closed', 'Cancelled'], true) => 'bad',
            in_array($s, ['Follow-up Due'], true) => 'info',
            default => 'info',
        };
    };
    $inr = $inr ?? fn ($n) => '₹ '.number_format((float) $n, 0);
    $qs = $qs ?? fn (array $extra = []) => array_filter(array_merge(request()->except(['page', 'partial']), $extra), fn ($v) => $v !== null && $v !== '');
    $dateFromLabel = !empty($filters['date_from']) ? \Carbon\Carbon::parse($filters['date_from'])->format('d M Y') : '';
    $dateToLabel = !empty($filters['date_to']) ? \Carbon\Carbon::parse($filters['date_to'])->format('d M Y') : '';
    $dateRangeLabel = ($dateFromLabel && $dateToLabel)
        ? ($dateFromLabel.' – '.$dateToLabel)
        : ($dateFromLabel ?: $dateToLabel);
    $hasActiveFilters = filled($filters['q'] ?? null)
        || filled($filters['branch_id'] ?? null)
        || filled($filters['assigned_to'] ?? null)
        || filled($filters['date_from'] ?? null)
        || filled($filters['date_to'] ?? null)
        || filled($filters['verification_status'] ?? null)
        || filled($filters['followup_status'] ?? null);
@endphp
<div class="pms-layout" id="pmsLayout" data-tab="{{ $tab }}">
    <div class="pms-main">
        <div class="pms-kpi-row">
            <a class="pms-kpi tone-blue {{ $tab === 'pending' ? 'is-active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'pending'])) }}" data-pms-nav data-tab="pending">
                <span class="pms-kpi-ico"><i class="bi bi-layers"></i></span>
                <div class="pms-kpi-body">
                    <p class="pms-kpi-label"><span class="full">Pending Verification</span><span class="short">Pending</span></p>
                    <p class="pms-kpi-value">{{ number_format($kpis['pending'] ?? 0) }}</p>
                </div>
            </a>
            <a class="pms-kpi tone-amber {{ $tab === 'awaiting_bank' ? 'is-active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'awaiting_bank'])) }}" data-pms-nav data-tab="awaiting_bank">
                <span class="pms-kpi-ico"><i class="bi bi-hourglass-split"></i></span>
                <div class="pms-kpi-body">
                    <p class="pms-kpi-label"><span class="full">Awaiting Bank Reply</span><span class="short">Awaiting</span></p>
                    <p class="pms-kpi-value">{{ number_format($kpis['awaiting_bank'] ?? 0) }}</p>
                </div>
            </a>
            <a class="pms-kpi tone-green {{ $tab === 'verified' ? 'is-active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'verified'])) }}" data-pms-nav data-tab="verified">
                <span class="pms-kpi-ico"><i class="bi bi-shield-check"></i></span>
                <div class="pms-kpi-body">
                    <p class="pms-kpi-label"><span class="full">Verified This Month</span><span class="short">Verified</span></p>
                    <p class="pms-kpi-value">{{ number_format($kpis['verified_month'] ?? 0) }}</p>
                </div>
            </a>
            <a class="pms-kpi tone-red {{ $tab === 'rejected' ? 'is-active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'rejected'])) }}" data-pms-nav data-tab="rejected">
                <span class="pms-kpi-ico"><i class="bi bi-x-octagon"></i></span>
                <div class="pms-kpi-body">
                    <p class="pms-kpi-label"><span class="full">Rejected</span><span class="short">Rejected</span></p>
                    <p class="pms-kpi-value">{{ number_format($kpis['rejected'] ?? 0) }}</p>
                </div>
            </a>
        </div>

        <div class="pms-tabs" role="tablist" aria-label="Queue tabs">
            <a class="pms-tab {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'all'])) }}" data-pms-nav data-tab="all">
                <i class="bi bi-folder2-open"></i>
                <span class="full">All Queue</span><span class="short">All</span>
                <span class="cnt">({{ $tabCounts['all'] ?? 0 }})</span>
            </a>
            <a class="pms-tab tab-pending {{ $tab === 'pending' ? 'active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'pending'])) }}" data-pms-nav data-tab="pending">
                <i class="bi bi-layers"></i>
                <span class="full">Pending Verification</span><span class="short">Pending</span>
                <span class="cnt">({{ $tabCounts['pending'] ?? 0 }})</span>
            </a>
            <a class="pms-tab {{ $tab === 'awaiting_bank' ? 'active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'awaiting_bank'])) }}" data-pms-nav data-tab="awaiting_bank">
                <i class="bi bi-hourglass-split"></i>
                <span class="full">Awaiting Bank</span><span class="short">Awaiting</span>
                <span class="cnt">({{ $tabCounts['awaiting_bank'] ?? 0 }})</span>
            </a>
            <a class="pms-tab tab-verified {{ $tab === 'verified' ? 'active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'verified'])) }}" data-pms-nav data-tab="verified">
                <i class="bi bi-check-circle"></i>
                <span class="full">Verified</span><span class="short">Verified</span>
                <span class="cnt">({{ $tabCounts['verified'] ?? 0 }})</span>
            </a>
            <a class="pms-tab {{ $tab === 'rejected' ? 'active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'rejected'])) }}" data-pms-nav data-tab="rejected">
                <i class="bi bi-x-octagon"></i>
                <span class="full">Rejected</span><span class="short">Rejected</span>
                <span class="cnt">({{ $tabCounts['rejected'] ?? 0 }})</span>
            </a>
            <a class="pms-tab tab-due {{ $tab === 'followups_due' ? 'active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'followups_due'])) }}" data-pms-nav data-tab="followups_due">
                <i class="bi bi-calendar3"></i>
                <span class="full">Follow-ups Due</span><span class="short">Due</span>
                <span class="cnt">({{ $tabCounts['followups_due'] ?? 0 }})</span>
            </a>
            <a class="pms-tab tab-overdue {{ $tab === 'overdue' ? 'active' : '' }}" href="{{ route('goal.pms.index', $qs(['tab' => 'overdue'])) }}" data-pms-nav data-tab="overdue">
                <i class="bi bi-exclamation-triangle"></i>
                <span class="full">Overdue</span><span class="short">Overdue</span>
                <span class="cnt">({{ $tabCounts['overdue'] ?? 0 }})</span>
            </a>
        </div>

        <form method="GET" action="{{ route('goal.pms.index') }}" class="pms-filters {{ $hasActiveFilters ? '' : 'is-collapsed' }}" id="pmsFilters">
            <input type="hidden" name="tab" id="pmsTabInput" value="{{ $tab }}">
            <button type="button" class="pms-filters-toggle" id="pmsFiltersToggle" aria-expanded="{{ $hasActiveFilters ? 'true' : 'false' }}">
                <span class="ttl"><i class="bi bi-funnel"></i> Filters</span>
                <span class="meta">{{ $hasActiveFilters ? 'Filters applied' : 'Search & refine' }}</span>
                <i class="bi bi-chevron-down chev"></i>
            </button>
            <div class="pms-filters-body">
            <div class="pms-filters-row top">
                <div class="pms-field">
                    <label for="pms-q">Search</label>
                    <div class="pms-search">
                        <i class="bi bi-search"></i>
                        <input id="pms-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Search by Case Reference / Customer Name...">
                    </div>
                </div>
                <div class="pms-field">
                    <label for="pms-branch">Branch</label>
                    <select id="pms-branch" name="branch_id" class="form-select">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string)($filters['branch_id'] ?? '') === (string)$b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pms-field">
                    <label for="pms-assignee">Assigned PMS User</label>
                    <select id="pms-assignee" name="assigned_to" class="form-select">
                        <option value="">All Users</option>
                        @foreach($pmsUsers as $u)
                            <option value="{{ $u->id }}" @selected((string)($filters['assigned_to'] ?? '') === (string)$u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pms-field">
                    <label for="pmsDateRange">Disbursement Date Range</label>
                    <input type="hidden" name="date_from" id="pmsDateFrom" value="{{ $filters['date_from'] ?? '' }}">
                    <input type="hidden" name="date_to" id="pmsDateTo" value="{{ $filters['date_to'] ?? '' }}">
                    <div class="pms-date-wrap">
                        <i class="bi bi-calendar3"></i>
                        <input type="text" id="pmsDateRange" class="form-control" placeholder="Select date range" value="{{ $dateRangeLabel }}" readonly>
                    </div>
                </div>
            </div>
            <div class="pms-filters-row bottom">
                <div class="pms-field">
                    <label for="pms-vstatus">Verification Status</label>
                    <select id="pms-vstatus" name="verification_status" class="form-select">
                        <option value="">All Status</option>
                        @foreach(['Pending Verification','In Progress','Awaiting Bank Reply','Verified','Rejected','On Hold','Follow-up Due','Closed'] as $st)
                            <option value="{{ $st }}" @selected(($filters['verification_status'] ?? '') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pms-field">
                    <label for="pms-fstatus">Follow-up Status</label>
                    <select id="pms-fstatus" name="followup_status" class="form-select">
                        <option value="">All Status</option>
                        @foreach(['Scheduled','Due','In Progress','Completed','Overdue','Cancelled'] as $st)
                            <option value="{{ $st }}" @selected(($filters['followup_status'] ?? '') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pms-field pms-field-spacer" aria-hidden="true"></div>
                <div class="pms-filter-actions">
                    <button type="submit" class="pd-btn" id="pmsApplyBtn"><i class="bi bi-funnel"></i> Apply</button>
                    <a href="{{ route('goal.pms.index', ['tab' => $tab]) }}" class="pd-btn-ghost" id="pmsResetBtn"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                </div>
            </div>
            </div>
        </form>

        <div class="pd-card pms-qcard">
            <div class="pd-card-head">
                <div class="pms-qhead">
                    <span class="pms-qico"><i class="bi bi-layers"></i></span>
                    <div>
                        <h5 class="pms-qtitle">PMS Verification Queue</h5>
                        <p class="pms-qsub">Cases created automatically after verified disbursement (PD-01).</p>
                    </div>
                </div>
                <span class="pms-qbadge">Total Records: {{ number_format($items->total()) }}</span>
            </div>
            <div class="pd-table-wrap">
                <table class="pd-table pms-qtable">
                    <thead>
                        <tr>
                            <th class="col-num" scope="col">#</th>
                            <th scope="col">Case Reference</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Product</th>
                            <th scope="col">Branch</th>
                            <th scope="col">Bank Login ID</th>
                            <th scope="col">Disbursement Date</th>
                            <th class="col-amt" scope="col">Disbursed Amount</th>
                            <th class="col-status" scope="col">PMS Status</th>
                            <th scope="col">Next Follow-up</th>
                            <th scope="col">Assigned To</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($items as $i => $item)
                        @php
                            $case = $item->loanCase;
                            $disb = $item->disbursement;
                            $nextFu = $item->followups->first();
                            $bankLoginId = $case?->bankApplications
                                ?->sortByDesc('id')
                                ->first(fn ($ba) => filled($ba->application_ref))
                                ?->application_ref;
                        @endphp
                        <tr>
                            <td class="col-num" data-label="#">{{ $items->firstItem() + $i }}</td>
                            <td data-label="Case Reference">
                                <a class="pd-case" href="{{ route('goal.pms.show', $item) }}">{{ $case?->case_no ?: '—' }}</a>
                            </td>
                            <td data-label="Customer"><div class="pd-cust">{{ $case?->customer_name ?: '—' }}</div></td>
                            <td data-label="Product">{{ $case?->product ?: '—' }}</td>
                            <td data-label="Branch">{{ $case?->orgUnit?->name ?: '—' }}</td>
                            <td data-label="Bank Login ID">{{ $bankLoginId ?: '—' }}</td>
                            <td data-label="Disbursement Date">{{ optional($disb?->disbursed_on)->format('d M Y') ?: '—' }}</td>
                            <td class="col-amt" data-label="Disbursed Amount"><span class="pms-amt">{{ $disb ? $inr($disb->amount) : '—' }}</span></td>
                            <td class="col-status" data-label="PMS Status">
                                <div class="pms-status-stack">
                                    <span class="pd-pill {{ $fmtPill($item->statusLabel()) }}">{{ $item->statusLabel() }}</span>
                                    @if($item->wasResubmitted())
                                        <span class="pd-pill resub" title="Resubmitted on {{ optional($item->resubmitted_at)->format('d M Y, h:i A') }}">
                                            <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Resubmitted
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Next Follow-up">
                                @if($nextFu)
                                    {{ $nextFu->scheduled_date?->format('d M Y') }}
                                @elseif($item->follow_up_at)
                                    {{ $item->follow_up_at->format('d M Y') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td data-label="Assigned To">{{ $item->assignee?->name ?: '—' }}</td>
                            <td class="pd-col-actions" data-label="Actions">
                                <div class="pms-qacts">
                                    <a href="{{ route('goal.pms.show', $item) }}" class="pms-abtn view" title="View">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    @if($item->canMailBanker() && ! $item->hasBankMailBeenSent())
                                        <a href="{{ route('goal.pms.show', $item) }}#mail-bank" class="pms-abtn verify" title="{{ $item->wasResubmitted() ? 'Re-mail banker after resubmit' : 'Send to banker' }}">
                                            <i class="bi bi-send"></i> {{ $item->wasResubmitted() ? 'Re-mail' : 'Mail' }}
                                        </a>
                                    @elseif($item->canCompleteVerification())
                                        <a href="{{ route('goal.pms.show', $item) }}#verify" class="pms-abtn verify" title="Record bank reply">
                                            <i class="bi bi-check2"></i> Reply
                                        </a>
                                    @endif
                                    <div class="dropdown">
                                        <button class="pms-abtn more" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="{{ route('goal.pms.show', $item) }}#activity">Activity history</a></li>
                                            <li><a class="dropdown-item" href="{{ route('goal.pms.show', $item) }}#followups">Follow-ups</a></li>
                                            @if($case)
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item" href="{{ route('goal.cases.show', $case) }}">Open loan case</a></li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="pd-col-empty">
                                <div class="pd-empty">
                                    <i class="bi bi-inbox"></i>
                                    No PMS items match. Verified disbursements create queue entries via PD-01.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pms-qfoot">
                <div>
                    @if($items->total())
                        Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ number_format($items->total()) }} entries
                    @else
                        No entries
                    @endif
                </div>
                <div class="pms-pager">{{ $items->links() }}</div>
            </div>
        </div>
    </div>
</div>
