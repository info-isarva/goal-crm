@php
    $f = $dash['filters'] ?? [];
    $section = $f['section'] ?? 'overview';
    $targetTab = $f['target_tab'] ?? 'employee';
    $isPmsAnalytics = ($dash['view_mode'] ?? '') === 'pms' || ($dash['role_key'] ?? '') === 'pms';
    $isAccountsAnalytics = ($dash['view_mode'] ?? '') === 'accounts' || ($dash['role_key'] ?? '') === 'accounts';
    $show = function (array $for) use ($section) {
        return $section === 'overview' || in_array($section, $for, true);
    };
    $kpiTone = [
        'blue' => 't-blue', 'teal' => 't-teal', 'amber' => 't-amber',
        'green' => 't-green', 'purple' => 't-purple', 'red' => 't-red',
    ];
    $showFunnel = $isPmsAnalytics
        ? $show(['verification'])
        : ($isAccountsAnalytics ? true : $show(['leads', 'processing']));
    $showTrend = $isPmsAnalytics
        ? $show(['verification'])
        : ($isAccountsAnalytics ? true : $show(['leads', 'disbursement', 'revenue']));
    $showBranch = $isPmsAnalytics
        ? $show(['verification'])
        : ($isAccountsAnalytics ? true : $show(['disbursement', 'performance']));
    $showTargets = ! $isPmsAnalytics && ! $isAccountsAnalytics && $show(['performance']);
    $showStatus = $isPmsAnalytics
        ? $show(['verification'])
        : ($isAccountsAnalytics ? true : $show(['processing']));
    $showAlerts = $isPmsAnalytics
        ? $show(['verification'])
        : ($isAccountsAnalytics ? true : $show(['processing', 'revenue']));
    $showAging = ($isPmsAnalytics && $show(['verification'])) || $isAccountsAnalytics;
    $showSla = ($isPmsAnalytics && $show(['verification'])) || $isAccountsAnalytics;
    $stages = $dash['funnel']['stages'] ?? [];
    $branchLabels = $dash['branches']['labels'] ?? [];
    $branchIds = $dash['branches']['ids'] ?? [];
    $branchClusters = $dash['branches']['cluster_ids'] ?? [];
    $branchPending = $dash['branches']['pending'] ?? ($dash['branches']['disbursement_lac'] ?? []);
    $branchVerified = $dash['branches']['verified'] ?? ($dash['branches']['revenue_lac'] ?? []);
    $branchDisb = ($isPmsAnalytics || $isAccountsAnalytics) ? $branchPending : ($dash['branches']['disbursement_lac'] ?? []);
    $branchMax = max(1, (float) (count($branchDisb) ? max($branchDisb) : 1));
    $activeBranch = (string) ($dash['branches']['active_branch'] ?? '');
    $drillBase = $dash['branches']['drill_base'] ?? route('goal.analytics');
    $gaTrend = $dash['trend'] ?? ['labels' => [], 'disbursement_cr' => [], 'revenue_lac' => []];
    $gaCaseStatus = $dash['case_status'] ?? ['total' => 0, 'items' => []];
    $queueAging = $dash['queue_aging'] ?? null;
    $slaAnalytics = $dash['sla_analytics'] ?? null;
    $isPmsTrend = ($gaTrend['mode'] ?? '') === 'pms_verification';
    $isAccountsTrend = ($gaTrend['mode'] ?? '') === 'accounts_finance';
@endphp

@if(!empty($dash['load_error']))
    <div class="alert alert-warning">{{ $dash['load_error'] }}</div>
@endif

