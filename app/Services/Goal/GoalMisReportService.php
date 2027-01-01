<?php

namespace App\Services\Goal;

use App\Models\GoalBankApplication;
use App\Models\GoalCaseTask;
use App\Models\GoalDisbursement;
use App\Models\GoalLoanCase;
use App\Models\GoalLoanLead;
use App\Models\GoalOrgUnit;
use App\Models\GoalPayout;
use App\Models\GoalRevenueEntry;
use App\Models\GoalTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

class GoalMisReportService
{
    public const REPORTS = [
        'lead_performance' => ['Lead Performance', 'operational', 'Lead generation, allocation and conversion.'],
        'loan_processing' => ['Loan Processing Report', 'operational', 'Case pipeline from creation to disbursement.'],
        'visit_followup' => ['Visit & Follow-up Report', 'operational', 'Visits, calls and follow-up activity.'],
        'exception_report' => ['Exception Report', 'operational', 'Items needing management attention.'],
        'case_summary' => ['Case Summary Report', 'operational', 'Consolidated case lifecycle view.'],
        'login_cases' => ['Status Report', 'operational', 'Bank logins in the period: bank, login ID, login amount and current status.'],
        'completed_cases' => ['Completed Cases Report', 'operational', 'Complete Branch MIS commercial sheet for completed loan cases.'],
        'disbursement_summary' => ['Disbursement Summary', 'financial', 'Actual disbursement transactions.'],
        'revenue_ledger' => ['Revenue Ledger', 'financial', 'Revenue generated, received and outstanding.'],
        'payout_ageing' => ['Payout Ageing', 'financial', 'Payout pending, paid and ageing buckets.'],
        'payin_comparison' => ['Pay-in Comparison', 'financial', 'Compare pay-in added at disbursement vs actual pay-in received, variance and net revenue.'],
        'payin_pending' => ['Pay-in Pending Report', 'financial', 'Disbursed cases with pending or partially received bank pay-in.'],
        'payout_pending' => ['Payout Pending Report', 'financial', 'Pending, held and partially paid channel/connector payouts.'],
        'branch_mis' => ['Branch MIS', 'performance', 'Complete branch business performance.'],
        'target_vs_achievement' => ['Target vs Achievement', 'performance', 'Targets compared with actuals.'],
        'hierarchy_performance' => ['Hierarchy Performance', 'performance', 'Org hierarchy performance roll-up.'],
        'lender_performance' => ['Lender Performance', 'performance', 'Bank and lender performance metrics.'],
    ];

    /** Field sales (SSM / SM / JSM) — own pipeline & target only. */
    public const SALES_REPORT_KEYS = [
        'lead_performance',
        'loan_processing',
        'visit_followup',
        'exception_report',
        'case_summary',
        'login_cases',
        'disbursement_summary',
        'target_vs_achievement',
    ];

    public function __construct(
        protected GoalAnalyticsMisService $analytics
    ) {}

    public function catalog(): array
    {
        return self::REPORTS;
    }

    /**
     * Reports visible for a role. Sales see pipeline/target reports only.
     *
     * @return array<string, array{0:string,1:string,2:string}>
     */
    /**
     * Reports this user may open. Super Admin: all. When Super Admin has saved the
     * Report Permission grid, the grid decides per role; otherwise the built-in rules.
     */
    public function catalogForUser(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return self::REPORTS;
        }

        $grid = \App\Models\Company::current()->reportRoleAccess();
        if ($grid !== null) {
            $roleId = (int) ($user->crm_role_type ?? -1);

            return array_filter(
                self::REPORTS,
                fn ($meta, $key) => in_array($roleId, $grid[$key] ?? [], true),
                ARRAY_FILTER_USE_BOTH
            );
        }