@if($isPmsAnalytics || $isAccountsAnalytics || $show(['leads','processing','disbursement','revenue','performance']))
    <div class="pd-kpi-row {{ $isPmsAnalytics ? 'is-pms' : ($isAccountsAnalytics ? 'is-accounts' : '') }}">
        @forelse(($dash['kpis'] ?? []) as $kpi)
            @php
                $d = $kpi['delta'] ?? null;
                $deltaClass = $d === null ? 'flat' : ($d > 0 ? 'up' : ($d < 0 ? 'down' : 'flat'));
                $deltaIcon = $d === null || $d == 0 ? 'bi-dash' : ($d > 0 ? 'bi-arrow-up' : 'bi-arrow-down');
            @endphp
            <a class="ga-kpi {{ $kpiTone[$kpi['tone'] ?? 'blue'] ?? 't-blue' }}" href="{{ $kpi['href'] ?? '#' }}">
                <span class="ga-kpi-ico"><i class="bi {{ $kpi['icon'] ?? 'bi-graph-up' }}"></i></span>
                <div class="ga-kpi-main">
                    <div class="ga-kpi-value">{{ $kpi['value'] }}</div>
                    <div class="ga-kpi-label">{{ $kpi['label'] }}</div>
                </div>
                <div class="ga-kpi-delta {{ $deltaClass }}">
                    <i class="bi {{ $deltaIcon }}"></i>
                    @if($d !== null)
                        <span>{{ $d > 0 ? '+' : '' }}{{ $d }}%</span>
                        <span class="vs">vs previous period</span>
                    @else
                        <span>—</span>
                        <span class="vs">vs previous period</span>
                    @endif
                </div>
                <div class="ga-kpi-wave" aria-hidden="true">
                    <svg viewBox="0 0 140 90" preserveAspectRatio="none">
                        <path class="w0" d="M0 58 C28 28 52 72 78 46 C98 28 118 34 140 22 V90 H0 Z"/>
                        <path class="w1" d="M0 68 C30 42 54 78 82 56 C104 40 122 48 140 36 V90 H0 Z"/>
                        <path class="w2" d="M0 78 C34 58 58 84 88 68 C110 56 126 62 140 52 V90 H0 Z"/>
                    </svg>
                </div>
            </a>
        @empty
            <div class="empty-soft" style="grid-column:1/-1">No KPI data for this scope.</div>
        @endforelse
    </div>
@endif