        return $this->builtInCatalog($user);
    }

    /** Built-in rule: field sales see their own-pipeline reports; others see all. */
    public function builtInCatalog(User $user): array
    {
        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);
        if (in_array($roleKey, ['sm', 'jsm', 'ssm'], true) && ! $user->isSuperAdmin()) {
            return array_intersect_key(self::REPORTS, array_flip(self::SALES_REPORT_KEYS));
        }

        return self::REPORTS;
    }

    /**
     * Whether the user may open MIS Reports at all (menu + pages).
     * With the Report Permission grid saved: yes when at least one report is ticked for the role.
     */
    public function canUseMis(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (\App\Models\Company::current()->reportRoleAccess() !== null) {
            return $this->catalogForUser($user) !== [];
        }

        return $this->builtInCanUseMis($user);
    }

    /** Built-in MIS access rule (before the Report Permission grid existed). */
    public function builtInCanUseMis(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);
        if (in_array($roleKey, ['pms', 'accounts'], true)) {
            return $user->hasCrmPermission('mis_reports_guard');
        }

        return $user->hasCrmPermission('mis_reports_guard')
            || $user->hasCrmPermission('view_targets_guard')
            || $user->hasCrmPermission('manage_targets_guard')
            || $user->hasCrmPermission('branch_mis_guard')
            || $user->hasCrmPermission('revenue_ledger_guard');
    }

    public function userCanAccessReport(User $user, string $reportKey): bool
    {
        return array_key_exists($reportKey, $this->catalogForUser($user));
    }

    public function build(User $user, string $reportKey, array $filters = []): array
    {
        if (! isset(self::REPORTS[$reportKey])) {
            throw new \InvalidArgumentException('Unknown MIS report.');
        }

        [$title, $group, $description] = self::REPORTS[$reportKey];
        $scopeIds = $this->scopeIds($user, $filters);
        $range = $this->dateRange($filters);

        $payload = match ($reportKey) {
            'branch_mis' => $this->branchMis($user, $scopeIds, $range, $filters),
            'completed_cases' => $this->branchMis($user, $scopeIds, $range, $filters, true),
            'lead_performance' => $this->leadPerformance($user, $scopeIds, $range, $filters),
            'loan_processing' => $this->loanProcessing($user, $scopeIds, $range, $filters),
            'visit_followup' => $this->visitFollowup($user, $scopeIds, $range, $filters),
            'exception_report' => $this->exceptionReport($user, $scopeIds, $range, $filters),
            'case_summary' => $this->caseSummary($user, $scopeIds, $range, $filters),
            'login_cases' => $this->loginCases($user, $scopeIds, $range, $filters),
            'disbursement_summary' => $this->disbursementSummary($user, $scopeIds, $range, $filters),
            'revenue_ledger' => $this->revenueLedger($user, $scopeIds, $range, $filters),
            'payout_ageing' => $this->payoutAgeing($user, $scopeIds, $range, $filters),
            'payin_comparison' => $this->payinComparison($user, $scopeIds, $range, $filters),
            'payin_pending' => $this->payinPending($user, $scopeIds, $range, $filters),
            'payout_pending' => $this->payoutPending($user, $scopeIds, $range, $filters),
            'target_vs_achievement' => $this->targetVsAchievement($user, $scopeIds, $range, $filters),
            'hierarchy_performance' => $this->hierarchyPerformance($user, $scopeIds, $range, $filters),
            'lender_performance' => $this->lenderPerformance($user, $scopeIds, $range, $filters),
            default => ['kpis' => [], 'charts' => [], 'columns' => [], 'rows' => []],
        };

        return array_merge([
            'key' => $reportKey,
            'title' => $title,
            'description' => $description,
            'group' => $group,
            'filters' => array_merge($filters, [
                'date_from' => $range['start']->format('Y-m-d'),
                'date_to' => $range['end']->format('Y-m-d'),
            ]),
            'scope_label' => $this->analyticsScopeLabel($user, $scopeIds),
            'period_label' => $range['start']->format('d M Y').' – '.$range['end']->format('d M Y'),
            'fy' => $filters['fy'] ?? '',
            'generated_at' => now(),
        ], $payload);
    }

    protected function branchMis(User $user, array $scopeIds, array $range, array $filters, bool $completedOnly = false): array
    {
        $query = $this->casesBase($user, $scopeIds, $filters)
            ->whereBetween('created_at', [$range['start'], $range['end']]);
        if ($completedOnly) {
            $query->journeyCompleted();
        }
        $cases = $query
            ->with(['orgUnit:id,name', 'owner:id,name', 'disbursements', 'lead:id,source,channel_partner'])
            ->latest('id')
            ->limit(1000)
            ->get();

        $misSvc = app(\App\Services\Goal\GoalBranchMisService::class);
        $misVal = static function (array $m, array $keys, string $default = '—'): string {
            foreach ($keys as $k) {
                $v = $m[$k] ?? null;
                if ($v !== null && trim((string) $v) !== '') {
                    return trim((string) $v);
                }
            }
            return $default;
        };
        $misNum = static function (array $m, array $keys): float {
            foreach ($keys as $k) {
                $v = $m[$k] ?? null;
                if ($v !== null && $v !== '') {
                    $clean = str_replace([',', '₹', ' '], '', (string) $v);
                    if (is_numeric($clean)) {
                        return (float) $clean;
                    }
                }
            }
            return 0.0;
        };

        $totalDisb = 0.0;
        $totalPayin = 0.0;
        $totalPayout = 0.0;
        $totalNet = 0.0;
        $byBranch = [];

        $rows = $cases->map(function (GoalLoanCase $case) use ($misSvc, $misVal, $misNum, &$totalDisb, &$totalPayin, &$totalPayout, &$totalNet, &$byBranch) {
            $m = $misSvc->apply($case, is_array($case->branch_mis) ? $case->branch_mis : []);
            $cd = is_array($case->customer_details) ? $case->customer_details : [];
            $refs = is_array($cd['references'] ?? null) ? $cd['references'] : [];
            $app = is_array($cd['applicant'] ?? null) ? $cd['applicant'] : [];
            $co = is_array($cd['co_applicant'] ?? null) ? $cd['co_applicant'] : [];

            $loginAmt = $misNum($m, ['login_amount', 'login_amt']);
            $sancAmt = $case->sanction_amount !== null ? (float) $case->sanction_amount : $misNum($m, ['sanc_amt', 'sanction_amount']);
            $disbAmt = $misNum($m, ['disb_amount', 'disb_amt']);
            $payinAmt = $misNum($m, ['payin_amt', 'pay_in_amt']);
            $payoutAmt = $misNum($m, ['payout_amount', 'payout_amt']);
            $netAmt = $misNum($m, ['net_revenue']);
            $insAmt = $misNum($m, ['insurance_amt']);
            $dsaAmt = $misNum($m, ['dsa_payout_amount']);
            $loc = $case->orgUnit?->name ?: $misVal($m, ['location']);

            $totalDisb += $disbAmt;
            $totalPayin += $payinAmt;
            $totalPayout += $payoutAmt;
            $totalNet += $netAmt;
            $byBranch[$loc] = ($byBranch[$loc] ?? 0.0) + $disbAmt;

            return [
                'ref_number' => $case->case_no ?: '—',
                'lan_number' => $misVal($m, ['lan_number', 'lan', 'lan_no']),
                'customer_name' => $case->customer_name ?: '—',
                'customer_contact' => $case->mobile ?: '—',
                'month' => $misVal($m, ['month']),
                'login_date' => $misVal($m, ['login_date']),
                'login_amount' => $loginAmt > 0 ? $this->money($loginAmt) : '—',
                'sanction_dt' => optional($case->sanction_date)->format('d-M-Y') ?: $misVal($m, ['sanction_dt', 'sanction_date']),
                'sanc_amt' => $sancAmt > 0 ? $this->money($sancAmt) : '—',
                'disb_date' => $misVal($m, ['disb_date']),
                'disb_amt' => $disbAmt > 0 ? $this->money($disbAmt) : '—',
                'code' => $misVal($m, ['code']),
                'product' => $case->product ?: '—',
                'sub_product' => $misVal($m, ['sub_product']),
                'status' => $case->status ?: '—',
                'otc_pdd' => $misVal($m, ['otc_pdd_status', 'otc_pdd']),
                'location' => $loc,
                'source' => $misVal($m, ['source']),
                'source_name' => $misVal($m, ['source_name']),
                'gsm_name' => $misVal($m, ['gsm_name'], $case->owner?->name ?: '—'),
                'bank_name' => $misVal($m, ['bank_name'], $case->lender_name ?: '—'),
                'bank_branch' => $misVal($m, ['bank_branch']),
                'banker_name' => $misVal($m, ['banker_name']),
                'banker_contact' => $misVal($m, ['banker_contact']),
                'banker_mail' => $misVal($m, ['banker_mail', 'banker_email']),
                'insurance_amt' => $insAmt > 0 ? $this->money($insAmt) : '—',
                'pf_collected_pct' => $misVal($m, ['pf_collected_pct']),
                'dsa_payout_pct' => $misVal($m, ['dsa_payout_pct']),
                'dsa_payout_amount' => $dsaAmt > 0 ? $this->money($dsaAmt) : '—',
                'payin_pct' => $misVal($m, ['payin_pct', 'pay_in_pct']),
                'disb_payin_amt' => $payinAmt > 0 ? $this->money($payinAmt) : '—',
                'payout_pct' => $misVal($m, ['payout_pct']),
                'payout_amt' => $payoutAmt > 0 ? $this->money($payoutAmt) : '—',
                'net_revenue' => $netAmt > 0 ? $this->money($netAmt) : '—',
                'sm_remark' => $misVal($m, ['sm_remark']),
                'payout_month' => $misVal($m, ['payout_month']),
                'subvention' => $misVal($m, ['subvention']),
                'ref1_name' => $misVal($m, ['ref1_name'], (string) ($refs['ref1_name'] ?? $refs[0]['name'] ?? '—')) ?: '—',
                'ref1_contact' => $misVal($m, ['ref1_contact'], (string) ($refs['ref1_contact'] ?? $refs['ref1_mobile'] ?? $refs[0]['mobile'] ?? $refs[0]['contact'] ?? '—')) ?: '—',
                'ref2_name' => $misVal($m, ['ref2_name'], (string) ($refs['ref2_name'] ?? $refs[1]['name'] ?? '—')) ?: '—',
                'ref2_contact' => $misVal($m, ['ref2_contact'], (string) ($refs['ref2_contact'] ?? $refs['ref2_mobile'] ?? $refs[1]['mobile'] ?? $refs[1]['contact'] ?? '—')) ?: '—',
                'dob_applicant' => $misVal($m, ['dob_applicant'], (string) ($app['dob'] ?? '—')) ?: '—',
                'co_applicant' => $misVal($m, ['co_applicant'], (string) ($co['name'] ?? '—')) ?: '—',
                '_link' => route('goal.cases.show', $case),
            ];
        })->values()->all();

        arsort($byBranch);
        $topBranches = array_slice($byBranch, 0, 10, true);

        return [
            'kpis' => [
                ['label' => $completedOnly ? 'Completed Cases' : 'Total Cases', 'value' => number_format($cases->count()), 'tone' => 'blue'],
                ['label' => 'Total Disbursed', 'value' => $this->money($totalDisb), 'tone' => 'green'],
                ['label' => 'Total Pay-in', 'value' => $this->money($totalPayin), 'tone' => 'purple'],
                ['label' => 'Total Payout', 'value' => $this->money($totalPayout), 'tone' => 'orange'],
                ['label' => 'Net Revenue', 'value' => $this->money($totalNet), 'tone' => 'teal'],
            ],
            'charts' => [
                [
                    'id' => 'misBranchBars',
                    'type' => 'bar',
                    'title' => 'Branch-wise Disbursement',
                    'labels' => array_keys($topBranches),
                    'datasets' => [[
                        'label' => 'Disbursed Amount',
                        'data' => array_values($topBranches),
                        'backgroundColor' => '#059669',
                    ]],
                ],
            ],
            'columns' => [
                ['key' => 'ref_number', 'label' => 'Ref Number', 'link' => true],
                ['key' => 'lan_number', 'label' => 'LAN Number'],
                ['key' => 'customer_name', 'label' => 'Customer Name'],
                ['key' => 'customer_contact', 'label' => 'Customer Contact'],
                ['key' => 'month', 'label' => 'Month'],
                ['key' => 'login_date', 'label' => 'Login Date'],
                ['key' => 'login_amount', 'label' => 'Requested Amount'],
                ['key' => 'sanction_dt', 'label' => 'Sanction Dt'],
                ['key' => 'sanc_amt', 'label' => 'Sanc Amt'],
                ['key' => 'disb_date', 'label' => 'Disb Date'],
                ['key' => 'disb_amt', 'label' => 'Disb Amt'],
                ['key' => 'code', 'label' => 'Code'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'sub_product', 'label' => 'Sub Product'],
                ['key' => 'status', 'label' => 'Status', 'badge' => true],
                ['key' => 'otc_pdd', 'label' => 'OTC / PDD'],
                ['key' => 'location', 'label' => 'Location'],
                ['key' => 'source', 'label' => 'Source'],
                ['key' => 'source_name', 'label' => 'Source Name'],
                ['key' => 'gsm_name', 'label' => 'GSM / Owner'],
                ['key' => 'bank_name', 'label' => 'Bank Name'],
                ['key' => 'bank_branch', 'label' => 'Bank Branch'],
                ['key' => 'banker_name', 'label' => 'Banker Name'],
                ['key' => 'banker_contact', 'label' => 'Banker Contact'],
                ['key' => 'banker_mail', 'label' => 'Banker Mail'],
                ['key' => 'insurance_amt', 'label' => 'Insurance Amt'],
                ['key' => 'pf_collected_pct', 'label' => 'PF Collected %'],
                ['key' => 'dsa_payout_pct', 'label' => 'DSA Payout %'],
                ['key' => 'dsa_payout_amount', 'label' => 'DSA Payout Amt'],
                ['key' => 'payin_pct', 'label' => 'Pay-in %'],
                ['key' => 'disb_payin_amt', 'label' => 'Pay-in Amt'],
                ['key' => 'payout_pct', 'label' => 'Payout %'],
                ['key' => 'payout_amt', 'label' => 'Payout Amt'],
                ['key' => 'net_revenue', 'label' => 'Net Revenue'],
                ['key' => 'sm_remark', 'label' => 'SM Remark'],
                ['key' => 'payout_month', 'label' => 'Payout Month'],
                ['key' => 'subvention', 'label' => 'Subvention'],
                ['key' => 'ref1_name', 'label' => 'Ref1 Name'],
                ['key' => 'ref1_contact', 'label' => 'Ref1 Contact'],
                ['key' => 'ref2_name', 'label' => 'Ref2 Name'],
                ['key' => 'ref2_contact', 'label' => 'Ref2 Contact'],
                ['key' => 'dob_applicant', 'label' => 'DOB Applicant'],
                ['key' => 'co_applicant', 'label' => 'Co-Applicant'],
            ],
            'rows' => $rows,
        ];
    }

    protected function leadPerformance(User $user, array $scopeIds, array $range, array $filters): array
    {
        $leads = $this->leadsBase($user, $scopeIds, $filters)
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->with(['assignee:id,name', 'orgUnit:id,name'])
            ->latest()
            ->limit(2000)
            ->get();

        $converted = $leads->filter(fn ($l) => GoalLoanCase::query()->where('goal_loan_lead_id', $l->id)->exists())->count();
        $allocated = $leads->whereNotNull('assigned_to')->count();
        $unallocated = $leads->whereNull('assigned_to')->count();
        $lost = $leads->filter(fn ($l) => str_contains((string) $l->status, 'Closed') || str_contains((string) $l->status, 'Lost'))->count();
        $eligible = max(1, $leads->count() - $lost);
        $conv = round(($converted / $eligible) * 100, 1);

        $bySource = $leads->groupBy(fn ($l) => $l->source ?: 'Unknown')->map->count();
        $byProduct = $leads->groupBy(fn ($l) => $l->product ?: 'Unknown')->map->count();
        $byBranch = $leads->groupBy(fn ($l) => $l->orgUnit?->name ?: 'Unassigned')->map->count();

        $rows = $leads->take(500)->map(function ($l) {
            $case = GoalLoanCase::query()->where('goal_loan_lead_id', $l->id)->value('case_no');

            return [
                'lead_id' => $l->ref_no,
                'lead_name' => $l->customer_name,
                'mobile' => $l->mobile,
                'source' => $l->source ?: '—',
                'product' => $l->product ?: '—',
                'received' => optional($l->created_at)->format('d M Y'),
                'branch' => $l->orgUnit?->name ?: '—',
                'assigned_bm' => $l->assignee?->name ?: '—',
                'status' => $l->status,
                'follow_up' => optional($l->follow_up_at)->format('d M Y H:i') ?: '—',
                'case_ref' => $case ?: '—',
                'age' => $l->created_at ? (int) $l->created_at->diffInDays(now()) : 0,
                '_link' => route('goal.leads.show', $l),
            ];
        })->values()->all();

        return [
            'kpis' => [
                ['label' => 'Total Leads Received', 'value' => number_format($leads->count()), 'tone' => 'blue'],
                ['label' => 'Allocated', 'value' => number_format($allocated), 'tone' => 'teal'],
                ['label' => 'Unallocated', 'value' => number_format($unallocated), 'tone' => 'amber'],
                ['label' => 'Converted', 'value' => number_format($converted), 'tone' => 'green'],
                ['label' => 'Lost', 'value' => number_format($lost), 'tone' => 'rose'],
                ['label' => 'Conversion %', 'value' => $conv.'%', 'tone' => 'indigo'],
            ],
            'charts' => [
                ['id' => 'leadSource', 'type' => 'doughnut', 'title' => 'Leads by Source', 'labels' => $bySource->keys()->all(), 'datasets' => [['data' => $bySource->values()->all(), 'backgroundColor' => $this->palette($bySource->count())]]],
                ['id' => 'leadProduct', 'type' => 'bar', 'title' => 'Leads by Product', 'labels' => $byProduct->keys()->all(), 'datasets' => [['label' => 'Leads', 'data' => $byProduct->values()->all(), 'backgroundColor' => '#2563eb']]],
                ['id' => 'leadBranch', 'type' => 'bar', 'title' => 'Leads by Branch', 'labels' => $byBranch->keys()->take(8)->values()->all(), 'datasets' => [['label' => 'Leads', 'data' => $byBranch->values()->take(8)->values()->all(), 'backgroundColor' => '#0d9488']]],
            ],
            'columns' => [
                ['key' => 'lead_id', 'label' => 'Lead ID'],
                ['key' => 'lead_name', 'label' => 'Lead Name'],
                ['key' => 'mobile', 'label' => 'Mobile'],
                ['key' => 'source', 'label' => 'Source'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'received', 'label' => 'Received'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'assigned_bm', 'label' => 'Assigned BM'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'follow_up', 'label' => 'Follow-up'],
                ['key' => 'case_ref', 'label' => 'Case Ref'],
                ['key' => 'age', 'label' => 'Lead Age'],
            ],
            'rows' => $rows,
            'search_keys' => ['lead_id', 'lead_name', 'mobile', 'branch', 'status'],
            'link_key' => '_link',
        ];
    }

    protected function loanProcessing(User $user, array $scopeIds, array $range, array $filters): array
    {
        $cases = $this->casesBase($user, $scopeIds, $filters)
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->with(['owner:id,name', 'orgUnit:id,name', 'bankApplications'])
            ->latest()
            ->limit(2000)
            ->get();

        $byStatus = $cases->groupBy('status')->map->count();
        $rows = $cases->take(500)->map(function ($c) {
            $pendingDays = $c->updated_at ? (int) $c->updated_at->diffInDays(now()) : 0;
            $tat = $c->created_at
                ? (int) $c->created_at->diffInDays($c->status === 'Disbursed' ? ($c->updated_at ?? now()) : now())
                : 0;

            return [
                'case_ref' => $c->case_no,
                'customer' => $c->customer_name,
                'product' => $c->product ?: '—',
                'requested' => $this->money((float) $c->loan_amount),
                'lender' => $c->lender_name ?: ($c->bankApplications->first()?->lender_name ?: '—'),
                'branch' => $c->orgUnit?->name ?: '—',
                'owner' => $c->owner?->name ?: '—',
                'created' => optional($c->created_at)->format('d M Y'),
                'status' => $c->status,
                'updated' => optional($c->updated_at)->format('d M Y'),
                'processing_days' => $tat,
                'pending_days' => $pendingDays,
                'pending_reason' => $c->bank_query ?: ($c->rejection_reason ?: '—'),
                '_link' => route('goal.cases.show', $c),
            ];
        })->values()->all();

        $kpiOrder = [
            'Draft' => 'slate',
            'Ready for Login' => 'indigo',
            'Bank Login' => 'blue',
            'Bank Query' => 'amber',
            'Processing' => 'teal',
            'Sanctioned' => 'purple',
            'Disbursed' => 'green',
            'Rejected' => 'rose',
        ];
        $kpis = [['label' => 'Total Cases Created', 'value' => number_format($cases->count()), 'tone' => 'blue']];
        foreach ($kpiOrder as $st => $tone) {
            $kpis[] = ['label' => $st, 'value' => number_format((int) ($byStatus[$st] ?? 0)), 'tone' => $tone];
        }

        return [
            'kpis' => $kpis,
            'charts' => [
                ['id' => 'caseStages', 'type' => 'doughnut', 'title' => 'Cases by Workflow Stage', 'labels' => $byStatus->keys()->all(), 'datasets' => [['data' => $byStatus->values()->all(), 'backgroundColor' => $this->palette($byStatus->count())]]],
                ['id' => 'casePending', 'type' => 'bar', 'title' => 'Branch-wise cases', 'labels' => $cases->groupBy(fn ($c) => $c->orgUnit?->name ?: '—')->map->count()->keys()->take(8)->values()->all(), 'datasets' => [['label' => 'Cases', 'data' => $cases->groupBy(fn ($c) => $c->orgUnit?->name ?: '—')->map->count()->values()->take(8)->values()->all(), 'backgroundColor' => '#4f46e5']]],
            ],
            'columns' => [
                ['key' => 'case_ref', 'label' => 'Case Reference'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'requested', 'label' => 'Requested'],
                ['key' => 'lender', 'label' => 'Lender'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'owner', 'label' => 'Owner'],
                ['key' => 'created', 'label' => 'Created'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'processing_days', 'label' => 'TAT Days'],
                ['key' => 'pending_days', 'label' => 'Pending Age'],
                ['key' => 'pending_reason', 'label' => 'Pending Reason'],
            ],
            'rows' => $rows,
            'search_keys' => ['case_ref', 'customer', 'branch', 'status', 'lender'],
            'link_key' => '_link',
        ];
    }

    protected function visitFollowup(User $user, array $scopeIds, array $range, array $filters): array
    {
        $tasks = GoalCaseTask::query()
            ->visitTypes()
            ->with(['loanCase.orgUnit', 'assignee:id,name'])
            ->whereBetween('due_at', [$range['start'], $range['end']])
            ->whereHas('loanCase', function ($q) use ($user, $scopeIds, $filters) {
                $this->applyCaseScope($q, $user, $scopeIds, $filters);
            })
            ->latest('due_at')
            ->limit(2000)
            ->get();

        $completed = $tasks->where('status', GoalCaseTask::STATUS_COMPLETED)->count();
        $open = $tasks->where('status', GoalCaseTask::STATUS_OPEN)->count();
        $overdue = $tasks->filter(fn ($t) => $t->status === GoalCaseTask::STATUS_OPEN && $t->due_at && $t->due_at->lt(now()))->count();
        $today = $tasks->filter(fn ($t) => $t->due_at && $t->due_at->isToday())->count();

        $rows = $tasks->take(500)->map(function ($t) {
            $missed = $t->status === GoalCaseTask::STATUS_OPEN && $t->due_at && $t->due_at->lt(now());

            return [
                'activity_id' => 'T-'.$t->id,
                'customer' => $t->loanCase?->customer_name ?: '—',
                'case_id' => $t->loanCase?->case_no ?: '—',
                'type' => $t->typeLabel(),
                'employee' => $t->assignee?->name ?: '—',
                'branch' => $t->loanCase?->orgUnit?->name ?: '—',
                'scheduled' => optional($t->due_at)->format('d M Y H:i') ?: '—',
                'completed' => optional($t->completed_at)->format('d M Y H:i') ?: '—',
                'status' => $missed ? 'Missed' : $t->status,
                'outcome' => $t->outcome ?: '—',
                'remarks' => Str::limit((string) $t->notes, 80) ?: '—',
                '_link' => $t->loanCase ? route('goal.cases.show', $t->loanCase) : '#',
            ];
        })->values()->all();

        $byEmp = $tasks->groupBy(fn ($t) => $t->assignee?->name ?: 'Unassigned')->map->count();

        return [
            'kpis' => [
                ['label' => 'Scheduled', 'value' => number_format($tasks->count()), 'tone' => 'blue'],
                ['label' => 'Completed', 'value' => number_format($completed), 'tone' => 'green'],
                ['label' => 'Pending', 'value' => number_format($open), 'tone' => 'amber'],
                ['label' => 'Overdue', 'value' => number_format($overdue), 'tone' => 'rose'],
                ['label' => "Today's Follow-ups", 'value' => number_format($today), 'tone' => 'teal'],
            ],
            'charts' => [
                ['id' => 'visitEmp', 'type' => 'bar', 'title' => 'Employee-wise Visits', 'labels' => $byEmp->keys()->take(8)->values()->all(), 'datasets' => [['label' => 'Activities', 'data' => $byEmp->values()->take(8)->values()->all(), 'backgroundColor' => '#0d9488']]],
                ['id' => 'visitStatus', 'type' => 'doughnut', 'title' => 'Completed vs Pending', 'labels' => ['Completed', 'Pending', 'Overdue'], 'datasets' => [['data' => [$completed, max(0, $open - $overdue), $overdue], 'backgroundColor' => ['#16a34a', '#f59e0b', '#e11d48']]]],
            ],
            'columns' => [
                ['key' => 'activity_id', 'label' => 'Activity ID'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'case_id', 'label' => 'Lead / Case'],
                ['key' => 'type', 'label' => 'Type'],
                ['key' => 'employee', 'label' => 'Employee'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'scheduled', 'label' => 'Scheduled'],
                ['key' => 'completed', 'label' => 'Completed'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'outcome', 'label' => 'Outcome'],
                ['key' => 'remarks', 'label' => 'Remarks'],
            ],
            'rows' => $rows,
            'search_keys' => ['customer', 'case_id', 'employee', 'branch', 'status'],
            'link_key' => '_link',
        ];
    }

    protected function exceptionReport(User $user, array $scopeIds, array $range, array $filters): array
    {
        $rows = [];

        $unallocated = $this->leadsBase($user, $scopeIds, $filters)
            ->with('orgUnit:id,name')
            ->whereNull('assigned_to')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->limit(200)->get();
        foreach ($unallocated as $l) {
            $rows[] = $this->exceptionRow('Unallocated Leads', $l->ref_no, $l->customer_name, $l->orgUnit?->name, $l->created_at, null, 'High', route('goal.leads.show', $l));
        }

        $overdueFu = $this->leadsBase($user, $scopeIds, $filters)
            ->with('orgUnit:id,name')
            ->whereNotNull('follow_up_at')->where('follow_up_at', '<', now())
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->limit(200)->get();
        foreach ($overdueFu as $l) {
            $rows[] = $this->exceptionRow('Overdue Follow-ups', $l->ref_no, $l->customer_name, $l->orgUnit?->name, $l->follow_up_at, $l->follow_up_at, 'High', route('goal.leads.show', $l));
        }

        $queries = $this->casesBase($user, $scopeIds, $filters)
            ->with('orgUnit:id,name')
            ->where('status', 'Bank Query')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->limit(200)->get();
        foreach ($queries as $c) {
            $rows[] = $this->exceptionRow('Pending Bank Queries', $c->case_no, $c->customer_name, $c->orgUnit?->name, $c->updated_at, $c->bank_query_due, 'High', route('goal.cases.show', $c));
        }

        $holds = GoalPayout::query()
            ->where('status', 'On Hold')
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->with('loanCase.orgUnit')
            ->limit(200)->get();
        foreach ($holds as $p) {
            $rows[] = $this->exceptionRow('Payout Hold', $p->loanCase?->case_no, $p->loanCase?->customer_name, $p->loanCase?->orgUnit?->name, $p->created_at, null, 'Medium', $p->loanCase ? route('goal.cases.show', $p->loanCase) : '#');
        }

        $delay = $this->casesBase($user, $scopeIds, $filters)
            ->with('orgUnit:id,name')
            ->whereNotIn('status', ['Disbursed', 'Rejected', 'Closed', 'PMS'])
            ->where('created_at', '<=', now()->subDays(15))
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->limit(200)->get();
        foreach ($delay as $c) {
            $rows[] = $this->exceptionRow('Processing Delay', $c->case_no, $c->customer_name, $c->orgUnit?->name, $c->created_at, null, 'Medium', route('goal.cases.show', $c));
        }

        $high = collect($rows)->where('priority', 'High')->count();

        return [
            'kpis' => [
                ['label' => 'Total Exceptions', 'value' => number_format(count($rows)), 'tone' => 'rose'],
                ['label' => 'High Priority', 'value' => number_format($high), 'tone' => 'orange'],
                ['label' => 'Unallocated Leads', 'value' => number_format($unallocated->count()), 'tone' => 'amber'],
                ['label' => 'Bank Queries', 'value' => number_format($queries->count()), 'tone' => 'indigo'],
                ['label' => 'Payout Holds', 'value' => number_format($holds->count()), 'tone' => 'purple'],
            ],
            'charts' => [
                ['id' => 'excTypes', 'type' => 'doughnut', 'title' => 'Exceptions by Type', 'labels' => collect($rows)->groupBy('type')->keys()->all(), 'datasets' => [['data' => collect($rows)->groupBy('type')->map->count()->values()->all(), 'backgroundColor' => $this->palette(6)]]],
            ],
            'columns' => [
                ['key' => 'type', 'label' => 'Exception Type'],
                ['key' => 'reference', 'label' => 'Reference'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'created', 'label' => 'Created'],
                ['key' => 'due', 'label' => 'Due'],
                ['key' => 'pending_days', 'label' => 'Pending Days'],
                ['key' => 'priority', 'label' => 'Priority'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'search_keys' => ['type', 'reference', 'customer', 'branch', 'priority'],
            'link_key' => '_link',
        ];
    }

    protected function caseSummary(User $user, array $scopeIds, array $range, array $filters): array
    {
        $cases = $this->casesBase($user, $scopeIds, $filters)
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->with(['owner:id,name', 'orgUnit:id,name,parent_id', 'lead:id,ref_no', 'disbursements', 'bankApplications'])
            ->latest()
            ->limit(2000)
            ->get();

        $rows = $cases->take(500)->map(function ($c) {
            $verified = $c->disbursements->where('status', 'Verified');
            $cluster = $c->orgUnit?->parent_id
                ? GoalOrgUnit::query()->where('id', $c->orgUnit->parent_id)->value('name')
                : '—';

            return [
                'case_ref' => $c->case_no,
                'lead_ref' => $c->lead?->ref_no ?: '—',
                'customer' => $c->customer_name,
                'mobile' => $c->mobile,
                'product' => $c->product ?: '—',
                'requested' => $this->money((float) $c->loan_amount),
                'branch' => $c->orgUnit?->name ?: '—',
                'cluster' => $cluster,
                'owner' => $c->owner?->name ?: '—',
                'lender' => $c->lender_name ?: ($c->bankApplications->first()?->lender_name ?: '—'),
                'created' => optional($c->created_at)->format('d M Y'),
                'login' => optional($c->bankApplications->first()?->login_date)->format('d M Y') ?: '—',
                'sanction' => optional($c->sanction_date)->format('d M Y') ?: '—',
                'sanction_amt' => $c->sanction_amount !== null ? $this->money((float) $c->sanction_amount) : '—',
                'disb_date' => optional($verified->sortByDesc('disbursed_on')->first()?->disbursed_on)->format('d M Y') ?: '—',
                'disb_amt' => $this->money((float) $verified->sum('amount')),
                'status' => $c->status,
                'age' => $c->created_at ? (int) $c->created_at->diffInDays(now()) : 0,
                '_link' => route('goal.cases.show', $c),
            ];
        })->values()->all();

        $byStatus = $cases->groupBy('status')->map->count();

        return [
            'kpis' => [
                ['label' => 'Total Cases', 'value' => number_format($cases->count()), 'tone' => 'blue'],
                ['label' => 'Disbursed', 'value' => number_format($cases->where('status', 'Disbursed')->count()), 'tone' => 'green'],
                ['label' => 'In Process', 'value' => number_format($cases->whereNotIn('status', ['Disbursed', 'Rejected', 'Closed'])->count()), 'tone' => 'amber'],
                ['label' => 'Rejected', 'value' => number_format($cases->where('status', 'Rejected')->count()), 'tone' => 'rose'],
            ],
            'charts' => [
                ['id' => 'caseSumStatus', 'type' => 'doughnut', 'title' => 'Case Status Distribution', 'labels' => $byStatus->keys()->all(), 'datasets' => [['data' => $byStatus->values()->all(), 'backgroundColor' => $this->palette($byStatus->count())]]],
            ],
            'columns' => [
                ['key' => 'case_ref', 'label' => 'Case Reference'],
                ['key' => 'lead_ref', 'label' => 'Lead Reference'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'mobile', 'label' => 'Mobile'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'requested', 'label' => 'Requested'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'owner', 'label' => 'Owner'],
                ['key' => 'lender', 'label' => 'Lender'],
                ['key' => 'created', 'label' => 'Created'],
                ['key' => 'sanction_amt', 'label' => 'Sanction Amt'],
                ['key' => 'disb_amt', 'label' => 'Disbursed Amt'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'age', 'label' => 'Case Age'],
            ],
            'rows' => $rows,
            'search_keys' => ['case_ref', 'customer', 'branch', 'status', 'lender'],
            'link_key' => '_link',
        ];
    }

    protected function disbursementSummary(User $user, array $scopeIds, array $range, array $filters): array
    {
        $disbs = GoalDisbursement::query()
            ->with(['loanCase.orgUnit', 'loanCase.owner:id,name', 'application'])
            ->whereBetween('disbursed_on', [$range['start'], $range['end']])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->latest('disbursed_on')
            ->limit(3000)
            ->get();

        $verified = $disbs->where('status', 'Verified');
        $prevStart = $range['start']->copy()->subMonthNoOverflow()->startOfMonth();
        $prevEnd = $range['start']->copy()->subMonthNoOverflow()->endOfMonth();
        $prevAmt = (float) GoalDisbursement::query()
            ->where('status', 'Verified')
            ->whereBetween('disbursed_on', [$prevStart, $prevEnd])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->sum('amount');

        $rows = $disbs->take(500)->map(function ($d) {
            return [
                'case_ref' => $d->loanCase?->case_no ?: '—',
                'customer' => $d->loanCase?->customer_name ?: '—',
                'lender' => $d->application?->lender_name ?: ($d->loanCase?->lender_name ?: '—'),
                'product' => $d->loanCase?->product ?: '—',
                'branch' => $d->loanCase?->orgUnit?->name ?: '—',
                'sanction' => $d->loanCase?->sanction_amount !== null ? $this->money((float) $d->loanCase->sanction_amount) : '—',
                'disbursed' => $this->money((float) $d->amount),
                'disb_date' => optional($d->disbursed_on)->format('d M Y') ?: '—',
                'reference' => $d->bank_reference ?: '—',
                'owner' => $d->loanCase?->owner?->name ?: '—',
                'status' => $d->status,
                '_link' => $d->loanCase ? route('goal.cases.show', $d->loanCase) : '#',
            ];
        })->values()->all();

        $byBranch = $verified->groupBy(fn ($d) => $d->loanCase?->orgUnit?->name ?: '—')->map(fn ($g) => (float) $g->sum('amount'));
        $byMonth = $verified->groupBy(fn ($d) => optional($d->disbursed_on)->format('M Y') ?: '—')->map(fn ($g) => (float) $g->sum('amount'));

        return [
            'kpis' => [
                ['label' => 'Disbursed Cases', 'value' => number_format($verified->pluck('goal_loan_case_id')->unique()->count()), 'tone' => 'green'],
                ['label' => 'Total Disbursed Amount', 'value' => $this->money((float) $verified->sum('amount')), 'tone' => 'teal'],
                ['label' => 'Current Period', 'value' => $this->money((float) $verified->sum('amount')), 'tone' => 'blue'],
                ['label' => 'Previous Month', 'value' => $this->money($prevAmt), 'tone' => 'orange'],
                ['label' => 'Average Disbursement', 'value' => $this->money($verified->count() ? (float) $verified->avg('amount') : 0), 'tone' => 'indigo'],
                ['label' => 'Pending Verification', 'value' => $this->money((float) $disbs->where('status', 'Pending Verification')->sum('amount')), 'tone' => 'amber'],
            ],
            'charts' => [
                ['id' => 'disbTrend', 'type' => 'line', 'title' => 'Disbursement Trend', 'labels' => $byMonth->keys()->all(), 'datasets' => [['label' => 'Amount', 'data' => $byMonth->values()->all(), 'borderColor' => '#0d9488', 'tension' => .35, 'fill' => false]]],
                ['id' => 'disbBranch', 'type' => 'bar', 'title' => 'Branch-wise Disbursement', 'labels' => $byBranch->keys()->take(8)->values()->all(), 'datasets' => [['label' => 'Amount', 'data' => $byBranch->values()->take(8)->values()->all(), 'backgroundColor' => '#0d9488']]],
            ],
            'columns' => [
                ['key' => 'case_ref', 'label' => 'Case Reference'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'lender', 'label' => 'Lender'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'sanction', 'label' => 'Sanction Amount'],
                ['key' => 'disbursed', 'label' => 'Disbursed Amount'],
                ['key' => 'disb_date', 'label' => 'Disbursement Date'],
                ['key' => 'reference', 'label' => 'Disbursement Reference'],
                ['key' => 'owner', 'label' => 'SM/JSM'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'search_keys' => ['case_ref', 'customer', 'branch', 'lender', 'status'],
            'link_key' => '_link',
        ];
    }

    protected function revenueLedger(User $user, array $scopeIds, array $range, array $filters): array
    {
        $entries = GoalRevenueEntry::query()
            ->with(['loanCase.orgUnit', 'loanCase.owner:id,name', 'orgUnit:id,name'])
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->when($scopeIds !== [] && $scopeIds !== [-1], fn ($q) => $q->whereIn('goal_org_unit_id', $scopeIds))
            ->latest()
            ->limit(3000)
            ->get();

        $recognized = $entries->where('entry_type', 'recognized')->sum('amount');
        $adjust = $entries->where('entry_type', 'adjustment')->sum('amount');
        $reversal = abs((float) $entries->where('entry_type', 'reversal')->sum('amount'));
        $net = (float) $entries->sum('amount');

        $rows = $entries->take(500)->map(function ($e) {
            return [
                'ledger_id' => 'REV-'.$e->id,
                'date' => optional($e->created_at)->format('d M Y'),
                'case_ref' => $e->loanCase?->case_no ?: '—',
                'customer' => $e->loanCase?->customer_name ?: '—',
                'branch' => $e->orgUnit?->name ?: ($e->loanCase?->orgUnit?->name ?: '—'),
                'employee' => $e->loanCase?->owner?->name ?: '—',
                'type' => ucfirst((string) $e->entry_type),
                'gross' => $this->money((float) $e->amount),
                'note' => Str::limit((string) $e->note, 60) ?: '—',
                '_link' => $e->loanCase ? route('goal.cases.show', $e->loanCase) : '#',
            ];
        })->values()->all();

        $byBranch = $entries->groupBy(fn ($e) => $e->orgUnit?->name ?: '—')->map(fn ($g) => (float) $g->sum('amount'));

        return [
            'kpis' => [
                ['label' => 'Total Revenue (Net)', 'value' => $this->money($net), 'tone' => 'green'],
                ['label' => 'Recognized', 'value' => $this->money((float) $recognized), 'tone' => 'teal'],
                ['label' => 'Adjustments', 'value' => $this->money((float) $adjust), 'tone' => 'amber'],
                ['label' => 'Reversed', 'value' => $this->money($reversal), 'tone' => 'rose'],
                ['label' => 'Entries', 'value' => number_format($entries->count()), 'tone' => 'blue'],
            ],
            'charts' => [
                ['id' => 'revBranch', 'type' => 'bar', 'title' => 'Branch-wise Revenue', 'labels' => $byBranch->keys()->take(8)->values()->all(), 'datasets' => [['label' => 'Net Revenue', 'data' => $byBranch->values()->take(8)->values()->all(), 'backgroundColor' => '#ea580c']]],
                ['id' => 'revType', 'type' => 'doughnut', 'title' => 'Revenue by Entry Type', 'labels' => ['Recognized', 'Adjustment', 'Reversal'], 'datasets' => [['data' => [(float) $recognized, (float) $adjust, $reversal], 'backgroundColor' => ['#16a34a', '#f59e0b', '#e11d48']]]],
            ],
            'columns' => [
                ['key' => 'ledger_id', 'label' => 'Ledger ID'],
                ['key' => 'date', 'label' => 'Transaction Date'],
                ['key' => 'case_ref', 'label' => 'Case Reference'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'employee', 'label' => 'Employee'],
                ['key' => 'type', 'label' => 'Revenue Type'],
                ['key' => 'gross', 'label' => 'Amount'],
                ['key' => 'note', 'label' => 'Note'],
            ],
            'rows' => $rows,
            'search_keys' => ['ledger_id', 'case_ref', 'customer', 'branch', 'type'],
            'link_key' => '_link',
        ];
    }

    protected function payinComparison(User $user, array $scopeIds, array $range, array $filters): array
    {
        $disbs = GoalDisbursement::query()
            ->with([
                'loanCase.orgUnit',
                'loanCase.owner:id,name',
                'loanCase.lead:id,source,channel_partner',
                'application',
                'accountsItem.payinReceipts',
                'revenueEntry',
                'payout',
            ])
            ->whereBetween('disbursed_on', [$range['start'], $range['end']])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->latest('disbursed_on')
            ->limit(2000)
            ->get()
            ->values();

        $totalDisb = 0.0;
        $totalDisbPayin = 0.0;
        $totalActualPayin = 0.0;
        $totalActualPayinGst = 0.0;
        $totalPayout = 0.0;
        $totalNetRev = 0.0;
        $branchDisbPayin = [];
        $branchActualPayin = [];

        $rows = $disbs->take(500)->map(function ($d) use (&$totalDisb, &$totalDisbPayin, &$totalActualPayin, &$totalActualPayinGst, &$totalPayout, &$totalNetRev, &$branchDisbPayin, &$branchActualPayin) {
            $case = $d->loanCase;
            $mis = is_array($case?->branch_mis) ? $case->branch_mis : [];
            $acc = $d->accountsItem;
            $branch = $case?->orgUnit?->name ?: '—';

            $disbAmt = (float) ($d->amount ?? 0);
            $disbPayinPct = (float) ($mis['payin_pct'] ?? $mis['pay_in_pct'] ?? 0);
            $disbPayinAmt = (float) ($mis['payin_amt'] ?? $mis['payin_amount'] ?? 0);
            if ($disbPayinAmt <= 0 && $disbPayinPct > 0 && $disbAmt > 0) {
                $disbPayinAmt = round($disbAmt * ($disbPayinPct / 100), 2);
            }
            if ($disbPayinAmt <= 0 && $d->revenueEntry) {
                $disbPayinAmt = (float) ($d->revenueEntry->amount ?? 0);
            }

            $actualPayinPct = $acc?->payin_pct_verified !== null ? (float) $acc->payin_pct_verified : null;
            // Receipts are what the bank paid = invoice total (incl. GST).
            $actualPayinGstAmt = (float) ($acc?->payinReceipts?->sum('amount') ?? 0);
            $invTaxable = (float) ($acc?->invoice_taxable_amount ?? 0);
            $invTotal = (float) ($acc?->invoice_total_amount ?? 0);
            if ($actualPayinGstAmt <= 0 && $acc && $acc->payin_status === 'Completed' && $invTotal > 0) {
                $actualPayinGstAmt = $invTotal;
            }
            // Without GST: scale receipts by the invoice's taxable share (else by GST %).
            if ($actualPayinGstAmt <= 0) {
                $actualPayinAmt = 0.0;
            } elseif ($invTaxable > 0 && $invTotal > 0) {
                $actualPayinAmt = round($actualPayinGstAmt * ($invTaxable / $invTotal), 2);
            } else {
                $gstPct = (float) ($acc?->gst_pct ?? 0);
                $actualPayinAmt = round($actualPayinGstAmt / (1 + max(0, $gstPct) / 100), 2);
            }

            // Compare like-for-like: both sides without GST.
            $diff = round($actualPayinAmt - $disbPayinAmt, 2);
            $payoutAmt = $case && $case->isNoPayoutSource()
                ? 0.0
                : (float) ($d->payout?->expected_amount ?? ($mis['payout_amt'] ?? $mis['payout_amount'] ?? 0));
            $effectiveRevenue = $actualPayinAmt > 0 ? $actualPayinAmt : $disbPayinAmt;
            $netRevenue = round($effectiveRevenue - $payoutAmt, 2);

            $totalDisb += $disbAmt;
            $totalDisbPayin += $disbPayinAmt;
            $totalActualPayin += $actualPayinAmt;
            $totalActualPayinGst += $actualPayinGstAmt;
            $totalPayout += $payoutAmt;
            $totalNetRev += $netRevenue;

            $branchDisbPayin[$branch] = ($branchDisbPayin[$branch] ?? 0.0) + $disbPayinAmt;
            $branchActualPayin[$branch] = ($branchActualPayin[$branch] ?? 0.0) + $actualPayinAmt;

            $diffFormatted = ($diff > 0 ? '+' : ($diff < 0 ? '-' : '')).$this->money(abs($diff));

            return [
                'case_ref' => $case?->case_no ?: '—',
                'customer' => $case?->customer_name ?: '—',
                'branch' => $branch,
                'lender' => $d->application?->lender_name ?: ($case?->lender_name ?: '—'),
                'product' => $case?->product ?: '—',
                'disb_date' => optional($d->disbursed_on)->format('d M Y') ?: '—',
                'disb_amt' => $this->money($disbAmt),
                'disb_payin_pct' => $disbPayinPct > 0 ? number_format($disbPayinPct, 2).'%' : '—',
                'disb_payin_amt' => $this->money($disbPayinAmt),
                'actual_payin_pct' => $actualPayinPct !== null ? number_format($actualPayinPct, 2).'%' : '—',
                'actual_payin_amt' => $this->money($actualPayinAmt),
                'difference' => $diffFormatted,
                'actual_payin_gst_amt' => $this->money($actualPayinGstAmt),
                'payout_amt' => $this->money($payoutAmt),
                'net_revenue' => $this->money($netRevenue),
                'payin_status' => $acc?->payin_status ?: 'Pending',
                '_link' => $case ? route('goal.cases.show', $case) : '#',
            ];
        })->values()->all();

        $totalDiff = round($totalActualPayin - $totalDisbPayin, 2);
        $totalDiffLabel = ($totalDiff > 0 ? '+' : ($totalDiff < 0 ? '-' : '')).$this->money(abs($totalDiff));

        $branchLabels = array_slice(array_keys($branchDisbPayin), 0, 12);

        return [
            'kpis' => [
                ['label' => 'Disbursed Volume', 'value' => $this->money($totalDisb), 'tone' => 'blue'],
                ['label' => 'Disbursed Pay-in', 'value' => $this->money($totalDisbPayin), 'tone' => 'purple'],
                ['label' => 'Actual Pay-in (excl. GST)', 'value' => $this->money($totalActualPayin), 'tone' => 'green'],
                ['label' => 'Difference', 'value' => $totalDiffLabel, 'tone' => $totalDiff >= 0 ? 'teal' : 'rose'],
                ['label' => 'Actual Pay-in (incl. GST)', 'value' => $this->money($totalActualPayinGst), 'tone' => 'teal'],
                ['label' => 'Net Revenue', 'value' => $this->money($totalNetRev), 'tone' => 'orange'],
            ],
            'charts' => [
                [
                    'id' => 'payinCompBranch',
                    'title' => 'Disbursed vs Actual Pay-in by Branch',
                    'type' => 'bar',
                    'labels' => $branchLabels,
                    'datasets' => [
                        [
                            'label' => 'Disbursed Pay-in',
                            'data' => array_map(fn ($b) => round($branchDisbPayin[$b] ?? 0, 2), $branchLabels),
                            'color' => '#6366f1',
                        ],
                        [
                            'label' => 'Actual Pay-in',
                            'data' => array_map(fn ($b) => round($branchActualPayin[$b] ?? 0, 2), $branchLabels),
                            'color' => '#059669',
                        ],
                    ],
                ],
            ],
            'columns' => [
                ['key' => 'case_ref', 'label' => 'Case ID', 'link' => true],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'lender', 'label' => 'Bank / Lender'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'disb_date', 'label' => 'Disbursed Date'],
                ['key' => 'disb_amt', 'label' => 'Disbursed Amt', 'align' => 'right'],
                ['key' => 'disb_payin_pct', 'label' => 'Disb. Pay-in %', 'align' => 'right'],
                ['key' => 'disb_payin_amt', 'label' => 'Disb. Pay-in Amt', 'align' => 'right'],
                ['key' => 'actual_payin_pct', 'label' => 'Actual Pay-in %', 'align' => 'right'],
                ['key' => 'actual_payin_amt', 'label' => 'Actual Pay-in Amt (excl. GST)', 'align' => 'right'],
                ['key' => 'difference', 'label' => 'Difference', 'align' => 'right'],
                ['key' => 'actual_payin_gst_amt', 'label' => 'Actual Pay-in Amt (incl. GST)', 'align' => 'right'],
                ['key' => 'payout_amt', 'label' => 'Payout', 'align' => 'right'],
                ['key' => 'net_revenue', 'label' => 'Net Revenue', 'align' => 'right'],
                ['key' => 'payin_status', 'label' => 'Pay-in Status', 'badge' => true],
            ],
            'rows' => $rows,
            // Totals row shown under the table in Excel / CSV exports.
            'totals' => [
                'disb_payin_amt' => $this->money($totalDisbPayin),
                'actual_payin_amt' => $this->money($totalActualPayin),
            ],
        ];
    }

    /**
     * Login Cases: one row per bank login (bank application) with login date in the period.
     */
    protected function loginCases(User $user, array $scopeIds, array $range, array $filters): array
    {
        $apps = GoalBankApplication::query()
            ->with(['loanCase.orgUnit:id,name', 'loanCase.lead:id,source', 'loanCase.accountsItems.payout', 'loanCase.payouts', 'loanCase.bankApplications:id,goal_loan_case_id', 'loanCase.disbursements', 'disbursements'])
            ->whereNotNull('login_date')
            ->whereBetween('login_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            // Status filter: login = still at the bank (not yet sanctioned / disbursed / rejected).
            ->when(($filters['login_status'] ?? '') === 'login', fn ($q) => $q->where(fn ($w) => $w->whereIn('status', ['Bank Login', 'Bank Query', 'Processing'])->orWhereNull('status')->orWhere('status', '')))
            ->when(($filters['login_status'] ?? '') === 'sanctioned', fn ($q) => $q->where('status', 'Sanctioned'))
            // Disbursed = disbursed but journey not yet completed; Completed = same rule as Completed Cases.
            ->when(($filters['login_status'] ?? '') === 'disbursed', fn ($q) => $q->where('status', 'Disbursed')->whereDoesntHave('loanCase', fn ($c) => $c->journeyCompleted()))
            ->when(($filters['login_status'] ?? '') === 'completed', fn ($q) => $q->whereHas('loanCase', fn ($c) => $c->journeyCompleted()))
            ->orderByDesc('login_date')
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        $totalAmt = 0.0;
        $totalSanAmt = 0.0;
        $totalDisbAmt = 0.0;
        $byStatus = [];
        $byBank = [];

        $rows = $apps->map(function ($a) use (&$totalAmt, &$totalSanAmt, &$totalDisbAmt, &$byStatus, &$byBank) {
            $case = $a->loanCase;
            $mis = is_array($case?->branch_mis) ? $case->branch_mis : [];
            $amt = (float) ($a->requested_amount ?? 0);
            if ($amt <= 0) {
                $amt = (float) ($mis['login_amount'] ?? 0);
            }
            if ($amt <= 0) {
                $amt = (float) ($case?->loan_amount ?? 0);
            }
            $status = trim((string) $a->status) ?: 'Bank Login';
            if ($case && in_array($status, ['Sanctioned', 'Disbursed'], true) && $case->isJourneyCompleted()) {
                $status = 'Completed';
            }
            $bank = trim((string) $a->lender_name) ?: '—';

            // Sanction details from this bank login's Sanction step; fall back to the case
            // when this login is the case's sanctioned lender (or the only login).
            $sanStage = $a->normalizedProcessStages()['sanction'] ?? [];
            $sanAmt = (float) ($sanStage['sanction_amount'] ?? 0);
            $sanDate = ! empty($sanStage['completed']) && ! empty($sanStage['completed_at'])
                ? Carbon::parse($sanStage['completed_at'])
                : null;
            $isCaseLender = $case && (
                strcasecmp(trim((string) $case->lender_name), trim((string) $a->lender_name)) === 0
                || $case->bankApplications->count() === 1
            );
            if ($isCaseLender && in_array($a->status, ['Sanctioned', 'Disbursed'], true)) {
                if ($sanAmt <= 0) {
                    $sanAmt = (float) ($case->sanction_amount ?? ($mis['sanction_amount'] ?? 0));
                }
                if (! $sanDate) {
                    $raw = $case->sanction_date ?? ($mis['sanction_date'] ?? null);
                    $sanDate = $raw ? Carbon::parse($raw) : null;
                }
            }

            // Disbursement: this login's disbursements (tranches summed, latest date);
            // fall back to the case's unlinked disbursements when this is the case lender.
            $disbs = $a->disbursements;
            if ($disbs->isEmpty() && $isCaseLender && $case) {
                $disbs = $case->disbursements->whereNull('goal_bank_application_id');
            }
            $disbAmt = (float) $disbs->sum('amount');
            $disbDate = $disbs->pluck('disbursed_on')->filter()->max();

            $totalAmt += $amt;
            $totalSanAmt += max(0, $sanAmt);
            $totalDisbAmt += max(0, $disbAmt);
            $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
            $byBank[$bank] = ($byBank[$bank] ?? 0) + 1;

            return [
                'case_ref' => $case?->case_no ?: '—',
                'customer' => $case?->customer_name ?: '—',
                'branch' => $case?->orgUnit?->name ?: '—',
                'source' => $case ? $case->sourceLabel() : '—',
                'product' => $case?->product ?: '—',
                'lender' => $bank,
                'application_ref' => $a->application_ref ?: '—',
                'login_date' => optional($a->login_date)->format('d M Y') ?: '—',
                'login_amt' => $this->money($amt),
                'sanction_date' => $sanDate ? $sanDate->format('d M Y') : '—',
                'sanction_amt' => $sanAmt > 0 ? $this->money($sanAmt) : '—',
                'disb_date' => $disbDate ? Carbon::parse($disbDate)->format('d M Y') : '—',
                'disb_amt' => $disbAmt > 0 ? $this->money($disbAmt) : '—',
                'status' => $status,
                'banker' => $a->banker_name ?: '—',
                '_link' => $case ? route('goal.cases.show', $case) : '#',
            ];
        })->take(500)->values()->all();

        $count = fn (array $sts) => array_sum(array_map(fn ($s) => (int) ($byStatus[$s] ?? 0), $sts));
        arsort($byBank);
        $bankLabels = array_slice(array_keys($byBank), 0, 10);

        return [
            'kpis' => [
                ['label' => 'Total Logins', 'value' => number_format($apps->count()), 'tone' => 'blue'],
                ['label' => 'Sanctioned', 'value' => number_format($count(['Sanctioned'])), 'tone' => 'purple'],
                ['label' => 'Disbursed', 'value' => number_format($count(['Disbursed'])), 'tone' => 'green'],
                ['label' => 'Completed', 'value' => number_format($count(['Completed'])), 'tone' => 'teal'],
            ],
            'charts' => [
                [
                    'id' => 'loginByBank',
                    'type' => 'bar',
                    'title' => 'Logins by Bank',
                    'labels' => $bankLabels,
                    'datasets' => [['label' => 'Logins', 'data' => array_map(fn ($b) => $byBank[$b], $bankLabels), 'backgroundColor' => '#4f46e5']],
                ],
                [
                    'id' => 'loginByStatus',
                    'type' => 'doughnut',
                    'title' => 'Logins by Status',
                    'labels' => array_keys($byStatus),
                    'datasets' => [['data' => array_values($byStatus), 'backgroundColor' => $this->palette(count($byStatus))]],
                ],
            ],
            'columns' => [
                ['key' => 'case_ref', 'label' => 'Case ID', 'link' => true],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'source', 'label' => 'Source'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'lender', 'label' => 'Bank / Lender'],
                ['key' => 'banker', 'label' => 'Banker'],
                ['key' => 'application_ref', 'label' => 'Login ID'],
                ['key' => 'login_date', 'label' => 'Login Date'],
                ['key' => 'login_amt', 'label' => 'Login Amount', 'align' => 'right'],
                ['key' => 'sanction_date', 'label' => 'Sanction Date'],
                ['key' => 'sanction_amt', 'label' => 'Sanction Amount', 'align' => 'right'],
                ['key' => 'disb_date', 'label' => 'Disbursed Date'],
                ['key' => 'disb_amt', 'label' => 'Disbursed Amount', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status', 'badge' => true],
            ],
            'rows' => $rows,
            'search_keys' => ['case_ref', 'customer', 'branch', 'source', 'lender', 'application_ref', 'status'],
            'link_key' => '_link',
            'totals' => [
                'login_amt' => $this->money($totalAmt),
                'sanction_amt' => $this->money($totalSanAmt),
                'disb_amt' => $this->money($totalDisbAmt),
            ],
        ];
    }

    protected function payinPending(User $user, array $scopeIds, array $range, array $filters): array
    {
        $disbs = GoalDisbursement::query()
            ->with(['loanCase.orgUnit', 'loanCase.owner:id,name', 'loanCase.lead:id,source', 'application', 'accountsItem.payinReceipts', 'revenueEntry'])
            ->whereBetween('disbursed_on', [$range['start'], $range['end']])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->latest('disbursed_on')
            ->limit(2000)
            ->get()
            ->filter(function ($d) {
                return ($d->accountsItem?->payin_status ?? 'Pending') !== 'Completed';
            })
            ->values();

        $bmIds = $disbs->map(fn ($d) => $d->loanCase?->branch_manager_id)->filter()->unique()->values()->all();
        $bmNames = ! empty($bmIds) ? User::query()->whereIn('id', $bmIds)->pluck('name', 'id')->all() : [];
        $branchIds = $disbs->map(fn ($d) => $d->loanCase?->goal_org_unit_id)->filter()->unique()->values()->all();
        $branchBmNames = ! empty($branchIds)
            ? User::query()->where('crm_role_type', 8)->whereIn('goal_org_unit_id', $branchIds)->pluck('name', 'goal_org_unit_id')->all()
            : [];

        $totalDisb = 0.0;
        $totalExpected = 0.0;
        $totalReceived = 0.0;
        $totalPending = 0.0;
        $byBranch = [];

        $rows = $disbs->take(500)->map(function ($d) use (&$totalDisb, &$totalExpected, &$totalReceived, &$totalPending, &$byBranch, $bmNames, $branchBmNames) {
            $case = $d->loanCase;
            $mis = is_array($case?->branch_mis) ? $case->branch_mis : [];
            $acc = $d->accountsItem;
            $branch = $case?->orgUnit?->name ?: '—';

            $disbAmt = (float) ($d->amount ?? 0);
            $payinPct = (float) ($mis['payin_pct'] ?? $mis['pay_in_pct'] ?? 0);
            $expected = (float) ($mis['payin_amt'] ?? $mis['payin_amount'] ?? 0);
            if ($expected <= 0 && $payinPct > 0 && $disbAmt > 0) {
                $expected = round($disbAmt * ($payinPct / 100), 2);
            }
            if ($expected <= 0 && $d->revenueEntry) {
                $expected = (float) ($d->revenueEntry->amount ?? 0);
            }
            if ($expected <= 0 && $acc && (float) ($acc->invoice_taxable_amount ?? 0) > 0) {
                $expected = (float) $acc->invoice_taxable_amount;
            }

            $received = (float) ($acc?->payinReceipts?->sum('amount') ?? 0);
            $pending = max(0.0, round($expected - $received, 2));
            $age = $d->disbursed_on ? (int) $d->disbursed_on->diffInDays(now()) : 0;

            $totalDisb += $disbAmt;
            $totalExpected += $expected;
            $totalReceived += $received;
            $totalPending += $pending;
            $byBranch[$branch] = ($byBranch[$branch] ?? 0.0) + $pending;

            return [
                'case_ref' => $case?->case_no ?: '—',
                'customer' => $case?->customer_name ?: '—',
                'branch' => $branch,
                'branch_manager' => ($case?->branch_manager_id ? ($bmNames[$case->branch_manager_id] ?? null) : null)
                    ?: ($case?->goal_org_unit_id ? ($branchBmNames[$case->goal_org_unit_id] ?? '—') : '—'),
                'assigned_to' => $case?->owner?->name ?: '—',
                'lender' => $d->application?->lender_name ?: ($case?->lender_name ?: '—'),
                'product' => $case?->product ?: '—',
                'disb_date' => optional($d->disbursed_on)->format('d M Y') ?: '—',
                'disb_amt' => $this->money($disbAmt),
                'disb_payin_amt' => $this->money($expected),
                'actual_payin_amt' => $this->money($received),
                'payout_amt' => $this->money($pending),
                'pending_days' => $age,
                'payin_status' => $acc?->payin_status ?: 'Pending',
                '_link' => $case ? route('goal.cases.show', $case) : '#',
            ];
        })->values()->all();

        arsort($byBranch);
        $topBranches = array_slice($byBranch, 0, 10, true);

        return [
            'kpis' => [
                ['label' => 'Pending Cases', 'value' => number_format($disbs->count()), 'tone' => 'orange'],
                ['label' => 'Disbursed Volume', 'value' => $this->money($totalDisb), 'tone' => 'blue'],
                ['label' => 'Expected Pay-in', 'value' => $this->money($totalExpected), 'tone' => 'purple'],
                ['label' => 'Received Pay-in', 'value' => $this->money($totalReceived), 'tone' => 'green'],
                ['label' => 'Pending Pay-in', 'value' => $this->money($totalPending), 'tone' => 'rose'],
            ],
            'charts' => [
                [
                    'id' => 'payinPendingBranch',
                    'type' => 'bar',
                    'title' => 'Pending Pay-in by Branch',
                    'labels' => array_keys($topBranches),
                    'datasets' => [[
                        'label' => 'Pending Pay-in',
                        'data' => array_values($topBranches),
                        'backgroundColor' => '#e11d48',
                    ]],
                ],
            ],
            'columns' => [
                ['key' => 'case_ref', 'label' => 'Case ID', 'link' => true],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'branch_manager', 'label' => 'Branch Manager'],
                ['key' => 'assigned_to', 'label' => 'Assigned To'],
                ['key' => 'lender', 'label' => 'Bank / Lender'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'disb_date', 'label' => 'Disbursed Date'],
                ['key' => 'disb_amt', 'label' => 'Disbursed Amt'],
                ['key' => 'disb_payin_amt', 'label' => 'Expected Pay-in'],
                ['key' => 'actual_payin_amt', 'label' => 'Received Pay-in'],
                ['key' => 'payout_amt', 'label' => 'Pending Pay-in'],
                ['key' => 'pending_days', 'label' => 'Ageing'],
                ['key' => 'payin_status', 'label' => 'Pay-in Status', 'badge' => true],
            ],
            'rows' => $rows,
        ];
    }

    protected function payoutPending(User $user, array $scopeIds, array $range, array $filters): array
    {
        $payouts = GoalPayout::query()
            ->with(['loanCase.orgUnit', 'loanCase.owner:id,name', 'loanCase.lead:id,channel_partner,source', 'receipts'])
            ->where('status', '!=', 'Paid')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->latest('created_at')
            ->limit(2000)
            ->get()
            ->filter(function ($p) {
                $case = $p->loanCase;
                if (! $case || $case->isNoPayoutSource()) {
                    return false;
                }
                $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
                $payable = (float) ($p->expected_amount ?? 0);
                if ($payable <= 0) {
                    $payable = (float) ($mis['payout_amt'] ?? $mis['payout_amount'] ?? 0);
                }
                $paid = max((float) ($p->received_amount ?? 0), (float) ($p->receipts?->sum('amount') ?? 0));
                return ($payable - $paid) > 0.01;
            })
            ->values();

        $bmIds = $payouts->map(fn ($p) => $p->loanCase?->branch_manager_id)->filter()->unique()->values()->all();
        $bmNames = ! empty($bmIds) ? User::query()->whereIn('id', $bmIds)->pluck('name', 'id')->all() : [];
        $branchIds = $payouts->map(fn ($p) => $p->loanCase?->goal_org_unit_id)->filter()->unique()->values()->all();
        $branchBmNames = ! empty($branchIds)
            ? User::query()->where('crm_role_type', 8)->whereIn('goal_org_unit_id', $branchIds)->pluck('name', 'goal_org_unit_id')->all()
            : [];

        $totalPayable = 0.0;
        $totalPaid = 0.0;
        $totalPending = 0.0;
        $byBranch = [];

        $rows = $payouts->take(500)->map(function ($p) use (&$totalPayable, &$totalPaid, &$totalPending, &$byBranch, $bmNames, $branchBmNames) {
            $case = $p->loanCase;
            $mis = is_array($case?->branch_mis) ? $case->branch_mis : [];
            $branch = $case?->orgUnit?->name ?: '—';
            $payable = (float) ($p->expected_amount ?? 0);
            if ($payable <= 0) {
                $payable = (float) ($mis['payout_amt'] ?? $mis['payout_amount'] ?? 0);
            }
            $paid = max((float) ($p->received_amount ?? 0), (float) ($p->receipts?->sum('amount') ?? 0));
            $pending = max(0.0, round($payable - $paid, 2));
            $age = $p->created_at ? (int) $p->created_at->diffInDays(now()) : 0;

            $payoutTo = ($case?->lead?->channel_partner
                ?: ($case?->customer_details['connector']['name'] ?? ($mis['source_name'] ?? '—')));

            $totalPayable += $payable;
            $totalPaid += $paid;
            $totalPending += $pending;
            $byBranch[$branch] = ($byBranch[$branch] ?? 0.0) + $pending;

            return [
                'case_ref' => $case?->case_no ?: '—',
                'customer' => $case?->customer_name ?: '—',
                'payout_to' => $payoutTo,
                'branch' => $branch,
                'branch_manager' => ($case?->branch_manager_id ? ($bmNames[$case->branch_manager_id] ?? null) : null)
                    ?: ($case?->goal_org_unit_id ? ($branchBmNames[$case->goal_org_unit_id] ?? '—') : '—'),
                'assigned_to' => $case?->owner?->name ?: '—',
                'lender' => $case?->lender_name ?: '—',
                'product' => $case?->product ?: '—',
                'disb_payin_amt' => $this->money($payable),
                'actual_payin_amt' => $this->money($paid),
                'payout_amt' => $this->money($pending),
                'pending_days' => $age,
                'status' => $p->status ?: 'Pending',
                '_link' => $case ? route('goal.cases.show', $case) : '#',
            ];
        })->values()->all();

        arsort($byBranch);
        $topBranches = array_slice($byBranch, 0, 10, true);

        return [
            'kpis' => [
                ['label' => 'Pending Payouts', 'value' => number_format($payouts->count()), 'tone' => 'orange'],
                ['label' => 'Total Payable', 'value' => $this->money($totalPayable), 'tone' => 'purple'],
                ['label' => 'Paid So Far', 'value' => $this->money($totalPaid), 'tone' => 'green'],
                ['label' => 'Pending Amount', 'value' => $this->money($totalPending), 'tone' => 'rose'],
            ],
            'charts' => [
                [
                    'id' => 'payoutPendingBranch',
                    'type' => 'bar',
                    'title' => 'Pending Payout by Branch',
                    'labels' => array_keys($topBranches),
                    'datasets' => [[
                        'label' => 'Pending Payout',
                        'data' => array_values($topBranches),
                        'backgroundColor' => '#d97706',
                    ]],
                ],
            ],
            'columns' => [
                ['key' => 'case_ref', 'label' => 'Case ID', 'link' => true],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'payout_to', 'label' => 'Payout To'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'branch_manager', 'label' => 'Branch Manager'],
                ['key' => 'assigned_to', 'label' => 'Assigned To'],
                ['key' => 'lender', 'label' => 'Bank / Lender'],
                ['key' => 'product', 'label' => 'Product'],
                ['key' => 'disb_payin_amt', 'label' => 'Payable Amt'],
                ['key' => 'actual_payin_amt', 'label' => 'Paid Amt'],
                ['key' => 'payout_amt', 'label' => 'Pending Amt'],
                ['key' => 'pending_days', 'label' => 'Ageing'],
                ['key' => 'status', 'label' => 'Status', 'badge' => true],
            ],
            'rows' => $rows,
        ];
    }

    protected function payoutAgeing(User $user, array $scopeIds, array $range, array $filters): array
    {
        $payouts = GoalPayout::query()
            ->with(['loanCase.orgUnit', 'loanCase.owner:id,name', 'loanCase.lead:id,channel_partner', 'loanCase.accountsItems.payinReceipts', 'receipts'])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->latest()
            ->limit(3000)
            ->get();

        $paid = $payouts->where('status', 'Paid');
        $pending = $payouts->whereIn('status', ['Eligible', 'Processing']);
        $hold = $payouts->where('status', 'On Hold');

        $buckets = ['0-7' => 0, '8-15' => 0, '16-30' => 0, '31-60' => 0, '60+' => 0];
        $rows = $payouts->take(500)->map(function ($p) use (&$buckets) {
            $due = $p->created_at?->copy()->addDays(7) ?? now();
            $age = $p->status === 'Paid' ? 0 : $due->diffInDays(now(), false);
            $age = max(0, (int) $age);
            if ($p->status !== 'Paid') {
                if ($age <= 7) {
                    $buckets['0-7']++;
                } elseif ($age <= 15) {
                    $buckets['8-15']++;
                } elseif ($age <= 30) {
                    $buckets['16-30']++;
                } elseif ($age <= 60) {
                    $buckets['31-60']++;
                } else {
                    $buckets['60+']++;
                }
            }
            $received = (float) $p->received_amount;
            $expected = (float) $p->expected_amount;
            $case = $p->loanCase;
            $cd = is_array($case?->customer_details) ? $case->customer_details : [];
            $payee = trim((string) data_get($cd, 'connector.name', ''))
                ?: trim((string) ($case?->lead?->channel_partner ?? ''))
                ?: trim((string) ($case?->owner?->name ?? ''))
                ?: '—';

            $acc = $case?->accountsItems?->sortByDesc('id')->first();
            $revenue = (float) ($acc?->payinReceipts?->sum('amount') ?? 0);
            if ($revenue <= 0) {
                $revenue = (float) ($acc?->invoice_taxable_amount ?? 0);
            }
            if ($revenue <= 0 && $acc) {
                $revenue = round((float) $acc->bank_loan_amount * ((float) $acc->payin_pct_verified / 100), 2);
            }
            $netRevenue = max(0, $revenue - $received);

            return [
                'payout_id' => 'PO-'.$p->id,
                'case_ref' => $case?->case_no ?: '—',
                'customer' => $case?->customer_name ?: '—',
                'payee' => $payee,
                'branch' => $case?->orgUnit?->name ?: '—',
                'revenue' => $this->money($revenue),
                'expected' => $this->money($expected),
                'received' => $this->money($received),
                'pending' => $this->money(max(0, $expected - $received)),
                'net_revenue' => $this->money($netRevenue),
                'ageing' => $p->status === 'Paid' ? 0 : $age,
                'status' => $p->status,
                'hold_reason' => $p->exception_reason ?: '—',
                '_link' => $case ? route('goal.cases.show', $case) : '#',
            ];
        })->values()->all();

        return [
            'kpis' => [
                ['label' => 'Total Payout Amount', 'value' => $this->money((float) $payouts->sum('expected_amount')), 'tone' => 'blue'],
                ['label' => 'Payout Paid', 'value' => $this->money((float) $paid->sum('received_amount')), 'tone' => 'green'],
                ['label' => 'Payout Pending', 'value' => $this->money((float) $pending->sum(fn ($p) => max(0, (float) $p->expected_amount - (float) $p->received_amount))), 'tone' => 'amber'],
                ['label' => 'On Hold', 'value' => $this->money((float) $hold->sum('expected_amount')), 'tone' => 'rose'],
                ['label' => 'Overdue (16+ days)', 'value' => number_format($buckets['16-30'] + $buckets['31-60'] + $buckets['60+']), 'tone' => 'orange'],
            ],
            'charts' => [
                ['id' => 'payBuckets', 'type' => 'bar', 'title' => 'Payout Ageing Buckets', 'labels' => array_keys($buckets), 'datasets' => [['label' => 'Count', 'data' => array_values($buckets), 'backgroundColor' => ['#16a34a', '#84cc16', '#f59e0b', '#f97316', '#e11d48']]]],
                ['id' => 'payStatus', 'type' => 'doughnut', 'title' => 'Payout Status', 'labels' => ['Paid', 'Pending', 'Hold'], 'datasets' => [['data' => [$paid->count(), $pending->count(), $hold->count()], 'backgroundColor' => ['#16a34a', '#f59e0b', '#e11d48']]]],
            ],
            'columns' => [
                ['key' => 'payout_id', 'label' => 'Payout ID'],
                ['key' => 'case_ref', 'label' => 'Case Reference'],
                ['key' => 'customer', 'label' => 'Customer'],
                ['key' => 'payee', 'label' => 'Payout To'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'revenue', 'label' => 'Revenue (Pay-in)'],
                ['key' => 'expected', 'label' => 'Payout Amount'],
                ['key' => 'received', 'label' => 'Payout Done'],
                ['key' => 'pending', 'label' => 'Pending'],
                ['key' => 'net_revenue', 'label' => 'Net Revenue'],
                ['key' => 'ageing', 'label' => 'Ageing Days'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'hold_reason', 'label' => 'Hold Reason'],
            ],
            'rows' => $rows,
            'search_keys' => ['payout_id', 'case_ref', 'customer', 'payee', 'branch', 'status'],
            'link_key' => '_link',
        ];
    }

    protected function targetVsAchievement(User $user, array $scopeIds, array $range, array $filters): array
    {
        // Achieved comes from stored GoalTarget.actual (updated when splits post / sync command).
        // Do not recompute on every MIS page load — that can blank the report under load.

        $startYm = $range['start']->format('Y-m');
        $endYm = $range['end']->format('Y-m');
        // Include next month so legacy “default next month” targets still appear in FY-to-date views.
        try {
            $endYmInclusive = $range['end']->copy()->addMonthNoOverflow()->format('Y-m');
        } catch (\Throwable) {
            $endYmInclusive = $endYm;
        }

        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);
        $isGlobal = $user->isSuperAdmin() || in_array((int) ($user->crm_role_type ?? -1), [0, 1, 2, 3, 4, 5], true);
        $isSales = in_array($roleKey, ['sm', 'jsm', 'ssm', 'vrm'], true) && ! $isGlobal;
        $teamIds = array_values(array_unique(array_map('intval', $user->goalTeamUserIds())));
        if (! in_array((int) $user->id, $teamIds, true)) {
            $teamIds[] = (int) $user->id;
        }

        $applyScope = function ($q) use ($scopeIds, $isGlobal, $isSales, $teamIds, $user) {
            if ($scopeIds === [-1]) {
                $q->whereRaw('1 = 0');

                return;
            }
            if ($isGlobal) {
                return;
            }
            if ($isSales) {
                $q->whereIn('user_id', $teamIds ?: [(int) $user->id]);

                return;
            }
            // RD / CD / BM: own + downline employee targets, plus org-unit targets in their org scope.
            $q->where(function ($qq) use ($scopeIds, $teamIds) {
                $qq->whereIn('user_id', $teamIds ?: [-1]);
                if ($scopeIds !== []) {
                    $qq->orWhere(function ($orgQ) use ($scopeIds) {
                        $orgQ->whereNull('user_id')->whereIn('goal_org_unit_id', $scopeIds);
                    });
                }
            });
        };

        $targets = GoalTarget::query()
            ->with(['user:id,name,goal_org_unit_id', 'user.orgUnit:id,name', 'orgUnit:id,name'])
            ->tap($applyScope)
            ->where(function ($q) use ($startYm, $endYmInclusive, $range) {
                $q->whereBetween('period', [$startYm, $endYmInclusive])
                    ->orWhereBetween('created_at', [$range['start'], $range['end']]);
            })
            ->orderBy('period')
            ->limit(500)
            ->get();

        if ($targets->isEmpty()) {
            $targets = GoalTarget::query()
                ->with(['user:id,name,goal_org_unit_id', 'user.orgUnit:id,name', 'orgUnit:id,name'])
                ->tap($applyScope)
                ->latest()
                ->limit(200)
                ->get();
        }

        // Fresh actuals after repair/recompute (reload from DB).
        $targets->each->refresh();

        $rows = $targets->map(function ($t) {
            $assigned = (float) $t->effectiveTarget();
            $actual = (float) $t->actual;
            $pct = $assigned > 0 ? round(($actual / $assigned) * 100, 1) : 0;

            return [
                'owner' => $t->user?->name ?: ($t->orgUnit?->name ?: '—'),
                'metric' => ucfirst((string) $t->metric),
                'branch' => $t->orgUnit?->name ?: ($t->user?->orgUnit?->name ?: '—'),
                'period' => $t->period,
                'target' => $this->money($assigned),
                'achieved' => $this->money($actual),
                'remaining' => $this->money(max(0, $assigned - $actual)),
                'achievement' => $pct.'%',
                'status' => $t->status,
                '_pct' => $pct,
                '_target' => round($assigned, 2),
                '_achieved' => round($actual, 2),
            ];
        })->values()->all();

        $totalTarget = $targets->sum(fn ($t) => (float) $t->effectiveTarget());
        $totalActual = (float) $targets->sum(fn ($t) => (float) $t->actual);
        $above = collect($rows)->where('_pct', '>=', 100)->count();
        $below = collect($rows)->where('_pct', '<', 100)->count();

        return [
            'kpis' => [
                ['label' => 'Assigned Target', 'value' => $this->money($totalTarget), 'tone' => 'blue'],
                ['label' => 'Achieved', 'value' => $this->money($totalActual), 'tone' => 'green'],
                ['label' => 'Remaining', 'value' => $this->money(max(0, $totalTarget - $totalActual)), 'tone' => 'amber'],
                ['label' => 'Achievement %', 'value' => ($totalTarget > 0 ? round(($totalActual / $totalTarget) * 100, 1) : 0).'%', 'tone' => 'teal'],
                ['label' => 'Above Target', 'value' => number_format($above), 'tone' => 'green'],
                ['label' => 'Below Target', 'value' => number_format($below), 'tone' => 'rose'],
            ],
            'charts' => [
                ['id' => 'tgtBars', 'type' => 'bar', 'title' => 'Target vs Achievement', 'labels' => array_column(array_slice($rows, 0, 8), 'owner'), 'datasets' => [
                    ['label' => 'Target', 'data' => array_column(array_slice($rows, 0, 8), '_target'), 'backgroundColor' => '#94a3b8'],
                    ['label' => 'Achieved', 'data' => array_column(array_slice($rows, 0, 8), '_achieved'), 'backgroundColor' => '#0d9488'],
                ]],
            ],
            'columns' => [
                ['key' => 'owner', 'label' => 'Employee / Branch'],
                ['key' => 'metric', 'label' => 'Metric'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'period', 'label' => 'Period'],
                ['key' => 'target', 'label' => 'Target'],
                ['key' => 'achieved', 'label' => 'Achieved'],
                ['key' => 'remaining', 'label' => 'Remaining'],
                ['key' => 'achievement', 'label' => 'Achievement %'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'search_keys' => ['owner', 'branch', 'metric', 'period'],
        ];
    }

    protected function hierarchyPerformance(User $user, array $scopeIds, array $range, array $filters): array
    {
        $units = GoalOrgUnit::query()->orderBy('name')->get(['id', 'name', 'type', 'parent_id']);
        $branches = $units->where('type', GoalOrgUnit::TYPE_BRANCH)
            ->when($scopeIds !== [] && $scopeIds !== [-1], fn ($c) => $c->whereIn('id', $scopeIds))
            ->values();

        $cases = $this->casesBase($user, $scopeIds, $filters)
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->with('disbursements')
            ->get(['id', 'goal_org_unit_id', 'status', 'owner_id']);
        $leads = $this->leadsBase($user, $scopeIds, $filters)
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->get(['id', 'goal_org_unit_id']);

        $rows = [];
        foreach ($branches as $b) {
            $cluster = $units->firstWhere('id', $b->parent_id);
            $region = $cluster ? $units->firstWhere('id', $cluster->parent_id) : null;
            $bCases = $cases->where('goal_org_unit_id', $b->id);
            $disbAmt = $bCases->sum(fn ($c) => (float) $c->disbursements->where('status', 'Verified')->sum('amount'));
            $rows[] = [
                'region' => $region?->name ?: '—',
                'cluster' => $cluster?->name ?: '—',
                'branch' => $b->name,
                'leads' => $leads->where('goal_org_unit_id', $b->id)->count(),
                'cases' => $bCases->count(),
                'disbursed' => $bCases->where('status', 'Disbursed')->count(),
                'disbursed_amount' => $this->money($disbAmt),
            ];
        }

        return [
            'kpis' => [
                ['label' => 'Regions', 'value' => number_format($units->where('type', GoalOrgUnit::TYPE_REGION)->count()), 'tone' => 'blue'],
                ['label' => 'Clusters', 'value' => number_format($units->where('type', GoalOrgUnit::TYPE_CLUSTER)->count()), 'tone' => 'indigo'],
                ['label' => 'Branches', 'value' => number_format($branches->count()), 'tone' => 'teal'],
                ['label' => 'Disbursement', 'value' => $this->money((float) $cases->sum(fn ($c) => (float) $c->disbursements->where('status', 'Verified')->sum('amount'))), 'tone' => 'green'],
            ],
            'charts' => [
                ['id' => 'hierBars', 'type' => 'bar', 'title' => 'Branch Cases', 'labels' => array_column(array_slice($rows, 0, 8), 'branch'), 'datasets' => [['label' => 'Cases', 'data' => array_column(array_slice($rows, 0, 8), 'cases'), 'backgroundColor' => '#0891b2']]],
            ],
            'columns' => [
                ['key' => 'region', 'label' => 'Region'],
                ['key' => 'cluster', 'label' => 'Cluster'],
                ['key' => 'branch', 'label' => 'Branch'],
                ['key' => 'leads', 'label' => 'Leads'],
                ['key' => 'cases', 'label' => 'Cases'],
                ['key' => 'disbursed', 'label' => 'Disbursed'],
                ['key' => 'disbursed_amount', 'label' => 'Disbursed Amount'],
            ],
            'rows' => $rows,
            'search_keys' => ['region', 'cluster', 'branch'],
        ];
    }

    protected function lenderPerformance(User $user, array $scopeIds, array $range, array $filters): array
    {
        $apps = GoalBankApplication::query()
            ->with(['loanCase.orgUnit', 'loanCase.disbursements', 'loanCase.sanctions'])
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->whereHas('loanCase', fn ($q) => $this->applyCaseScope($q, $user, $scopeIds, $filters))
            ->limit(5000)
            ->get();

        $grouped = $apps->groupBy(fn ($a) => $a->lender_name ?: 'Unknown');
        $rows = [];
        foreach ($grouped as $lender => $items) {
            $sanctioned = $items->whereIn('status', ['Sanctioned', 'Disbursed'])->count();
            $rejected = $items->where('status', 'Rejected')->count();
            $decided = $sanctioned + $rejected;
            $disbursed = $items->where('status', 'Disbursed')->count();
            $disbAmt = $items->sum(fn ($a) => (float) ($a->loanCase?->disbursements?->where('status', 'Verified')->sum('amount') ?? 0));
            $loginAmt = (float) $items->sum('requested_amount');
            $rows[] = [
                'lender' => $lender,
                'applications' => $items->count(),
                'login_amount' => $this->money($loginAmt),
                'sanctioned' => $sanctioned,
                'rejected' => $rejected,
                'disbursed' => $disbursed,
                'disbursed_amount' => $this->money($disbAmt),
                'approval_rate' => $decided > 0 ? round(($sanctioned / $decided) * 100, 1).'%' : '0%',
            ];
        }
        usort($rows, fn ($a, $b) => $b['applications'] <=> $a['applications']);

        return [
            'kpis' => [
                ['label' => 'Total Lenders', 'value' => number_format($grouped->count()), 'tone' => 'teal'],
                ['label' => 'Applications', 'value' => number_format($apps->count()), 'tone' => 'blue'],
                ['label' => 'Login Amount', 'value' => $this->money((float) $apps->sum('requested_amount')), 'tone' => 'indigo'],
                ['label' => 'Disbursed Amount', 'value' => $this->money((float) array_sum(array_map(fn ($r) => (float) str_replace([',', '₹', ' '], '', $r['disbursed_amount']), $rows))), 'tone' => 'green'],
            ],
            'charts' => [
                ['id' => 'lenderApps', 'type' => 'bar', 'title' => 'Lender-wise Applications', 'labels' => array_column(array_slice($rows, 0, 8), 'lender'), 'datasets' => [['label' => 'Applications', 'data' => array_column(array_slice($rows, 0, 8), 'applications'), 'backgroundColor' => '#475569']]],
            ],
            'columns' => [
                ['key' => 'lender', 'label' => 'Lender Name'],
                ['key' => 'applications', 'label' => 'Applications'],
                ['key' => 'login_amount', 'label' => 'Login Amount'],
                ['key' => 'sanctioned', 'label' => 'Sanctioned'],
                ['key' => 'rejected', 'label' => 'Rejected'],
                ['key' => 'disbursed', 'label' => 'Disbursed'],
                ['key' => 'disbursed_amount', 'label' => 'Disbursed Amount'],
                ['key' => 'approval_rate', 'label' => 'Approval Rate'],
            ],
            'rows' => $rows,
            'search_keys' => ['lender'],
        ];
    }

    /* ---------- helpers ---------- */

    protected function exceptionRow(string $type, ?string $ref, ?string $customer, ?string $branch, $created, $due, string $priority, string $link): array
    {
        $createdAt = $created ? Carbon::parse($created) : null;
        $dueAt = $due ? Carbon::parse($due) : null;

        return [
            'type' => $type,
            'reference' => $ref ?: '—',
            'customer' => $customer ?: '—',
            'branch' => $branch ?: '—',
            'created' => $createdAt?->format('d M Y') ?: '—',
            'due' => $dueAt?->format('d M Y') ?: '—',
            'pending_days' => $createdAt ? (int) $createdAt->diffInDays(now()) : 0,
            'priority' => $priority,
            'status' => 'Open',
            '_link' => $link,
        ];
    }

    protected function scopeIds(User $user, array $filters): array
    {
        return $this->analytics->resolveScopeIds($user, $filters);
    }

    protected function dateRange(array $filters): array
    {
        return $this->analytics->resolveDateRange($filters);
    }

    protected function analyticsScopeLabel(User $user, array $scopeIds): string
    {
        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);

        return $this->analytics->scopeLabel($user, $scopeIds, $roleKey);
    }

    protected function leadsBase(User $user, array $scopeIds, array $filters)
    {
        $q = GoalLoanLead::query()->excludeCampaignDialingContacts();
        if ($scopeIds === [-1]) {
            return $q->whereRaw('1 = 0');
        }
        if ($scopeIds !== []) {
            $q->whereIn('goal_org_unit_id', $scopeIds);
        }
        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);
        // Field sales: only leads assigned to them (not whole branch).
        if (in_array($roleKey, ['sm', 'jsm', 'ssm'], true) && ! $user->isSuperAdmin()) {
            $q->where('assigned_to', (int) $user->id);
        }
        if (! empty($filters['product'])) {
            $q->where('product', $filters['product']);
        }
        if (! empty($filters['branch'])) {
            $q->where('goal_org_unit_id', (int) $filters['branch']);
        }
        if (! empty($filters['owner'])) {
            $q->where('assigned_to', (int) $filters['owner']);
        }

        return $q;
    }

    protected function casesBase(User $user, array $scopeIds, array $filters)
    {
        $q = GoalLoanCase::query();
        $this->applyCaseScope($q, $user, $scopeIds, $filters);

        return $q;
    }

    protected function applyCaseScope($q, User $user, array $scopeIds, array $filters): void
    {
        if ($scopeIds === [-1]) {
            $q->whereRaw('1 = 0');

            return;
        }
        if ($scopeIds !== []) {
            $q->whereIn('goal_org_unit_id', $scopeIds);
        }
        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);
        // Field sales: only own cases.
        if (in_array($roleKey, ['sm', 'jsm', 'ssm'], true) && ! $user->isSuperAdmin()) {
            $q->where('owner_id', (int) $user->id);
        }
        if (! empty($filters['product'])) {
            $q->where('product', $filters['product']);
        }
        if (! empty($filters['branch'])) {
            $q->where('goal_org_unit_id', (int) $filters['branch']);
        }
        if (! empty($filters['owner'])) {
            $q->where('owner_id', (int) $filters['owner']);
        }
    }

    protected function money(float $n): string
    {
        if (abs($n) >= 10000000) {
            return '₹ '.number_format($n / 10000000, 2).' Cr';
        }
        if (abs($n) >= 100000) {
            return '₹ '.number_format($n / 100000, 2).' Lac';
        }

        return '₹ '.number_format($n, 0);
    }

    protected function palette(int $n): array
    {
        $base = ['#0d9488', '#2563eb', '#7c3aed', '#ea580c', '#e11d48', '#0891b2', '#16a34a', '#64748b', '#db2777', '#4f46e5'];
        if ($n <= 0) {
            return ['#e2e8f0'];
        }

        return array_values(array_slice(array_merge($base, $base), 0, $n));
    }
}