@if($showFunnel || $showTrend || $showBranch)
<div class="row g-3 mb-3">
    @if($showFunnel)
    <div class="col-xl-4 col-lg-6">
        <div class="panel">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-funnel-fill"></i></span>
                    <div>
                        <h5>{{ $isPmsAnalytics ? 'Verification Funnel' : ($isAccountsAnalytics ? 'Accounts Funnel' : 'Loan Funnel') }}</h5>
                        <div class="sub">{{ $isPmsAnalytics ? 'Queue entry through verification outcomes.' : ($isAccountsAnalytics ? 'Accounts queue through payout completion.' : 'Lead to disbursement conversion and stage-wise performance.') }}</div>
                    </div>
                </div>
                <span class="conv-badge">{{ $isPmsAnalytics ? 'Verified Rate' : ($isAccountsAnalytics ? 'Cleared Rate' : 'Overall Conversion') }}: {{ number_format($dash['funnel']['overall_conversion'] ?? 0, 1) }}%</span>
            </div>
            <div class="panel-b">
                @if(count($stages))
                    <div class="funnel-layout">
                        <div class="funnel-viz">
                            @foreach($stages as $i => $st)
                                <a class="funnel-seg s{{ $i + 1 }}" href="{{ $st['href'] ?? '#' }}"
                                   style="background:{{ $st['color'] ?? '#1d4ed8' }}">{{ $st['label'] }}</a>
                            @endforeach
                        </div>
                        <div class="funnel-meta">
                            @foreach($stages as $st)
                                <a class="funnel-meta-row" href="{{ $st['href'] ?? '#' }}">
                                    <span class="cnt">{{ number_format($st['count']) }}</span>
                                    <span class="pct {{ ((float)($st['from_prev_pct'] ?? 0) <= 0 ? 'is-zero' : '') }}">{{ number_format($st['from_prev_pct'], 1) }}%</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="empty-soft">No funnel data for selected filters.</div>
                @endif
            </div>
        </div>
    </div>
    @endif

    @if($showTrend)
    <div class="col-xl-4 col-lg-6">
        <div class="panel">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-graph-up"></i></span>
                    <div>
                        <h5>{{ $isPmsAnalytics ? 'Verification Trend' : ($isAccountsAnalytics ? 'Revenue &amp; Receipts Trend' : 'Disbursement &amp; Revenue Trend') }}</h5>
                        <div class="sub">{{ $isPmsAnalytics ? 'Monthly inflow vs verified completions.' : ($isAccountsAnalytics ? 'Monthly revenue vs payout receipts.' : 'Monthly trend of disbursement and revenue.') }}</div>
                    </div>
                </div>
                <div class="chart-legend">
                    @if($isPmsAnalytics)
                        <span><i style="background:#16a34a"></i> Verified</span>
                        <span><i style="background:#2563eb"></i> Queue Inflow</span>
                    @elseif($isAccountsAnalytics)
                        <span><i style="background:#0d9488"></i> Receipts (₹ Lac)</span>
                        <span><i style="background:#2563eb"></i> Revenue (₹ Lac)</span>
                    @else
                        <span><i style="background:#0d9488"></i> Disbursement (₹ Cr)</span>
                        <span><i style="background:#2563eb"></i> Revenue (₹ Lac)</span>
                    @endif
                </div>
            </div>
            <div class="panel-b">
                <div class="chart-box"><canvas id="gaTrendChart"></canvas></div>
            </div>
        </div>
    </div>
    @endif

    @if($showBranch)
    <div class="col-xl-4 col-lg-12">
        <div class="panel is-branch">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-geo-alt-fill"></i></span>
                    <div>
                        <h5>{{ ($isPmsAnalytics || $isAccountsAnalytics) ? 'Branch Workload' : 'Branch Performance' }}</h5>
                        <div class="sub">{{ $isPmsAnalytics ? 'Top branches by pending PMS items.' : ($isAccountsAnalytics ? 'Top branches by accounts backlog.' : 'Top branches by disbursement amount.') }}</div>
                    </div>
                </div>
            </div>
            <div class="panel-b">
                @if(count($branchLabels))
                    <div class="branch-list">
                        @foreach($branchLabels as $i => $name)
                            @php
                                $bid = $branchIds[$i] ?? null;
                                $cid = $branchClusters[$i] ?? null;
                                $val = (float) ($branchDisb[$i] ?? 0);
                                $verifiedCnt = (int) ($branchVerified[$i] ?? 0);
                                $pct = $val > 0 ? min(100, max(6, round(($val / $branchMax) * 100))) : 0;
                                $url = $drillBase;
                                if ($activeBranch !== '' && (string) $bid === $activeBranch && $cid) {
                                    $url .= (str_contains($url, '?') ? '&' : '?') . 'cluster=' . urlencode((string) $cid);
                                } elseif ($bid) {
                                    $url .= (str_contains($url, '?') ? '&' : '?') . 'branch=' . urlencode((string) $bid);
                                }
                            @endphp
                            <a class="branch-row" href="{{ $url }}">
                                <span class="nm">{{ $name }}</span>
                                <span class="branch-bar"><span class="{{ $pct <= 0 ? 'is-empty' : '' }}" style="width:{{ $pct }}%"></span></span>
                                <span class="amt">
                                    @if($isPmsAnalytics || $isAccountsAnalytics)
                                        {{ number_format($val) }} pending
                                        <small class="d-block text-muted" style="font-size:.65rem;font-weight:600">{{ number_format($verifiedCnt) }} {{ $isAccountsAnalytics ? 'eligible' : 'verified' }}</small>
                                    @else
                                        ₹ {{ number_format($val, 1) }}L
                                    @endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="empty-soft">{{ $isPmsAnalytics ? 'No branch PMS workload data.' : ($isAccountsAnalytics ? 'No branch accounts workload data.' : 'No branch disbursement data.') }}</div>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
@endif

@if($showTargets || $showStatus || $showAlerts || $showAging || $showSla)
<div class="row g-3 mb-3 row-eq align-items-stretch">
    @if($showTargets)
    <div class="col-xl-4 col-lg-6">
        <div class="panel">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-trophy-fill"></i></span>
                    <div>
                        <h5>Target Achievement</h5>
                        <div class="sub">Target vs achievement by employee, branch, cluster and region.</div>
                    </div>
                </div>
            </div>
            <div class="panel-b" id="gaTargetPanel">
                @php
                    $tgtDims = ['employee'=>'Employee','branch'=>'Branch','cluster'=>'Cluster','region'=>'Region'];
                @endphp
                <div class="tgt-tabs" role="tablist">
                    @foreach($tgtDims as $key => $label)
                        <button type="button"
                                class="tgt-tab {{ $targetTab === $key ? 'active' : '' }}"
                                data-target-tab="{{ $key }}"
                                role="tab"
                                aria-selected="{{ $targetTab === $key ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
                @foreach($tgtDims as $key => $label)
                    @php $rows = $dash['targets'][$key] ?? []; @endphp
                    <div class="tgt-pane {{ $targetTab === $key ? 'is-active' : '' }}" data-target-pane="{{ $key }}" role="tabpanel">
                        <div class="table-responsive">
                            <table class="tgt-table">
                                <thead>
                                    <tr>
                                        <th>{{ $label }}</th>
                                        <th>Target (₹)</th>
                                        <th>Achieved (₹)</th>
                                        <th>Achievement</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($rows as $row)
                                        <tr>
                                            <td class="name">{{ $row['name'] }}</td>
                                            <td class="amt">{{ $row['target'] }}</td>
                                            <td class="amt">{{ $row['achieved'] }}</td>
                                            <td>
                                                <div class="tgt-ach">
                                                    <span class="pct">{{ (int)$row['percent'] }}%</span>
                                                    <div class="prog"><span style="width:{{ min(100, max(0, (int)$row['percent'])) }}%"></span></div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="empty-soft">No targets for this period / dimension.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    @if($showStatus)
    <div class="col-xl-{{ ($isPmsAnalytics || $isAccountsAnalytics) ? '8' : '4' }} col-lg-6">
        <div class="panel">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-pie-chart-fill"></i></span>
                    <div>
                        <h5>{{ $isPmsAnalytics ? 'Verification Status' : ($isAccountsAnalytics ? 'Payout Status' : 'Case Status Distribution') }}</h5>
                        <div class="sub">{{ $isPmsAnalytics ? 'PMS queue mix for the selected period.' : ($isAccountsAnalytics ? 'Accounts / payout queue mix.' : 'Current status of loan cases.') }}</div>
                    </div>
                </div>
            </div>
            <div class="panel-b">
                @php $cs = $dash['case_status'] ?? ['total'=>0,'items'=>[]]; @endphp
                <div class="status-grid">
                    <div class="donut-wrap">
                        <canvas id="gaStatusChart"></canvas>
                        <div class="donut-center">
                            <div class="num">{{ number_format($cs['total'] ?? 0) }}</div>
                            <div class="txt">{{ ($isPmsAnalytics || $isAccountsAnalytics) ? 'Items' : 'Cases' }}</div>
                        </div>
                    </div>
                    <div class="legend-list">
                        @forelse(($cs['items'] ?? []) as $item)
                            <a class="legend-item" href="{{ $item['href'] ?? '#' }}">
                                <span class="left">
                                    <span class="dot" style="background:{{ $item['color'] }}"></span>
                                    <span class="name">{{ $item['label'] }}</span>
                                </span>
                                <span class="val">{{ number_format($item['percent'], 1) }}% <span class="cnt">({{ number_format($item['count']) }})</span></span>
                            </a>
                        @empty
                            <div class="empty-soft">{{ $isPmsAnalytics ? 'No verification status data.' : ($isAccountsAnalytics ? 'No payout status data.' : 'No case status data.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($showAlerts)
    <div class="col-xl-4 col-lg-12">
        <div class="panel">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-bell-fill"></i></span>
                    <div>
                        <h5>{{ $isPmsAnalytics ? 'Verification Alerts' : ($isAccountsAnalytics ? 'Accounts Alerts' : 'Operational Alerts') }}</h5>
                        <div class="sub">{{ $isPmsAnalytics ? 'PMS items that need follow-up.' : ($isAccountsAnalytics ? 'Report and payout items that need follow-up.' : 'Key actions that need immediate attention.') }}</div>
                    </div>
                </div>
                <a class="view-all" href="{{ $isPmsAnalytics ? route('goal.pms.index') : ($isAccountsAnalytics ? route('goal.accounts.index') : route('goal.allocation.index')) }}">View All →</a>
            </div>
            <div class="panel-b">
                <div class="alert-list">
                    @forelse(($dash['alerts'] ?? []) as $al)
                        <a class="alert-item" href="{{ $al['href'] ?? '#' }}">
                            <span class="ico"><i class="bi {{ $al['icon'] ?? 'bi-exclamation-circle' }}"></i></span>
                            <span class="lbl">{{ $al['label'] }}</span>
                            <span class="cnt">{{ number_format($al['count']) }}</span>
                            <span class="prio {{ $al['tone'] ?? 'warning' }}">{{ $al['priority'] ?? '' }}</span>
                        </a>
                    @empty
                        <div class="empty-soft">{{ $isPmsAnalytics ? 'No verification alerts.' : ($isAccountsAnalytics ? 'No accounts alerts.' : 'No operational alerts.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($showSla && $slaAnalytics)
    <div class="col-xl-4 col-lg-6">
        <div class="panel">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-speedometer2"></i></span>
                    <div>
                        <h5>{{ $slaAnalytics['title'] ?? ($isAccountsAnalytics ? 'Accounts Throughput' : 'Verification SLA') }}</h5>
                        <div class="sub">{{ $slaAnalytics['subtitle'] ?? ($isAccountsAnalytics ? 'Cleared vs backlog in queue.' : 'Completion rate and average turnaround.') }}</div>
                    </div>
                </div>
                <a class="view-all" href="{{ $slaAnalytics['href'] ?? ($isAccountsAnalytics ? route('goal.accounts.index') : route('goal.pms.index')) }}">Open Queue →</a>
            </div>
            <div class="panel-b">
                <div class="ga-sla-analytics">
                    <div class="ga-sla-analytics-top">
                        <div class="pct">{{ (int) ($slaAnalytics['percent'] ?? 0) }}%<span>{{ $isAccountsAnalytics ? 'cleared rate' : 'verified rate' }}</span></div>
                        <div class="meta">
                            <div><strong>{{ number_format((int) ($slaAnalytics['verified'] ?? 0)) }}</strong> {{ $isAccountsAnalytics ? 'cleared' : 'verified' }}</div>
                            <div><strong>{{ number_format((int) ($slaAnalytics['pending'] ?? 0)) }}</strong> pending</div>
                        </div>
                    </div>
                    <div class="ga-sla-prog"><span style="width:{{ min(100, max(0, (int) ($slaAnalytics['percent'] ?? 0))) }}%"></span></div>
                    <div class="ga-sla-metrics">
                        <div class="m">
                            <strong>{{ $slaAnalytics['avg_days'] !== null ? number_format((float) $slaAnalytics['avg_days'], 1) : '—' }}</strong>
                            <span>{{ $isAccountsAnalytics ? 'Avg days in queue' : 'Avg days to verify' }}</span>
                        </div>
                        <div class="m">
                            <strong>{{ number_format((int) ($slaAnalytics['completed'] ?? 0)) }}</strong>
                            <span>{{ $isAccountsAnalytics ? 'Paid in period' : 'Completed in period' }}</span>
                        </div>
                        <div class="m">
                            <strong>{{ number_format((int) ($slaAnalytics['followups_due'] ?? 0)) }}</strong>
                            <span>{{ $isAccountsAnalytics ? 'Reports due' : 'Follow-ups due' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($showAging && $queueAging)
    <div class="col-xl-4 col-lg-6">
        <div class="panel">
            <div class="panel-h">
                <div class="panel-h-left">
                    <span class="panel-ico"><i class="bi bi-hourglass-split"></i></span>
                    <div>
                        <h5>Queue Aging</h5>
                        <div class="sub">{{ $isAccountsAnalytics ? 'On-hold / report-pending items by age.' : 'Pending items by age in queue.' }}</div>
                    </div>
                </div>
                <a class="view-all" href="{{ $queueAging['href'] ?? ($isAccountsAnalytics ? route('goal.accounts.index', ['tab' => 'on_hold']) : route('goal.pms.index', ['tab' => 'pending'])) }}">Pending →</a>
            </div>
            <div class="panel-b">
                @if(($queueAging['total'] ?? 0) > 0)
                    <div class="ga-aging-list">
                        @foreach(($queueAging['buckets'] ?? []) as $bucket)
                            @php
                                $agePct = max(4, min(100, (float) ($bucket['percent'] ?? 0)));
                            @endphp
                            <div class="ga-aging-row">
                                <span class="lbl">{{ $bucket['label'] }}</span>
                                <span class="bar"><span style="width:{{ $agePct }}%;background:{{ $bucket['color'] ?? '#64748b' }}"></span></span>
                                <span class="val">{{ number_format((int) ($bucket['count'] ?? 0)) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-soft">No pending items in queue.</div>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
@endif

@php
    $gaChartPayload = [
        'trend' => $gaTrend,
        'case_status' => $gaCaseStatus,
        'is_pms' => $isPmsAnalytics || $isPmsTrend,
        'is_accounts' => $isAccountsAnalytics || $isAccountsTrend,
    ];
@endphp
<div id="gaChartData" hidden>@json($gaChartPayload)</div>
