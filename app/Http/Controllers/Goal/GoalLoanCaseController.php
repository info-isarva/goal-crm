<?php

namespace App\Http\Controllers\Goal;

use App\Exports\GoalLoanCasesExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Goal\Concerns\AuthorizesGoal;
use App\Library\MpdfDocument;
use App\Models\GoalCaseTask;
use App\Models\GoalLoanCase;
use App\Models\GoalLoanLead;
use App\Models\GoalLoanLeadEvent;
use App\Models\GoalLoanPurpose;
use App\Models\GoalOrgUnit;
use App\Models\Product;
use App\Models\User;
use App\Services\Goal\GoalCaseAudit;
use App\Services\Goal\GoalCaseRequiredFields;
use App\Services\Goal\GoalDashboardService;
use App\Services\Goal\GoalWorkflow;
use App\Services\Goal\Pd01Service;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GoalLoanCaseController extends Controller
{
    use AuthorizesGoal;

    public function index(Request $request)
    {
        $this->requireGoalPermission('view_loan_cases_guard');

        $request->validate([
            'q' => 'nullable|string|max:150',
            'tab' => 'nullable|string|max:40',
            'module' => 'nullable|string|max:40',
            'branch' => 'nullable|integer',
            'status' => 'nullable|string|max:80',
            'product' => 'nullable|string|max:100',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'per_page' => 'nullable|in:10,25,50,100',
        ]);

        // Drop abandoned Direct/Connector shells (no customer saved) after a grace period.
        $this->purgeEmptyDirectCaseDrafts();

        // Sidebar Loan Processing deep-links → workspace tab when a case is opened
        $moduleMeta = [
            'visits' => [
                'tab' => 'activity',
                'title' => 'Customer Visits & Follow-ups',
                'sub' => 'Open a case to manage visits, tasks and follow-ups.',
                'icon' => 'bi-geo-alt',
            ],
            'activity' => [
                'tab' => 'activity',
                'title' => 'Customer Visits & Follow-ups',
                'sub' => 'Open a case to manage visits, tasks and follow-ups.',
                'icon' => 'bi-geo-alt',
            ],
            'documents' => [
                'tab' => 'documents',
                'title' => 'Documents',
                'sub' => 'Document management and verification — open a case to continue.',
                'icon' => 'bi-file-earmark-text',
            ],
            'lenders' => [
                'tab' => 'lenders',
                'title' => 'Bank Processing',
                'sub' => 'Bank login and lender applications — open a case to continue.',
                'icon' => 'bi-bank',
            ],
            'queries' => [
                'tab' => 'queries',
                'title' => 'Bank Processing',
                'sub' => 'Bank queries and lender follow-ups — open a case to continue.',
                'icon' => 'bi-bank',
            ],
            'sanction' => [
                'tab' => 'sanction',
                'title' => 'Sanction & Disbursement',
                'sub' => 'Sanction and verified disbursement — open a case to continue.',
                'icon' => 'bi-award',
            ],
            'disbursement' => [
                'tab' => 'disbursement',
                'title' => 'Sanction & Disbursement',
                'sub' => 'Sanction and verified disbursement — open a case to continue.',
                'icon' => 'bi-award',
            ],
        ];
        $module = (string) $request->input('module', '');
        // Dedicated module hubs — keep old deep-links working
        if (in_array($module, ['visits', 'activity'], true)) {
            return redirect()->route('goal.visits.index');
        }
        if ($module === 'documents') {
            return redirect()->route('goal.documents.index');
        }
        if (in_array($module, ['lenders', 'queries'], true)) {
            return redirect()->route('goal.bank-processing.index');
        }
        if (in_array($module, ['sanction', 'disbursement'], true)) {
            return redirect()->route('goal.sanction-disbursement.index');
        }
        $moduleView = $moduleMeta[$module] ?? null;
        $workspaceTab = $moduleView['tab'] ?? null;
        if ($workspaceTab) {
            session(['cw_tab' => $workspaceTab]);
        } else {
            session()->forget('cw_tab');
        }

        $scope = $this->scopedOrgIds();
        $tab = $request->input('tab', 'all');
        $pmsOutcome = 'open';

        if ($tab === 'pms_review') {
            $this->requireGoalPermission('pms_review_guard');
        } elseif ($tab === 'accounts_review') {
            $this->requireGoalPermission('accounts_review_guard');
        }

        $baseQuery = GoalLoanCase::query()->with([
            'owner:id,name,job_role,crm_role_type,reports_to_user_id,goal_org_unit_id',
            'orgUnit:id,name',
            'lead:id,ref_no,status,assigned_to',
            'pmsItems:id,goal_loan_case_id,status',
            'accountsItems.payout',
        ]);
        if ($scope !== []) {
            $baseQuery->whereIn('goal_org_unit_id', $scope);
        }
        $this->restrictCasesToAssigneeIfSales($baseQuery);
        // Closed tab lists status=Closed; all other tabs stay on the active journey.
        if ($tab === 'closed') {
            $baseQuery->where('status', 'Closed');
        } else {
            $baseQuery->journeyActive();
        }
        $this->excludeIncompleteCustomerShells($baseQuery);

        // KPI counts (org-scoped + sales owner scope — ignore tab/filters)
        $kpiBase = GoalLoanCase::query();
        if ($scope !== []) {
            $kpiBase->whereIn('goal_org_unit_id', $scope);
        }
        $this->restrictCasesToAssigneeIfSales($kpiBase);
        $kpiBase->journeyActive();
        $this->excludeIncompleteCustomerShells($kpiBase);

        $closedKpiBase = GoalLoanCase::query();
        if ($scope !== []) {
            $closedKpiBase->whereIn('goal_org_unit_id', $scope);
        }
        $this->restrictCasesToAssigneeIfSales($closedKpiBase);
        $closedKpiCount = (clone $closedKpiBase)->where('status', 'Closed')->count();
        $now = now();
        $currentPeriod = (clone $kpiBase)
            ->where('created_at', '>=', $now->copy()->subDays(30))
            ->count();
        $priorPeriod = (clone $kpiBase)
            ->where('created_at', '>=', $now->copy()->subDays(60))
            ->where('created_at', '<', $now->copy()->subDays(30))
            ->count();

        $trendPct = null;
        if ($priorPeriod > 0) {
            $trendPct = round((($currentPeriod - $priorPeriod) / $priorPeriod) * 100, 1);
        } elseif ($currentPeriod > 0) {
            $trendPct = 100.0;
        }

        // BM: only their own Pending BM / Submitted cases.
        // Cluster+: all Pending BM / Cluster / Submitted in org scope.
        $applyPendingApprovalFilter = function ($query) {
            $this->applyPendingReviewScope($query);
        };
        // Case Rejected OR BM reco rejected — PMS outcomes belong under PMS Review.
        $applyRejectedFilter = function ($query) {
            $query->where(function ($q) {
                $q->where('status', 'Rejected')
                    ->orWhere(function ($inner) {
                        $inner->where('status', 'Draft')
                            ->where(function ($reco) {
                                $reco->where('bm_reco->approval_status', 'Rejected')
                                    ->orWhere('bm_reco->status', 'Rejected');
                            });
                    });
            });
        };
        // PMS Review outcomes: open (default) | approved | rejected.
        // Verified cases leave the default open list.
        $pmsOutcome = strtolower(trim((string) $request->input('pms_outcome', 'open')));
        if (! in_array($pmsOutcome, ['open', 'approved', 'rejected'], true)) {
            $pmsOutcome = 'open';
        }
        $applyPmsOpenFilter = function ($query) {
            $query->whereHas(
                'pmsItems',
                fn ($pms) => $pms->whereIn('status', \App\Models\GoalPmsItem::OPEN_LIST_STATUSES)
            );
        };
        $applyPmsApprovedFilter = function ($query) {
            $query->whereHas('pmsItems', fn ($pms) => $pms->where('status', 'Verified'))
                ->whereDoesntHave(
                    'pmsItems',
                    fn ($pms) => $pms->whereIn('status', \App\Models\GoalPmsItem::OPEN_LIST_STATUSES)
                );
        };
        $applyPmsRejectedFilter = function ($query) {
            $query->whereHas('pmsItems', fn ($pms) => $pms->where('status', 'Rejected'));
        };
        $applyPmsReviewFilter = function ($query) use ($pmsOutcome, $applyPmsOpenFilter, $applyPmsApprovedFilter, $applyPmsRejectedFilter) {
            if ($pmsOutcome === 'approved') {
                $applyPmsApprovedFilter($query);
            } elseif ($pmsOutcome === 'rejected') {
                $applyPmsRejectedFilter($query);
            } else {
                $applyPmsOpenFilter($query);
            }
        };

        // Accounts Review outcomes: open (default) | rejected (Accounts rejected the BM payout request).
        // Only PMS-cleared cases reach Accounts Review; a BM resubmission moves the case back to open.
        $accountsOutcome = strtolower(trim((string) $request->input('accounts_outcome', 'open')));
        if (! in_array($accountsOutcome, ['open', 'rejected'], true)) {
            $accountsOutcome = 'open';
        }
        $applyAccountsReviewFilter = function ($query, string $outcome) {
            $this->applyAccountsReviewScope($query, $outcome);
        };

        $accountsOpenKpi = clone $kpiBase;
        $applyAccountsReviewFilter($accountsOpenKpi, 'open');
        $accountsRejectedKpi = clone $kpiBase;
        $applyAccountsReviewFilter($accountsRejectedKpi, 'rejected');

        $pendingApprovalKpi = clone $kpiBase;
        $applyPendingApprovalFilter($pendingApprovalKpi);
        $rejectedKpi = clone $kpiBase;
        $applyRejectedFilter($rejectedKpi);
        $pmsOpenKpi = clone $kpiBase;
        $applyPmsOpenFilter($pmsOpenKpi);
        $pmsApprovedKpi = clone $kpiBase;
        $applyPmsApprovedFilter($pmsApprovedKpi);
        $pmsRejectedKpi = clone $kpiBase;
        $applyPmsRejectedFilter($pmsRejectedKpi);

        $kpis = [
            'total' => (clone $kpiBase)->count(),
            'in_process' => (clone $kpiBase)->where('status', 'Processing')->count(),
            'pending_approval' => $pendingApprovalKpi->count(),
            'sanctioned' => (clone $kpiBase)->where('status', 'Sanctioned')->count(),
            'disbursed' => (clone $kpiBase)->where('status', 'Disbursed')->count(),
            'pms_review' => $pmsOpenKpi->count(),
            'pms_approved' => $pmsApprovedKpi->count(),
            'pms_rejected' => $pmsRejectedKpi->count(),
            'accounts_review' => $accountsOpenKpi->count(),
            'accounts_rejected' => $accountsRejectedKpi->count(),
            'rejected' => $rejectedKpi->count(),
            'closed' => $closedKpiCount,
            'total_trend_pct' => $trendPct,
        ];

        // Tabs still scope the loaded set; search/branch/status/product/date filter client-side.
        if ($tab === 'closed') {
            // Already scoped to status=Closed above (outside journeyActive).
        } elseif ($tab === 'mine') {
            $baseQuery->where('owner_id', auth()->id());
        } elseif ($tab === 'in_process') {
            $baseQuery->where('status', 'Processing');
        } elseif ($tab === 'pending_approval') {
            $pendingReviewRoles = ['bm', 'cluster', 'rd', 'md', 'ceo'];
            $pendingReviewRoleKey = app(\App\Services\Goal\GoalDashboardService::class)->resolveRoleKey(auth()->user());
            $canPendingReview = auth()->user()->isSuperAdmin()
                || in_array($pendingReviewRoleKey, $pendingReviewRoles, true)
                || in_array((int) (auth()->user()->crm_role_type ?? -1), [0, 4, 5, 6, 7, 8], true);
            if (! $canPendingReview) {
                return redirect()->route('goal.cases.index', ['tab' => 'all']);
            }
            $applyPendingApprovalFilter($baseQuery);
        } elseif ($tab === 'bank_query') {
            $baseQuery->where('status', 'Bank Query');
        } elseif ($tab === 'sanctioned') {
            $baseQuery->where('status', 'Sanctioned');
        } elseif ($tab === 'disbursed') {
            $baseQuery->where('status', 'Disbursed');
        } elseif ($tab === 'pms_review') {
            $applyPmsReviewFilter($baseQuery);
        } elseif ($tab === 'accounts_review') {
            $applyAccountsReviewFilter($baseQuery, $accountsOutcome);
        } elseif ($tab === 'rejected') {
            $applyRejectedFilter($baseQuery);
        }

        // List filters (search / branch / status / product / dates) run client-side
        // on the DataTable so typing and selecting update without a page refresh.

        $perPage = (int) ($request->input('per_page') ?: 25);
        $cases = (clone $baseQuery)
            ->latest('updated_at')
            ->limit(2000)
            ->get();

        // Resolve BM for each case: stored id → owner's manager → default BM for branch
        $resolvedBmIds = [];
        foreach ($cases as $case) {
            $resolvedBmIds[] = $this->resolveCaseBranchManagerId($case);
        }
        $resolvedBmIds = array_values(array_unique(array_filter($resolvedBmIds)));
        $branchManagersById = $resolvedBmIds === []
            ? collect()
            : User::query()
                ->whereIn('id', $resolvedBmIds)
                ->get(['id', 'name', 'job_role', 'crm_role_type'])
                ->keyBy('id');
        $caseBranchManagerIds = [];
        foreach ($cases as $case) {
            $caseBranchManagerIds[$case->id] = $this->resolveCaseBranchManagerId($case);
        }

        $statuses = array_keys(GoalWorkflow::CASE_TRANSITIONS);

        $branches = GoalOrgUnit::query()
            ->ofType('branch')
            ->active()
            ->when($scope !== [], fn ($q) => $q->whereIn('id', $scope))
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->where('product_status', 1)
            ->orderBy('product_name')
            ->get(['id', 'product_name']);

        $canCreate = auth()->user()->hasCrmPermission('edit_case_workspace_guard');
        $createCaseNeedsBranch = $canCreate && $this->directCaseNeedsBranchSelect(auth()->user());

        $tabCounts = [
            'all' => (int) ($kpis['total'] ?? 0),
            'mine' => (clone $kpiBase)->where('owner_id', auth()->id())->count(),
            'in_process' => (int) ($kpis['in_process'] ?? 0),
            'pending_approval' => (int) ($kpis['pending_approval'] ?? 0),
            'bank_query' => (clone $kpiBase)->where('status', 'Bank Query')->count(),
            'sanctioned' => (int) ($kpis['sanctioned'] ?? 0),
            'disbursed' => (int) ($kpis['disbursed'] ?? 0),
            'pms_review' => (int) ($kpis['pms_review'] ?? 0),
            'rejected' => (int) ($kpis['rejected'] ?? 0),
            'closed' => (int) ($kpis['closed'] ?? 0),
        ];
        $tabs = [
            'all' => ['label' => 'All Cases', 'icon' => 'bi-layers', 'count' => $tabCounts['all']],
            'mine' => ['label' => 'My Cases', 'icon' => 'bi-person', 'count' => $tabCounts['mine']],
            'in_process' => ['label' => 'Processing', 'icon' => 'bi-hourglass-split', 'count' => $tabCounts['in_process']],
            'pending_approval' => ['label' => 'Pending Review', 'icon' => 'bi-clipboard-check', 'count' => $tabCounts['pending_approval']],
            'bank_query' => ['label' => 'Bank Query', 'icon' => 'bi-bank', 'count' => $tabCounts['bank_query']],
            'sanctioned' => ['label' => 'Sanctioned', 'icon' => 'bi-check-circle', 'count' => $tabCounts['sanctioned']],
            'disbursed' => ['label' => 'Disbursed', 'icon' => 'bi-coin', 'count' => $tabCounts['disbursed']],
            'pms_review' => ['label' => 'PMS Review', 'icon' => 'bi-shield-check', 'count' => $tabCounts['pms_review']],
            'rejected' => ['label' => 'Rejected', 'icon' => 'bi-x-circle', 'count' => $tabCounts['rejected']],
            'closed' => ['label' => 'Closed / Lost', 'icon' => 'bi-slash-circle', 'count' => $tabCounts['closed']],
        ];

        // Module hubs: focused KPIs + per-row progress (still opens case workspace tabs)
        $moduleKpis = null;
        $caseModuleStats = [];
        if ($workspaceTab === 'documents') {
            $docRows = (clone $kpiBase)->get(['id', 'customer_details']);
            $moduleKpis = [
                'cases' => $docRows->count(),
                'pending' => 0,
                'verified' => 0,
                'rejected' => 0,
                'missing' => 0,
            ];
            foreach ($docRows as $row) {
                $stats = $this->summarizeCaseDocuments($row);
                $moduleKpis['pending'] += $stats['pending'];
                $moduleKpis['verified'] += $stats['verified'];
                $moduleKpis['rejected'] += $stats['rejected'];
                $moduleKpis['missing'] += $stats['missing'];
            }
            foreach ($cases as $case) {
                $caseModuleStats[$case->id] = $this->summarizeCaseDocuments($case);
            }
        } elseif (in_array($workspaceTab, ['lenders', 'queries'], true)) {
            $appBase = \App\Models\GoalBankApplication::query()
                ->whereHas('loanCase', function ($q) use ($scope) {
                    if ($scope !== []) {
                        $q->whereIn('goal_org_unit_id', $scope);
                    }
                });
            $queryBase = \App\Models\GoalBankQuery::query()
                ->whereHas('loanCase', function ($q) use ($scope) {
                    if ($scope !== []) {
                        $q->whereIn('goal_org_unit_id', $scope);
                    }
                });
            $moduleKpis = [
                'applications' => (clone $appBase)->count(),
                'login' => (clone $appBase)->where('status', 'Bank Login')->count(),
                'processing' => (clone $appBase)->where('status', 'Processing')->count(),
                'queries' => (clone $queryBase)->where('status', '!=', 'Resolved')->count(),
                'sanctioned' => (clone $appBase)->where('status', 'Sanctioned')->count(),
            ];
            $cases->loadCount([
                'bankApplications',
                'bankQueries as open_queries_count' => fn ($q) => $q->where('status', '!=', 'Resolved'),
            ]);
            foreach ($cases as $case) {
                $caseModuleStats[$case->id] = [
                    'applications' => (int) ($case->bank_applications_count ?? 0),
                    'open_queries' => (int) ($case->open_queries_count ?? 0),
                ];
            }
        } elseif (in_array($workspaceTab, ['sanction', 'disbursement'], true)) {
            $moduleKpis = [
                'sanctioned_cases' => (clone $kpiBase)->where('status', 'Sanctioned')->count(),
                'disbursed_cases' => (clone $kpiBase)->where('status', 'Disbursed')->count(),
                'active_sanctions' => \App\Models\GoalSanction::query()
                    ->where('status', 'Active')
                    ->whereHas('loanCase', function ($q) use ($scope) {
                        if ($scope !== []) {
                            $q->whereIn('goal_org_unit_id', $scope);
                        }
                    })->count(),
                'pending_disb' => \App\Models\GoalDisbursement::query()
                    ->whereNull('verified_at')
                    ->where('status', 'Pending Verification')
                    ->whereHas('loanCase', function ($q) use ($scope) {
                        if ($scope !== []) {
                            $q->whereIn('goal_org_unit_id', $scope);
                        }
                    })->count(),
                'verified_disb' => \App\Models\GoalDisbursement::query()
                    ->whereNotNull('verified_at')
                    ->whereHas('loanCase', function ($q) use ($scope) {
                        if ($scope !== []) {
                            $q->whereIn('goal_org_unit_id', $scope);
                        }
                    })->count(),
            ];
            $cases->load(['sanctions' => fn ($q) => $q->latest(), 'disbursements']);
            foreach ($cases as $case) {
                $active = $case->sanctions->firstWhere('status', 'Active');
                $verified = (float) $case->disbursements->whereNotNull('verified_at')->sum('amount');
                $pending = (float) $case->disbursements
                    ->whereNull('verified_at')
                    ->where('status', 'Pending Verification')
                    ->sum('amount');
                $caseModuleStats[$case->id] = [
                    'sanction_amount' => $active?->sanction_amount ?? $case->sanction_amount,
                    'verified_disb' => $verified,
                    'pending_disb' => $pending,
                ];
            }
        }

        $authUser = auth()->user();
        $authJob = strtolower(trim((string) ($authUser?->job_role ?? '')));
        $hideBranchFilter = (int) ($authUser?->crm_role_type ?? -1) === 8
            || in_array($authJob, ['bm', 'branch_manager'], true);

        // Pending Review tab: BM, Cluster Head, RD, MD/CEO, Super Admin
        $authRoleKey = app(\App\Services\Goal\GoalDashboardService::class)->resolveRoleKey($authUser);
        $showPendingReviewTab = $authUser->isSuperAdmin()
            || in_array($authRoleKey, ['bm', 'cluster', 'rd', 'md', 'ceo'], true)
            || in_array((int) ($authUser->crm_role_type ?? -1), [0, 4, 5, 6, 7, 8], true);

        return view('goal.cases.index', compact(
            'cases',
            'kpis',
            'statuses',
            'branches',
            'products',
            'canCreate',
            'createCaseNeedsBranch',
            'tab',
            'tabs',
            'perPage',
            'branchManagersById',
            'caseBranchManagerIds',
            'module',
            'moduleView',
            'workspaceTab',
            'moduleKpis',
            'caseModuleStats',
            'hideBranchFilter',
            'showPendingReviewTab',
            'pmsOutcome',
            'accountsOutcome'
        ));
    }

    /**
     * Accounts Review list scope. Only PMS-cleared cases reach Accounts.
     * open: payout request not rejected · rejected: Accounts rejected the BM payout request.
     */
    protected function applyAccountsReviewScope($query, string $outcome = 'open'): void
    {
        $query->whereHas('accountsItems', function ($q) use ($outcome) {
            app(\App\Services\Goal\GoalAccountsQueueService::class)->restrictToPmsCleared($q);
            if ($outcome === 'rejected') {
                $q->where('payout_request_status', 'Rejected');
            } else {
                $q->where(fn ($s) => $s->whereNull('payout_request_status')
                    ->orWhere('payout_request_status', '!=', 'Rejected'));
            }
        });
    }

    public function export(Request $request): StreamedResponse|BinaryFileResponse|\Illuminate\Http\Response
    {
        $this->requireGoalPermission('view_loan_cases_guard');

        $request->validate([
            'format' => 'nullable|in:pdf,excel,csv',
            'q' => 'nullable|string|max:150',
            'tab' => 'nullable|string|max:40',
            'branch' => 'nullable|integer',
            'status' => 'nullable|string|max:80',
            'product' => 'nullable|string|max:100',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $format = $request->input('format', 'csv');
        $scope = $this->scopedOrgIds();
        $tab = $request->input('tab', 'all');

        $baseQuery = GoalLoanCase::query()->with([
            'owner:id,name',
            'orgUnit:id,name',
        ]);
        if ($scope !== []) {
            $baseQuery->whereIn('goal_org_unit_id', $scope);
        }
        $this->restrictCasesToAssigneeIfSales($baseQuery);
        if ($tab === 'closed') {
            $baseQuery->where('status', 'Closed');
        } else {
            $baseQuery->journeyActive();
        }
        $this->excludeIncompleteCustomerShells($baseQuery);

        if ($tab === 'mine') {
            $baseQuery->where('owner_id', auth()->id());
        } elseif ($tab === 'closed') {
            // Already scoped above.
        } elseif (! $request->filled('status')) {
            if ($tab === 'in_process') {
                $baseQuery->where('status', 'Processing');
            } elseif ($tab === 'pending_approval') {
                $this->applyPendingReviewScope($baseQuery);
            } elseif ($tab === 'bank_query') {
                $baseQuery->where('status', 'Bank Query');
            } elseif ($tab === 'sanctioned') {
                $baseQuery->where('status', 'Sanctioned');
            } elseif ($tab === 'disbursed') {
                $baseQuery->where('status', 'Disbursed');
            } elseif ($tab === 'pms_review') {
                $pmsOutcomeExport = strtolower(trim((string) $request->input('pms_outcome', 'open')));
                if ($pmsOutcomeExport === 'approved') {
                    $baseQuery->whereHas('pmsItems', fn ($pms) => $pms->where('status', 'Verified'))
                        ->whereDoesntHave(
                            'pmsItems',
                            fn ($pms) => $pms->whereIn('status', \App\Models\GoalPmsItem::OPEN_LIST_STATUSES)
                        );
                } elseif ($pmsOutcomeExport === 'rejected') {
                    $baseQuery->whereHas('pmsItems', fn ($pms) => $pms->where('status', 'Rejected'));
                } else {
                    $baseQuery->whereHas(
                        'pmsItems',
                        fn ($pms) => $pms->whereIn('status', \App\Models\GoalPmsItem::OPEN_LIST_STATUSES)
                    );
                }
            } elseif ($tab === 'accounts_review') {
                $this->applyAccountsReviewScope(
                    $baseQuery,
                    $request->input('accounts_outcome') === 'rejected' ? 'rejected' : 'open'
                );
            } elseif ($tab === 'rejected') {
                $baseQuery->where(function ($q) {
                    $q->where('status', 'Rejected')
                        ->orWhere(function ($inner) {
                            $inner->where('status', 'Draft')
                                ->where(function ($reco) {
                                    $reco->where('bm_reco->approval_status', 'Rejected')
                                        ->orWhere('bm_reco->status', 'Rejected');
                                });
                        });
                });
            }
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $baseQuery->where(function ($inner) use ($q) {
                $inner->where('case_no', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status')) {
            $status = (string) $request->input('status');
            if ($status === 'Reco Rejected') {
                $baseQuery->where('status', 'Draft')
                    ->where(function ($reco) {
                        $reco->where('bm_reco->approval_status', 'Rejected')
                            ->orWhere('bm_reco->status', 'Rejected');
                    });
            } else {
                $baseQuery->where('status', $status);
            }
        }
        if ($request->filled('branch')) {
            $baseQuery->where('goal_org_unit_id', (int) $request->input('branch'));
        }
        if ($request->filled('product')) {
            $baseQuery->where('product', $request->input('product'));
        }
        if ($request->filled('date_from')) {
            $baseQuery->whereDate('updated_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $baseQuery->whereDate('updated_at', '<=', $request->input('date_to'));
        }

        $cases = $baseQuery->latest('updated_at')->limit(5000)->get();
        $headings = [
            'Case No', 'Customer', 'Mobile', 'Product', 'Status',
            'Loan Amount', 'Branch', 'Owner', 'Updated At',
        ];
        $rows = [];
        foreach ($cases as $case) {
            $rows[] = [
                $case->case_no,
                $case->customer_name,
                $case->mobile,
                $case->product,
                $case->status,
                $case->loan_amount,
                $case->orgUnit?->name,
                $case->owner?->name,
                optional($case->updated_at)->format('Y-m-d H:i'),
            ];
        }

        $stamp = now()->format('Ymd-His');

        if ($format === 'pdf') {
            return MpdfDocument::fromView(
                'goal.cases.exports.cases-pdf',
                compact('headings', 'rows'),
                'loan-cases-'.$stamp.'.pdf',
                true,
                'A4-L'
            );
        }

        if ($format === 'excel') {
            return Excel::download(
                new GoalLoanCasesExport($rows, $headings),
                'loan-cases-'.$stamp.'.xlsx',
                ExcelWriter::XLSX
            );
        }

        return Excel::download(
            new GoalLoanCasesExport($rows, $headings),
            'loan-cases-'.$stamp.'.csv',
            ExcelWriter::CSV
        );
    }

    /**
     * Aggregate document checklist progress for a case (customer_details.documents).
     * Checklist-first: "received" means recorded (optional file), not upload-required.
     *
     * @return array{total:int,required:int,received:int,uploaded:int,pending:int,verified:int,rejected:int,missing:int,label:string}
     */
    protected function summarizeCaseDocuments(GoalLoanCase $case): array
    {
        $docs = collect(data_get($case->customer_details, 'documents', []) ?: []);
        $received = $docs->filter(fn ($d) => \App\Services\Goal\GoalDocumentCatalog::isReceived(is_array($d) ? $d : []))->count();
        $uploaded = $docs->filter(fn ($d) => ! empty($d['path'] ?? null) || ! empty($d['storage_path'] ?? null))->count();
        $pending = $docs->filter(function ($d) {
            $row = is_array($d) ? $d : [];
            $st = \App\Services\Goal\GoalDocumentCatalog::normalizeStatus($row);

            return $st === 'Pending' && \App\Services\Goal\GoalDocumentCatalog::isReceived($row);
        })->count();
        $verified = $docs->where('status', 'Verified')->count();
        $rejected = $docs->where('status', 'Rejected')->count();
        $mandatory = $docs->filter(fn ($d) => ! empty($d['mandatory']))->count();
        $mandatoryReceived = $docs->filter(function ($d) {
            $row = is_array($d) ? $d : [];

            return ! empty($row['mandatory']) && \App\Services\Goal\GoalDocumentCatalog::isReceived($row);
        })->count();
        $missing = max(0, $mandatory - $mandatoryReceived);
        $total = $docs->count();
        $label = $total === 0
            ? 'No checklist'
            : ($missing > 0
                ? $missing.' missing'
                : ($pending > 0 ? $pending.' pending' : ($rejected > 0 ? $rejected.' rejected' : 'Complete')));

        return [
            'total' => $total,
            'required' => $mandatory,
            'received' => $received,
            'uploaded' => $uploaded,
            'pending' => $pending,
            'verified' => $verified,
            'rejected' => $rejected,
            'missing' => $missing,
            'label' => $label,
        ];
    }

    /**
     * Case document checklist as stored (staff add items; nothing auto-required from catalog).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function ensureDocumentChecklist(GoalLoanCase $case): array
    {
        $details = is_array($case->customer_details) ? $case->customer_details : [];

        return array_values($details['documents'] ?? []);
    }

    /**
     * Prefer stored BM on case details, else the assignee's reports_to manager,
     * else the default BM for the case branch.
     */
    protected function resolveCaseBranchManagerId(GoalLoanCase $case): ?int
    {
        $stored = (int) data_get($case->customer_details, 'branch_manager_id');
        if ($stored > 0) {
            return $stored;
        }

        $ownerReportsTo = (int) ($case->owner?->reports_to_user_id ?? 0);
        if ($ownerReportsTo > 0) {
            return $ownerReportsTo;
        }

        $bm = $this->defaultBmForBranch($case->goal_org_unit_id, $this->scopedOrgIds());

        return $bm?->id ? (int) $bm->id : null;
    }

    /**
     * Pending Review list/KPI scope.
     * BM sees only Pending BM / Submitted cases assigned to them.
     * Cluster+ sees all Pending BM / Cluster / Submitted in org scope.
     */
    protected function applyPendingReviewScope($query, ?User $user = null): void
    {
        $user = $user ?: auth()->user();
        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);
        $isBm = $roleKey === 'bm'
            || (int) ($user->crm_role_type ?? -1) === 8
            || in_array(strtolower(trim((string) ($user->job_role ?? ''))), ['bm', 'branch_manager'], true);

        $statuses = $isBm
            ? ['Pending BM', 'Submitted']
            : ['Pending BM', 'Pending Cluster', 'Submitted'];

        $query->where(function ($q) use ($statuses) {
            $q->whereIn('bm_reco->approval_status', $statuses)
                ->orWhereIn('bm_reco->status', $statuses);
        });

        if (! $isBm) {
            return;
        }

        $bmId = (int) $user->id;
        $branchId = (int) ($user->goal_org_unit_id ?? 0);
        $query->where(function ($q) use ($bmId, $branchId) {
            $q->where('customer_details->branch_manager_id', $bmId)
                ->orWhere('customer_details->branch_manager_id', (string) $bmId)
                ->orWhere(function ($fallback) use ($bmId) {
                    $fallback->where(function ($emptyBm) {
                        $emptyBm->whereNull('customer_details->branch_manager_id')
                            ->orWhere('customer_details->branch_manager_id', '')
                            ->orWhere('customer_details->branch_manager_id', 0)
                            ->orWhere('customer_details->branch_manager_id', '0');
                    })->whereHas('owner', fn ($o) => $o->where('reports_to_user_id', $bmId));
                });

            if ($branchId > 0) {
                $q->orWhere(function ($branchBm) use ($bmId, $branchId) {
                    $branchBm->where('goal_org_unit_id', $branchId)
                        ->where(function ($emptyBm) {
                            $emptyBm->whereNull('customer_details->branch_manager_id')
                                ->orWhere('customer_details->branch_manager_id', '')
                                ->orWhere('customer_details->branch_manager_id', 0)
                                ->orWhere('customer_details->branch_manager_id', '0');
                        })
                        ->where(function ($noOwnerBm) use ($bmId) {
                            $noOwnerBm->whereDoesntHave('owner')
                                ->orWhereHas('owner', fn ($o) => $o->where(function ($r) use ($bmId) {
                                    $r->whereNull('reports_to_user_id')
                                        ->orWhere('reports_to_user_id', 0)
                                        ->orWhere('reports_to_user_id', $bmId);
                                }));
                        });
                });
            }
        });
    }

    /**
     * Auto BM / SM / SSM / JSM contacts from people linked to this case
     * (owner + reporting chain + case BM). Keys match bm_reco.contacts.
     *
     * @return array{bm_name:string,bm_mobile:string,sm_name:string,sm_mobile:string,rsm_name:string,rsm_mobile:string,asm_name:string,asm_mobile:string}
     */
    protected function resolveRecommendationContacts(GoalLoanCase $case, ?User $branchManager = null): array
    {
        $slots = ['bm' => null, 'sm' => null, 'ssm' => null, 'jsm' => null];

        $roleKeyOf = static function (?User $u): ?string {
            if (! $u) {
                return null;
            }
            $type = (int) ($u->crm_role_type ?? -1);
            if (isset(GoalDashboardService::ROLE_KEYS[$type])) {
                $key = GoalDashboardService::ROLE_KEYS[$type];
            } else {
                $key = strtolower(trim((string) ($u->job_role ?? '')));
                if ($key === 'branch_manager') {
                    $key = 'bm';
                }
            }

            return in_array($key, ['bm', 'sm', 'ssm', 'jsm'], true) ? $key : null;
        };

        $bm = $branchManager;
        if (! $bm) {
            $bmId = $this->resolveCaseBranchManagerId($case);
            $bm = $bmId
                ? User::query()->find($bmId, ['id', 'name', 'mobile', 'job_role', 'crm_role_type', 'reports_to_user_id'])
                : null;
        }
        if ($bm) {
            $slots['bm'] = $bm;
        }

        $cursor = $case->relationLoaded('owner')
            ? $case->owner
            : ($case->owner_id
                ? User::query()->find($case->owner_id, ['id', 'name', 'mobile', 'job_role', 'crm_role_type', 'reports_to_user_id'])
                : null);

        $guard = 0;
        while ($cursor && $guard++ < 8) {
            $key = $roleKeyOf($cursor);
            if ($key && empty($slots[$key])) {
                $slots[$key] = $cursor;
            }
            if ($key === 'bm') {
                break;
            }
            $nextId = (int) ($cursor->reports_to_user_id ?? 0);
            if ($nextId <= 0) {
                break;
            }
            $cursor = User::query()->find($nextId, ['id', 'name', 'mobile', 'job_role', 'crm_role_type', 'reports_to_user_id']);
        }

        $pick = static function (?User $u): array {
            return [
                'name' => trim((string) ($u?->name ?? '')),
                'mobile' => preg_replace('/\D+/', '', (string) ($u?->mobile ?? '')) ?: '',
            ];
        };
        $bmP = $pick($slots['bm']);
        $smP = $pick($slots['sm']);
        $ssmP = $pick($slots['ssm']);
        $jsmP = $pick($slots['jsm']);

        return [
            'bm_name' => $bmP['name'],
            'bm_mobile' => $bmP['mobile'],
            'sm_name' => $smP['name'],
            'sm_mobile' => $smP['mobile'],
            'rsm_name' => $ssmP['name'], // SSM
            'rsm_mobile' => $ssmP['mobile'],
            'asm_name' => $jsmP['name'], // JSM
            'asm_mobile' => $jsmP['mobile'],
        ];
    }

    public function create(Request $request)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $scope = $this->scopedOrgIds();

        $products = Product::query()
            ->where('product_status', 1)
            ->orderBy('product_name')
            ->get(['id', 'product_name']);

        $purposes = GoalLoanPurpose::activeNames();
        $contactTimes = [
            '9:00 AM - 12:00 PM', '10:00 AM - 5:00 PM', '12:00 PM - 3:00 PM',
            '3:00 PM - 6:00 PM', '6:00 PM - 9:00 PM',
        ];
        $employmentTypes = ['Salaried', 'Self Employed', 'Business', 'Professional', 'Other'];

        $branches = GoalOrgUnit::query()
            ->ofType('branch')
            ->active()
            ->when($scope !== [], fn ($q) => $q->whereIn('id', $scope))
            ->orderBy('name')
            ->get();

        $owners = $this->salesUsers($scope);
        $branchManagers = $this->bmUsers($scope);

        $prefillLead = null;
        if ($request->filled('lead_id')) {
            $prefillLead = $this->findEligibleLead((int) $request->input('lead_id'), $scope);
        }

        $directPending = session('goal_direct_case_pending');
        if ($request->query('from') === 'direct' && ! is_array($directPending)) {
            return redirect()
                ->route('goal.cases.index')
                ->with('error', 'Select a source to create a case.');
        }
        if ($request->query('from') !== 'direct') {
            $directPending = null;
        }

        return view('goal.cases.create', [
            'products' => $products,
            'purposes' => $purposes,
            'contactTimes' => $contactTimes,
            'employmentTypes' => $employmentTypes,
            'branches' => $branches,
            'owners' => $owners,
            'branchManagers' => $branchManagers,
            'documentCatalog' => $this->documentCatalog(),
            'lookupUrl' => route('goal.cases.lead-lookup'),
            'productDocsUrl' => route('goal.cases.product-documents'),
            'storeUrl' => route('goal.cases.store'),
            'prefillLead' => $prefillLead ? $this->serializeLeadForCreate($prefillLead) : null,
            'directPending' => is_array($directPending) ? $directPending : null,
        ]);
    }

    public function leadLookup(Request $request)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $scope = $this->scopedOrgIds();

        if ($request->filled('lead_id')) {
            $lead = $this->findSelectableLead((int) $request->input('lead_id'), $scope, true);
            if (!$lead) {
                return response()->json(['ok' => false, 'message' => 'Lead not found or outside your branch scope.'], 404);
            }
            if ($lead->loanCase) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This lead already has case ' . $lead->loanCase->case_no . '.',
                    'case_id' => $lead->loanCase->id,
                ], 409);
            }

            $payload = $this->serializeLeadForCreate($lead);
            $gate = $this->leadEligibilityError($lead);
            $payload['can_create'] = $gate === null;
            $payload['eligibility_message'] = $gate;

            return response()->json(['ok' => true, 'lead' => $payload]);
        }

        $q = trim((string) $request->query('q', ''));
        // Search any in-scope lead without a case (exclude closed). Status shown in label;
        // create/store still enforces Qualified / Documents Pending.
        $results = $this->selectableLeadsQuery($scope)
            ->with(['assignee:id,name', 'orgUnit:id,name'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('ref_no', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get()
            ->map(function (GoalLoanLead $lead) {
                $eligible = $this->leadEligibilityError($lead) === null;

                return [
                    'id' => $lead->id,
                    'text' => $lead->ref_no . ' · ' . $lead->customer_name . ' · ' . ($lead->mobile ?: '—') . ' · ' . $lead->status,
                    'ref_no' => $lead->ref_no,
                    'customer_name' => $lead->customer_name,
                    'mobile' => $lead->mobile,
                    'status' => $lead->status,
                    'branch_name' => $lead->orgUnit?->name,
                    'can_create' => $eligible,
                ];
            })
            ->values();

        return response()->json(['ok' => true, 'results' => $results]);
    }

    public function productDocuments(Request $request)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $product = (string) $request->query('product', '');

        return response()->json([
            'ok' => true,
            'documents' => $this->documentsForProduct($product),
        ]);
    }

    public function storeFromLead(Request $request, GoalLoanLead $lead)
    {
        $request->merge(['goal_loan_lead_id' => $lead->id]);

        return $this->store($request);
    }

    public function storeDirect(Request $request)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');

        $sources = [
            'direct' => ['code' => 'direct_source', 'label' => 'Direct Source'],
            'connector' => ['code' => 'connector_source', 'label' => 'Connector Source'],
            'distributor' => ['code' => 'distributor_source', 'label' => 'Distribution/Aggregator Source'],
        ];

        $user = auth()->user();
        $scope = $this->scopedOrgIds();
        $needsBranch = $this->directCaseNeedsBranchSelect($user);

        if ($request->input('case_source') === 'distributor') {
            return redirect()->route('goal.cases.distributor.create', array_filter([
                'branch_id' => $request->input('goal_org_unit_id'),
            ]));
        }

        $isConnector = $request->input('case_source') === 'connector';
        if (trim((string) $request->input('connector_email')) === '') {
            $request->merge(['connector_email' => null]);
        }
        $data = $request->validate([
            'case_source' => 'required|in:direct,connector,distributor',
            'goal_org_unit_id' => ($needsBranch ? 'required' : 'nullable') . '|integer',
            'connector_name' => ($isConnector ? 'required' : 'nullable') . '|string|max:150',
            'connector_email' => 'nullable|email|max:150',
            'connector_phone' => $isConnector ? PhoneNumber::mobileRules(true) : ['nullable', 'string'],
            'connector_bank_name' => ($isConnector ? 'required' : 'nullable') . '|string|max:150',
            'connector_account_number' => ($isConnector ? 'required' : 'nullable') . '|string|regex:/^\d{9,18}$/',
            'connector_ifsc' => ($isConnector ? 'required' : 'nullable') . '|string|regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/',
            'connector_bank_branch' => 'nullable|string|max:150',
        ], array_merge([
            'case_source.required' => 'Select a source to create the case.',
            'case_source.in' => 'Select a valid source.',
            'goal_org_unit_id.required' => 'Select a branch to create the case.',
            'connector_name.required' => 'Connector name is required.',
            'connector_email.email' => 'Enter a valid email.',
            'connector_bank_name.required' => 'Bank name is required.',
            'connector_account_number.required' => 'Account number is required.',
            'connector_account_number.regex' => 'Account number must be 9 to 18 digits.',
            'connector_ifsc.required' => 'IFSC is required.',
            'connector_ifsc.regex' => 'Enter a valid IFSC.',
        ], array_merge(PhoneNumber::messages('connector_phone'), [
            'connector_phone.required' => 'Phone number is required.',
        ])));

        $source = $sources[$data['case_source']];
        $connector = null;
        if ($data['case_source'] === 'connector') {
            $connector = [
                'name' => trim((string) $data['connector_name']),
                'email' => strtolower(trim((string) ($data['connector_email'] ?? ''))),
                'phone' => trim((string) $data['connector_phone']),
                'bank_name' => trim((string) $data['connector_bank_name']),
                'account_number' => preg_replace('/\s+/', '', (string) $data['connector_account_number']),
                'ifsc' => strtoupper(preg_replace('/\s+/', '', (string) $data['connector_ifsc'])),
                'branch' => trim((string) ($data['connector_bank_branch'] ?? '')),
            ];
        }
        $branchId = $needsBranch
            ? $this->directCaseSelectedBranchId((int) $data['goal_org_unit_id'], $scope)
            : $this->directCaseBranchId($user, $scope);

        if ($needsBranch && ! $branchId) {
            return back()->withInput()->withErrors([
                'goal_org_unit_id' => 'Select a branch in your scope.',
            ]);
        }
        $ownerId = (int) $user->id;
        $bmId = $branchId ? $this->defaultBmForBranch($branchId, $scope)?->id : null;
        $now = now();

        // Open Customer tab immediately (same as before). Shell stays hidden from the
        // Loan Cases list until Customer details are saved; abandoned shells are purged later.
        $case = DB::transaction(function () use ($source, $branchId, $ownerId, $bmId, $now, $connector) {
            $lead = GoalLoanLead::create([
                'ref_no' => 'LD-'.$now->format('ymd').'-'.Str::upper(Str::random(4)),
                'customer_name' => '',
                'mobile' => null,
                'source' => $source['code'],
                'lead_type' => 'immediate',
                'status' => 'Qualified',
                'consent_recorded' => false,
                'goal_org_unit_id' => $branchId,
                'created_by' => auth()->id(),
                'assigned_to' => $ownerId,
                'assigned_by' => auth()->id(),
                'assigned_at' => $now,
            ]);

            GoalLoanLeadEvent::record(
                $lead,
                'status_change',
                'Lead Created',
                'Created with case · Source: '.$source['label'],
                ['from_status' => null, 'to_status' => 'Qualified']
            );

            $case = GoalLoanCase::create([
                'case_no' => 'CS-'.$now->format('ymd').'-'.Str::upper(Str::random(4)),
                'goal_loan_lead_id' => $lead->id,
                'goal_org_unit_id' => $branchId,
                'owner_id' => $ownerId,
                'status' => 'Draft',
                'customer_name' => '',
                'mobile' => null,
                'customer_details' => array_filter([
                    'customer_ref' => $this->customerRefForLead($lead),
                    'lead_ref' => $lead->ref_no,
                    'lead_source' => $source['code'],
                    'case_source' => $source['code'],
                    'case_source_label' => $source['label'],
                    'branch_manager_id' => $bmId,
                    'connector' => $connector,
                    'pending_customer' => true,
                ], fn ($v) => $v !== null && $v !== ''),
                'bm_reco' => [
                    'approval_status' => 'Draft',
                    'status' => 'Draft',
                ],
            ]);

            GoalCaseAudit::record($case, 'created', 'Case created', auth()->user(), [
                'to' => $case->case_no,
                'meta' => [
                    'lead_id' => $lead->id,
                    'case_source' => $source['code'],
                    'pending_customer' => true,
                ],
            ]);

            GoalLoanLeadEvent::record(
                $lead,
                'case',
                'Case Created · '.$case->case_no,
                'Loan case created from '.$source['label'],
                [
                    'from_status' => $lead->status,
                    'to_status' => $lead->status,
                    'meta' => [
                        'case_id' => $case->id,
                        'case_no' => $case->case_no,
                        'case_origin' => 'direct_case',
                        'case_source' => $source['code'],
                    ],
                ]
            );

            return $case;
        });

        session()->forget('goal_direct_case_pending');

        return redirect()
            ->route('goal.cases.show', ['case' => $case, 'tab' => 'customer'])
            ->with('success', 'Case '.$case->case_no.' created. Continue on the Customer tab.');
    }

    public function createDistributorCase(Request $request)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $user = auth()->user();
        $scope = $this->scopedOrgIds();
        $needsBranch = $this->directCaseNeedsBranchSelect($user);
        $preselectedBranchId = $request->query('branch_id');

        $branches = GoalOrgUnit::query()
            ->where('type', 'branch')
            ->when($scope !== null, fn ($q) => $q->whereIn('id', $scope))
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = Product::query()
            ->orderBy('product_name')
            ->pluck('product_name')
            ->filter()
            ->values()
            ->all();
        if (empty($products)) {
            $products = ['Home Loan', 'Personal Loan', 'Business Loan', 'Loan Against Property', 'Auto Loan', 'Education Loan'];
        }

        $lenders = \App\Models\GoalBankApplication::query()
            ->whereNotNull('lender_name')
            ->where('lender_name', '!=', '')
            ->distinct()
            ->orderBy('lender_name')
            ->pluck('lender_name')
            ->all();
        $defaultLenders = ['HDFC Bank', 'ICICI Bank', 'State Bank of India (SBI)', 'Axis Bank', 'Kotak Mahindra Bank', 'Bank of Baroda', 'Punjab National Bank', 'Bajaj Finserv'];
        $lenders = array_values(array_unique(array_merge($lenders, $defaultLenders)));
        sort($lenders);

        $defaultPayin = \App\Services\Goal\GoalCommercialRates::payinPct();
        $defaultPayout = \App\Services\Goal\GoalCommercialRates::payoutPct();

        return view('goal.cases.distributor_create', compact(
            'needsBranch', 'branches', 'preselectedBranchId', 'products', 'lenders', 'defaultPayin', 'defaultPayout'
        ));
    }

    public function storeDistributorCase(Request $request, \App\Services\Goal\Pd01Service $pd01)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $user = auth()->user();
        $scope = $this->scopedOrgIds();
        $needsBranch = $this->directCaseNeedsBranchSelect($user);

        foreach (['loan_amount', 'sanction_amount', 'disbursed_amount'] as $moneyField) {
            if ($request->has($moneyField) && is_string($request->input($moneyField))) {
                $request->merge([$moneyField => str_replace(',', '', trim($request->input($moneyField)))]);
            }
        }

        $data = $request->validate([
            'distributor_name' => 'required|string|max:150',
            'distributor_phone' => PhoneNumber::mobileRules(true),
            'distributor_email' => 'nullable|email|max:150',
            'distributor_bank_name' => 'nullable|string|max:150',
            'distributor_account_number' => 'nullable|string|max:18',
            'distributor_ifsc' => 'nullable|string|max:11',
            'goal_org_unit_id' => ($needsBranch ? 'required' : 'nullable').'|integer',
            'customer_name' => 'required|string|max:150',
            'customer_mobile' => PhoneNumber::mobileRules(true),
            'customer_email' => 'nullable|email|max:150',
            'customer_pan' => 'nullable|string|max:10',
            'product' => 'required|string|max:120',
            'loan_amount' => 'required|numeric|min:1',
            'lender_name' => 'required|string|max:150',
            'bank_login_id' => 'required|string|max:100',
            'sanction_amount' => 'required|numeric|min:1',
            'banker_name' => 'nullable|string|max:120',
            'banker_contact' => 'nullable|string|max:20',
            'banker_email' => 'nullable|email|max:150',
            'disbursed_amount' => 'required|numeric|min:1',
            'disbursed_on' => 'required|date',
            'bank_reference' => 'nullable|string|max:100',
            'payin_pct' => 'required|numeric|min:0|max:100',
            'payout_pct' => 'required|numeric|min:0|max:100',
            'note' => 'nullable|string|max:2000',
        ]);

        if ((float) $data['disbursed_amount'] > (float) $data['sanction_amount'] + 0.01) {
            return back()->withErrors(['disbursed_amount' => 'Disbursed amount cannot exceed Sanctioned amount.'])->withInput();
        }
        if ((float) $data['payout_pct'] > (float) $data['payin_pct'] + 0.0001) {
            return back()->withErrors(['payout_pct' => 'Payout % cannot exceed Pay-in %.'])->withInput();
        }

        $branchId = $needsBranch
            ? (int) $data['goal_org_unit_id']
            : (int) ($user->goal_org_unit_id ?: GoalOrgUnit::query()->where('type', 'branch')->value('id'));
        $ownerId = (int) $user->id;
        $bmId = $this->defaultBmForBranch($branchId, $scope);
        $now = now();

        $connector = [
            'name' => trim($data['distributor_name']),
            'phone' => trim($data['distributor_phone']),
            'email' => trim((string) ($data['distributor_email'] ?? '')),
            'bank_name' => trim((string) ($data['distributor_bank_name'] ?? '')),
            'account_number' => trim((string) ($data['distributor_account_number'] ?? '')),
            'ifsc' => strtoupper(trim((string) ($data['distributor_ifsc'] ?? ''))),
            'bank_branch' => trim((string) $request->input('distributor_bank_branch', '')),
        ];

        $appExtra = is_array($request->input('applicant')) ? $request->input('applicant') : [];
        $coExtra = is_array($request->input('co_applicant')) ? $request->input('co_applicant') : [];
        $resExtra = is_array($request->input('residence')) ? $request->input('residence') : [];
        $empExtra = is_array($request->input('employment')) ? $request->input('employment') : [];
        $colExtra = is_array($request->input('collateral')) ? $request->input('collateral') : [];
        $refExtra = is_array($request->input('references')) ? $request->input('references') : [];
        $bmRecoPayload = [
            'status' => 'Approved',
            'suggested_bank' => $data['lender_name'],
            'bank_branch' => trim((string) $request->input('bank_branch', '')),
            'banker_name' => trim((string) ($data['banker_name'] ?? '')),
            'banker_contact' => trim((string) ($data['banker_contact'] ?? '')),
            'banker_mail' => trim((string) ($data['banker_email'] ?? '')),
            'amount' => round((float) $data['loan_amount'], 2),
            'requirement' => $data['product'],
            'remarks' => trim((string) $request->input('reco_remarks', '')),
            'credit_score' => trim((string) $request->input('credit_score', '')),
            'by' => $user->name,
            'date' => $now->toDateString(),
            'approved_by' => $user->name,
            'approved_at' => $now->toDateTimeString(),
        ];

        $amount = round((float) $data['disbursed_amount'], 2);
        $payinPct = round((float) $data['payin_pct'], 4);
        $payoutPct = round((float) $data['payout_pct'], 4);
        $payinAmt = round($amount * ($payinPct / 100), 2);
        $payoutAmt = round($amount * ($payoutPct / 100), 2);
        $netRev = round($payinAmt - $payoutAmt, 2);

        $case = DB::transaction(function () use ($data, $branchId, $ownerId, $bmId, $now, $connector, $appExtra, $coExtra, $resExtra, $empExtra, $colExtra, $refExtra, $bmRecoPayload, $amount, $payinPct, $payoutPct, $payinAmt, $payoutAmt, $netRev, $pd01, $user, $request) {
            $lead = GoalLoanLead::create([
                'ref_no' => 'LD-'.$now->format('ymd').'-'.Str::upper(Str::random(4)),
                'lead_type' => 'channel',
                'source' => 'distributor_source',
                'channel_partner' => $connector['name'],
                'customer_name' => trim($data['customer_name']),
                'mobile' => trim($data['customer_mobile']),
                'email' => trim((string) ($data['customer_email'] ?? '')) ?: null,
                'product' => $data['product'],
                'loan_amount' => round((float) $data['loan_amount'], 2),
                'goal_org_unit_id' => $branchId,
                'status' => 'Qualified',
                'created_by' => $ownerId,
                'assigned_to' => $ownerId,
                'assigned_by' => $ownerId,
                'assigned_at' => $now,
            ]);

            $case = GoalLoanCase::create([
                'case_no' => 'CS-'.$now->format('ymd').'-'.Str::upper(Str::random(4)),
                'goal_loan_lead_id' => $lead->id,
                'goal_org_unit_id' => $branchId,
                'owner_id' => $ownerId,
                'branch_manager_id' => $bmId,
                'status' => 'Disbursed',
                'customer_name' => trim($data['customer_name']),
                'mobile' => trim($data['customer_mobile']),
                'product' => $data['product'],
                'lender_name' => $data['lender_name'],
                'loan_amount' => round((float) $data['loan_amount'], 2),
                'sanction_amount' => round((float) $data['sanction_amount'], 2),
                'customer_details' => [
                    'customer_ref' => $this->customerRefForLead($lead),
                    'lead_ref' => $lead->ref_no,
                    'lead_source' => 'distributor_source',
                    'case_source' => 'distributor_source',
                    'case_source_label' => 'Distribution/Aggregator Source',
                    'branch_manager_id' => $bmId,
                    'email' => trim((string) ($data['customer_email'] ?? '')),
                    'pan' => strtoupper(trim((string) ($data['customer_pan'] ?? ''))),
                    'applicant' => array_merge($appExtra, [
                        'name' => trim($data['customer_name']),
                        'mobile' => trim($data['customer_mobile']),
                        'email' => trim((string) ($data['customer_email'] ?? '')),
                        'pan' => strtoupper(trim((string) ($data['customer_pan'] ?? ''))),
                        'relationship' => 'Self',
                    ]),
                    'co_applicant' => $coExtra,
                    'residence' => $resExtra,
                    'employment' => $empExtra,
                    'references' => $refExtra,
                    'connector' => $connector,
                    'bm_reco' => $bmRecoPayload,
                ],
                'collateral' => $colExtra,
                'branch_mis' => [],
            ]);

            $mis = [
                'disb_amount' => $amount,
                'disb_amt' => $amount,
                'disb_date' => $data['disbursed_on'],
                'payin_pct' => $payinPct,
                'payout_pct' => $payoutPct,
                'payin_amt' => $payinAmt,
                'payout_amt' => $payoutAmt,
                'net_revenue' => $netRev,
            ];
            $case->branch_mis = app(\App\Services\Goal\GoalBranchMisService::class)->apply($case, $mis);
            $case->save();

            $ref = trim((string) ($data['bank_reference'] ?? ''));
            if ($ref === '') {
                $ref = 'DISB-'.$case->id.'-'.$now->format('ymdHis');
            }

            $application = \App\Models\GoalBankApplication::create([
                'goal_loan_case_id' => $case->id,
                'lender_name' => $data['lender_name'],
                'application_ref' => trim($data['bank_login_id']),
                'login_date' => $request->input('login_date') ?: $data['disbursed_on'],
                'status' => 'Disbursed',
                'banker_name' => trim((string) ($data['banker_name'] ?? '')) ?: null,
                'banker_contact' => trim((string) ($data['banker_contact'] ?? '')) ?: null,
                'banker_email' => trim((string) ($data['banker_email'] ?? '')) ?: null,
                'process_stages' => [
                    'sanction' => [
                        'sanction_amount' => round((float) $data['sanction_amount'], 2),
                        'sanction_date' => $request->input('sanction_date') ?: $data['disbursed_on'],
                    ],
                    'disbursement' => [
                        'amount' => $amount,
                        'payin_pct' => $payinPct,
                        'payout_pct' => $payoutPct,
                        'payin_amt' => $payinAmt,
                        'payout_amt' => $payoutAmt,
                        'net_revenue' => $netRev,
                        'disbursed_on' => $data['disbursed_on'],
                        'bank_reference' => $ref,
                        'note' => trim((string) ($data['note'] ?? '')),
                        'reported_at' => $now->toDateTimeString(),
                        'reported_by' => $user->id,
                    ],
                ],
            ]);

            $row = $pd01->recordPending($case, [
                'amount' => $amount,
                'disbursed_on' => $data['disbursed_on'],
                'bank_reference' => $ref,
                'evidence_note' => 'Distribution/Aggregator direct intake'.(filled($data['note'] ?? null) ? ' | '.trim($data['note']) : ''),
                'goal_bank_application_id' => $application->id,
                'sanction_cap' => round((float) $data['sanction_amount'], 2),
                'idempotency_key' => 'dist-intake-'.$case->id,
            ], $user);

            $pd01->verify($row, $user);

            return $case;
        });

        return redirect()
            ->route('goal.cases.show', $case)
            ->with('success', 'Distribution/Aggregator case '.$case->case_no.' created and sent directly to PMS Review.');
    }

    protected function isDirectWorkspaceCase(GoalLoanCase $case): bool
    {
        $source = strtolower((string) (
            data_get($case->customer_details, 'case_source')
            ?: data_get($case->customer_details, 'lead_source')
            ?: ($case->lead->source ?? '')
        ));

        return in_array($source, ['direct_source', 'connector_source', 'distributor_source', 'direct_case'], true);
    }

    /**
     * Hide Direct/Connector shells that never received Customer-tab details.
     * They exist only so the workspace Customer tab can open after source select.
     */
    protected function excludeIncompleteCustomerShells($query)
    {
        $directSources = ['direct_source', 'connector_source', 'distributor_source', 'direct_case'];

        return $query->where(function ($outer) use ($directSources) {
            $outer->where('status', '!=', 'Draft')
                ->orWhere(function ($named) {
                    $named->whereNotNull('customer_name')
                        ->where('customer_name', '!=', '')
                        ->where('customer_name', '!=', 'New Customer');
                })
                ->orWhere(function ($notShell) use ($directSources) {
                    $notShell->where(function ($src) use ($directSources) {
                        $src->whereNull('customer_details->pending_customer')
                            ->orWhere('customer_details->pending_customer', false)
                            ->orWhere('customer_details->pending_customer', 0)
                            ->orWhere('customer_details->pending_customer', 'false');
                    })->where(function ($src) use ($directSources) {
                        $src->whereNull('customer_details->case_source')
                            ->orWhereNotIn('customer_details->case_source', $directSources);
                    });
                });
        });
    }

    /**
     * Soft-delete abandoned Direct/Connector shells (no customer saved) after a grace period.
     * Active Customer-tab edits are not removed.
     */
    protected function purgeEmptyDirectCaseDrafts(): void
    {
        $directSources = ['direct_source', 'connector_source', 'distributor_source', 'direct_case'];
        $cutoff = now()->subHours(2);

        $candidates = GoalLoanCase::query()
            ->where('status', 'Draft')
            ->where('updated_at', '<', $cutoff)
            ->where(function ($q) {
                $q->whereNull('customer_name')
                    ->orWhere('customer_name', '')
                    ->orWhere('customer_name', 'New Customer');
            })
            ->where(function ($q) {
                $q->whereNull('product')->orWhere('product', '');
            })
            ->where(function ($q) {
                $q->whereNull('loan_amount')->orWhere('loan_amount', 0);
            })
            ->with('lead:id,source,customer_name')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $orphans = $candidates->filter(function (GoalLoanCase $case) use ($directSources) {
            if (data_get($case->customer_details, 'pending_customer')) {
                return true;
            }
            $src = strtolower((string) (
                data_get($case->customer_details, 'case_source')
                ?: data_get($case->customer_details, 'lead_source')
                ?: ($case->lead->source ?? '')
            ));

            return in_array($src, $directSources, true);
        });

        foreach ($orphans as $case) {
            $lead = $case->lead;
            $case->delete();
            if ($lead
                && in_array((string) $lead->source, $directSources, true)
                && trim((string) ($lead->customer_name ?? '')) === ''
                && ! GoalLoanCase::withTrashed()->where('goal_loan_lead_id', $lead->id)->where('id', '!=', $case->id)->exists()
            ) {
                $lead->delete();
            }
        }
    }

    protected function caseHasConnectorDetails(GoalLoanCase $case): bool
    {
        $connector = data_get($case->customer_details, 'connector');
        if (! is_array($connector)) {
            return false;
        }

        foreach (['name', 'email', 'phone', 'bank_name', 'account_number', 'ifsc'] as $key) {
            if (trim((string) ($connector[$key] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function directCaseNeedsBranchSelect(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);

        return in_array($roleKey, ['md', 'ceo', 'rd', 'cluster'], true);
    }

    protected function directCaseSelectedBranchId(int $branchId, array $scope): ?int
    {
        if ($branchId <= 0) {
            return null;
        }

        $branch = GoalOrgUnit::query()
            ->ofType('branch')
            ->active()
            ->whereKey($branchId)
            ->when($scope !== [], fn ($q) => $q->whereIn('id', $scope))
            ->first();

        return $branch ? (int) $branch->id : null;
    }

    protected function directCaseBranchId(User $user, array $scope): ?int
    {
        $ownBranchId = (int) ($user->goal_org_unit_id ?? 0);
        if ($ownBranchId > 0) {
            $ownBranch = GoalOrgUnit::query()
                ->ofType('branch')
                ->whereKey($ownBranchId)
                ->when($scope !== [], fn ($q) => $q->whereIn('id', $scope))
                ->first();
            if ($ownBranch) {
                return (int) $ownBranch->id;
            }
        }

        $branch = GoalOrgUnit::query()
            ->ofType('branch')
            ->active()
            ->when($scope !== [], fn ($q) => $q->whereIn('id', $scope))
            ->orderBy('name')
            ->first();

        return $branch ? (int) $branch->id : null;
    }

    public function store(Request $request)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $scope = $this->scopedOrgIds();
        $saveAction = $request->input('save_action', 'draft');
        $money = ['nullable', 'string', 'max:20', 'regex:/^\d{1,12}(\.\d{1,2})?$/'];
        $amountRule = $saveAction === 'next'
            ? ['required', 'string', 'max:20', 'regex:/^\d{1,12}(\.\d{1,2})?$/']
            : $money;

        $hasLeadId = $request->filled('goal_loan_lead_id');
        $caseOrigin = $hasLeadId ? 'existing_lead' : 'new_customer';
        $directPending = session('goal_direct_case_pending');
        $isDirectPending = is_array($directPending) && ! empty($directPending['source_code']);
        if ($isDirectPending) {
            // Source-first flow: case is created only with customer details (no empty drafts).
            $caseOrigin = 'new_customer';
            $request->merge([
                'goal_loan_lead_id' => null,
                'goal_org_unit_id' => $directPending['branch_id'] ?? $request->input('goal_org_unit_id'),
                'owner_id' => $directPending['owner_id'] ?? $request->input('owner_id', auth()->id()),
                'branch_manager_id' => $directPending['bm_id'] ?? $request->input('branch_manager_id'),
                'save_action' => 'next',
            ]);
            $saveAction = 'next';
            $amountRule = ['required', 'string', 'max:20', 'regex:/^\d{1,12}(\.\d{1,2})?$/'];
        }

        $data = $request->validate([
            'goal_loan_lead_id' => 'nullable|integer|exists:goal_loan_leads,id',
            'customer_ref' => 'nullable|string|max:40',
            'customer_name' => 'required|string|max:150',
            'mobile' => PhoneNumber::mobileRules(true),
            'alt_mobile' => PhoneNumber::mobileRules(false),
            'email' => 'nullable|email|max:150',
            'preferred_contact_time' => 'nullable|string|max:80',
            'consent_recorded' => 'accepted',
            'product' => 'required|string|max:100',
            'loan_amount' => $amountRule,
            'purpose' => [
                'nullable',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $allowed = GoalLoanPurpose::activeNames();
                    if ($allowed !== [] && ! in_array((string) $value, $allowed, true)) {
                        $fail('Select a valid purpose from the master list.');
                    }
                },
            ],
            'tenure_months' => ['nullable', 'string', 'max:5', 'regex:/^\d{1,3}$/'],
            'employment_type' => $saveAction === 'next' ? 'required|string|max:60' : 'nullable|string|max:60',
            'monthly_income' => $saveAction === 'next'
                ? ['required', 'string', 'max:20', 'regex:/^\d{1,12}(\.\d{1,2})?$/']
                : $money,
            'existing_obligations' => $money,
            'employer_name' => 'nullable|string|max:150',
            'work_experience_years' => ['nullable', 'string', 'max:5', 'regex:/^\d{1,2}(\.\d{1,2})?$/'],
            'net_income' => $money,
            'goal_org_unit_id' => $caseOrigin === 'new_customer'
                ? 'required|integer|exists:goal_org_units,id'
                : 'nullable|integer|exists:goal_org_units,id',
            'owner_id' => $caseOrigin === 'new_customer'
                ? 'required|integer|exists:users,id'
                : 'nullable|integer|exists:users,id',
            'branch_manager_id' => ($caseOrigin === 'new_customer' && ! $isDirectPending)
                ? 'required|integer|exists:users,id'
                : 'nullable|integer|exists:users,id',
            'documents' => 'nullable|array',
            'documents.*.key' => 'required_with:documents|string|max:60',
            'documents.*.label' => 'required_with:documents|string|max:120',
            'documents.*.mandatory' => 'nullable|boolean',
            'documents.*.file' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png,webp',
            'save_action' => 'nullable|in:draft,next',
        ], [
            'goal_org_unit_id.required' => 'Branch is required when creating without a lead.',
            'branch_manager_id.required' => 'Branch Manager is required when creating without a lead.',
            'owner_id.required' => 'Assigned To (SM/JSM) is required when creating without a lead.',
            'consent_recorded.accepted' => 'Customer consent must be recorded.',
            'loan_amount.required' => 'Requested amount is required to proceed.',
            'loan_amount.regex' => 'Enter a valid amount (digits, optional 2 decimals).',
            'employment_type.required' => 'Employment type is required to proceed.',
            'monthly_income.required' => 'Monthly income is required to proceed.',
            'monthly_income.regex' => 'Enter a valid monthly income.',
            'existing_obligations.regex' => 'Enter a valid obligations amount.',
            'net_income.regex' => 'Enter a valid net income.',
            'tenure_months.regex' => 'Tenure must be a whole number of months.',
            'work_experience_years.regex' => 'Enter valid work experience in years.',
        ], array_merge(PhoneNumber::messages('mobile'), PhoneNumber::messages('alt_mobile')));

        $data['case_origin'] = $caseOrigin;

        $lead = null;
        if ($caseOrigin === 'existing_lead') {
            $lead = $this->findEligibleLead((int) $data['goal_loan_lead_id'], $scope, true);
            if (!$lead) {
                return back()->withInput()->withErrors(['goal_loan_lead_id' => 'Lead not found or outside your branch scope.']);
            }
            if ($lead->loanCase) {
                return redirect()
                    ->route('goal.cases.show', $lead->loanCase)
                    ->with('success', 'This lead already has case ' . $lead->loanCase->case_no . '.');
            }
            if ($err = $this->leadEligibilityError($lead)) {
                return back()->withInput()->withErrors(['goal_loan_lead_id' => $err]);
            }
        }

        $productOk = Product::query()
            ->where('product_status', 1)
            ->where('product_name', $data['product'])
            ->exists();
        if (!$productOk) {
            return back()->withInput()->withErrors(['product' => 'Select an active product from configuration.']);
        }

        $loanAmount = $this->parseAmount($data['loan_amount'] ?? null);
        if ($saveAction === 'next' && ($loanAmount === null || $loanAmount <= 0)) {
            return back()->withInput()->withErrors(['loan_amount' => 'Requested amount must be a positive value.']);
        }
        $monthlyIncome = $this->parseAmount($data['monthly_income'] ?? null);
        $obligations = $this->parseAmount($data['existing_obligations'] ?? null);
        $netIncome = $this->parseAmount($data['net_income'] ?? null);
        $experience = $this->parseAmount($data['work_experience_years'] ?? null);
        if ($monthlyIncome !== null && $monthlyIncome < 0) {
            return back()->withInput()->withErrors(['monthly_income' => 'Income cannot be negative.']);
        }
        if ($obligations !== null && $obligations < 0) {
            return back()->withInput()->withErrors(['existing_obligations' => 'Obligations cannot be negative.']);
        }
        if ($netIncome === null && $monthlyIncome !== null) {
            $netIncome = max(0, $monthlyIncome - ($obligations ?? 0));
        }

        $branchId = (int) ($data['goal_org_unit_id'] ?? $lead?->goal_org_unit_id ?? 0);
        if (!$branchId) {
            return back()->withInput()->withErrors(['goal_org_unit_id' => 'Branch is required.']);
        }
        if ($scope !== [] && !in_array($branchId, array_map('intval', $scope), true)) {
            return back()->withInput()->withErrors(['goal_org_unit_id' => 'Branch is outside your organization scope.']);
        }

        $ownerId = (int) ($data['owner_id'] ?? $lead?->assigned_to ?? auth()->id());
        $ownerIds = $this->salesUsers($scope, $branchId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($lead?->assigned_to) {
            $ownerIds[] = (int) $lead->assigned_to;
        }
        $ownerIds[] = (int) auth()->id();
        if (!in_array($ownerId, array_unique($ownerIds), true)) {
            return back()->withInput()->withErrors(['owner_id' => 'Selected owner is not eligible for this branch.']);
        }

        $bmId = $data['branch_manager_id'] ?? null;
        if ($bmId) {
            $bmOk = $this->bmUsers($scope)->contains(fn ($u) => (int) $u->id === (int) $bmId);
            if (!$bmOk) {
                return back()->withInput()->withErrors(['branch_manager_id' => 'Selected BM is outside your organization scope.']);
            }
        } else {
            $bmId = $this->defaultBmForBranch($branchId, $scope)?->id;
        }

        // Checklist is built on the case workspace (Add document + Required checkbox).
        $docs = [];

        $tenure = isset($data['tenure_months']) && $data['tenure_months'] !== ''
            ? (int) $data['tenure_months']
            : null;
        $consentAt = now();
        $isNewCustomer = ($data['case_origin'] ?? 'existing_lead') === 'new_customer';

        try {
            $case = DB::transaction(function () use (
                $lead, $data, $loanAmount, $monthlyIncome, $obligations, $netIncome, $experience, $tenure,
                $branchId, $ownerId, $bmId, $docs, $consentAt, $saveAction, $isNewCustomer,
                $isDirectPending, $directPending
            ) {
                if ($isNewCustomer || !$lead) {
                    $leadSource = $isDirectPending
                        ? (string) ($directPending['source_code'] ?? 'direct_source')
                        : 'direct_case';
                    $leadSourceLabel = $isDirectPending
                        ? (string) ($directPending['source_label'] ?? 'Direct Source')
                        : 'direct_case';

                    $lead = GoalLoanLead::create([
                        'ref_no' => 'LD-' . now()->format('ymd') . '-' . Str::upper(Str::random(4)),
                        'customer_name' => $data['customer_name'],
                        'mobile' => $data['mobile'],
                        'email' => $data['email'] ?? null,
                        'source' => $leadSource,
                        'product' => $data['product'],
                        'loan_amount' => $loanAmount,
                        'lead_type' => 'immediate',
                        'status' => 'Qualified',
                        'consent_recorded' => true,
                        'goal_org_unit_id' => $branchId,
                        'created_by' => auth()->id(),
                        'assigned_to' => $ownerId,
                        'assigned_by' => auth()->id(),
                        'assigned_at' => $consentAt,
                    ]);

                    GoalLoanLeadEvent::record(
                        $lead,
                        'status_change',
                        'Lead Created',
                        'Created with case (new customer) · Source: '.$leadSourceLabel,
                        ['from_status' => null, 'to_status' => 'Qualified']
                    );
                }

                $customerRef = $data['customer_ref'] ?: $this->customerRefForLead($lead);

                $persistedDocs = [];
                foreach ($docs as $doc) {
                    $row = [
                        'key' => $doc['key'],
                        'label' => $doc['label'],
                        'mandatory' => $doc['mandatory'],
                        'status' => 'Pending',
                        'reviewer' => null,
                        'rejection_reason' => null,
                        'file_name' => $doc['file_name'],
                        'uploaded_at' => $doc['file_tmp'] ? $consentAt->toDateTimeString() : null,
                        'storage_path' => null,
                    ];
                    $persistedDocs[] = $row;
                }

                $customerDetails = array_filter([
                    'customer_ref' => $customerRef,
                    'alt_mobile' => $data['alt_mobile'] ?? null,
                    'email' => $data['email'] ?? null,
                    'preferred_contact_time' => $data['preferred_contact_time'] ?? null,
                    'consent' => [
                        'recorded' => true,
                        'recorded_at' => $consentAt->toIso8601String(),
                        'recorded_by' => auth()->id(),
                        'source' => $isDirectPending
                            ? 'direct_source_flow'
                            : ($isNewCustomer ? 'create_case_new_customer' : 'create_case'),
                    ],
                    'purpose' => $data['purpose'] ?? null,
                    'tenure_months' => $tenure,
                    'employment_type' => $data['employment_type'] ?? null,
                    'monthly_income' => $monthlyIncome,
                    'existing_obligations' => $obligations,
                    'employer_name' => $data['employer_name'] ?? null,
                    'work_experience_years' => $experience,
                    'net_income' => $netIncome,
                    'branch_manager_id' => $bmId,
                    'lead_ref' => $lead->ref_no,
                    'lead_source' => $lead->source,
                    'case_source' => $isDirectPending ? ($directPending['source_code'] ?? null) : null,
                    'case_source_label' => $isDirectPending ? ($directPending['source_label'] ?? null) : null,
                    'connector' => $isDirectPending ? ($directPending['connector'] ?? null) : null,
                    'documents' => $persistedDocs,
                ], fn ($v) => $v !== null && $v !== '');

                $case = GoalLoanCase::create([
                    'case_no' => 'CS-' . now()->format('ymd') . '-' . Str::upper(Str::random(4)),
                    'goal_loan_lead_id' => $lead->id,
                    'goal_org_unit_id' => $branchId,
                    'owner_id' => $ownerId,
                    'status' => 'Draft',
                    'customer_name' => $data['customer_name'],
                    'mobile' => $data['mobile'],
                    'product' => $data['product'],
                    'loan_amount' => $loanAmount,
                    'customer_details' => $customerDetails,
                    'bm_reco' => array_filter([
                        'amount' => $loanAmount,
                        'requirement' => $data['product'] ?? null,
                        'approval_status' => 'Draft',
                        'status' => 'Draft',
                    ], fn ($v) => $v !== null && $v !== ''),
                ]);

                $details = $case->customer_details ?? [];
                $docRows = $details['documents'] ?? [];
                foreach ($docs as $i => $doc) {
                    if (empty($doc['file_tmp'])) {
                        continue;
                    }
                    $ext = $doc['file_tmp']->getClientOriginalExtension() ?: 'bin';
                    $path = $doc['file_tmp']->storeAs(
                        'private/goal-cases/' . $case->id,
                        $doc['key'] . '-' . Str::lower(Str::random(6)) . '.' . $ext
                    );
                    $docRows[$i]['storage_path'] = $path;
                    $docRows[$i]['path'] = $path;
                    $docRows[$i]['file_name'] = $doc['file_name'];
                    $docRows[$i]['uploaded_at'] = $consentAt->toDateTimeString();
                    $docRows[$i]['status'] = $docRows[$i]['status'] ?? 'Pending';
                }
                $details['documents'] = array_values($docRows);
                $case->customer_details = $details;
                $case->save();

                GoalCaseAudit::record($case, 'created', 'Case created', auth()->user(), [
                    'to' => $case->case_no,
                    'meta' => ['lead_id' => $lead->id],
                ]);

                if (!$lead->consent_recorded) {
                    $lead->consent_recorded = true;
                }
                if (!empty($data['product'])) {
                    $lead->product = $data['product'];
                }
                if ($loanAmount !== null) {
                    $lead->loan_amount = $loanAmount;
                }
                $fromStatus = $lead->status;
                if ($fromStatus === 'Qualified' && GoalWorkflow::canLead($fromStatus, 'Documents Pending')) {
                    $lead->status = 'Documents Pending';
                }
                $lead->save();

                GoalLoanLeadEvent::record(
                    $lead,
                    'case',
                    'Case Created · ' . $case->case_no,
                    $isNewCustomer
                        ? ($saveAction === 'next'
                            ? 'Loan case created for new customer'
                            : 'Loan case draft created for new customer')
                        : ($saveAction === 'next'
                            ? 'Loan case created from Create Case form'
                            : 'Loan case draft created from Create Case form'),
                    [
                        'from_status' => $fromStatus,
                        'to_status' => $lead->status,
                        'meta' => [
                            'case_id' => $case->id,
                            'case_no' => $case->case_no,
                            'save_action' => $saveAction,
                            'case_origin' => $isNewCustomer ? 'new_customer' : 'existing_lead',
                        ],
                    ]
                );

                return $case;
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors([
                'goal_loan_lead_id' => 'Case could not be created. Please review the form and try again.',
            ]);
        }

        if ($isDirectPending) {
            session()->forget('goal_direct_case_pending');
        }

        $msg = $saveAction === 'next'
            ? 'Case ' . $case->case_no . ' created. Continue processing in Case Details.'
            : 'Case ' . $case->case_no . ' saved as draft.';

        return redirect()
            ->route('goal.cases.show', $isDirectPending
                ? ['case' => $case, 'tab' => 'customer']
                : $case)
            ->with('success', $msg);
    }

    public function show(GoalLoanCase $case)
    {
        $this->requireGoalPermission('view_loan_cases_guard');
        $this->assertCaseInScope($case);

        $case->load([
            'owner:id,name,job_role,crm_role_type,reports_to_user_id,mobile,goal_org_unit_id',
            'orgUnit:id,name',
            'lead:id,ref_no,status,source,assigned_to,consent_recorded,loan_amount,product,email',
        ]);

        // Backfill Requested Amount from lead when case amount was never set / wiped.
        if (($case->loan_amount === null || $case->loan_amount === '' || (float) $case->loan_amount == 0.0)
            && $case->lead
            && $case->lead->loan_amount !== null
            && (float) $case->lead->loan_amount > 0
        ) {
            $case->loan_amount = $case->lead->loan_amount;
            $case->saveQuietly();
        }

        $case->load([
            'tasks' => fn ($q) => $q->with('assignee:id,name')->latest()->limit(50),
            'disbursements' => fn ($q) => $q->latest(),
            'disbursements.application',
            'disbursements.verifier',
            'pmsItems',
            'accountsItems.payout',
            'accountsItems.payoutRequester',
            'payouts',
            'bankApplications' => fn ($q) => $q->latest(),
            'bankApplications.queries',
            'bankApplications.sanctions',
            'bankQueries' => fn ($q) => $q->latest(),
            'bankQueries.application',
            'bankQueries.responsible',
            'sanctions' => fn ($q) => $q->latest(),
            'sanctions.application',
            'sanctions.recorder',
        ]);

        // Catch up case progress when lender checklist is ahead (e.g. Login done but still Ready for Login).
        foreach ($case->bankApplications as $bankApp) {
            if (GoalWorkflow::syncCaseFromLenderApplication($case, $bankApp, auth()->user())) {
                $case->refresh();
            }
        }

        $case->load([
            'events' => fn ($q) => $q->with('user:id,name,job_role,crm_role_type')->latest()->limit(100),
        ]);

        // Hydrate Branch MIS for the tab (pipeline sync + commercial auto-calc; not persisted until Save / PD-01).
        $case->setAttribute(
            'branch_mis',
            app(\App\Services\Goal\GoalBranchMisService::class)->apply($case, [])
        );

        $nextAll = GoalWorkflow::CASE_TRANSITIONS[$case->status] ?? [];
        // Close / Lost has its own action — keep it out of Advance Status.
        $next = array_values(array_filter($nextAll, fn ($st) => $st !== 'Closed'));
        $user = auth()->user();
        $workspaceLocked = GoalWorkflow::isWorkspaceLocked($case->status);
        $canOverrideLock = $user->hasCrmPermission('manage_permissions_guard');
        $canEdit = $user->hasCrmPermission('edit_case_workspace_guard')
            && (! $workspaceLocked || $canOverrideLock);
        // Banking Add/Edit: role permission (A) or BM case share (B)
        $canEditBanking = $this->userCanEditCaseBanking($case, $user)
            && (! $workspaceLocked || $canOverrideLock);
        // After PMS bank reject, Sales owner / BM may correct Mail-to-Bank fields + resubmit
        // even though Disbursed workspace is otherwise locked.
        $canCorrectPmsMail = $case->hasPmsRejected()
            && (
                (int) ($case->owner_id ?? 0) === (int) $user->id
                || $this->userCanEditCaseBanking($case, $user)
                || $canOverrideLock
            );
        // Status transitions (e.g. Disbursed → PMS) stay available; Closed uses dedicated Close / Lost.
        $canAdvanceStatus = $user->hasCrmPermission('edit_case_workspace_guard') && $next !== [];
        $case->loadMissing(['accountsItems', 'payouts']);
        $canCloseCase = $user->hasCrmPermission('edit_case_workspace_guard')
            && (string) $case->status !== 'Closed'
            && GoalWorkflow::canCase((string) $case->status, 'Closed')
            && ! $case->isPayoutSettled();
        $canDisburse = ($user->hasCrmPermission('record_disbursement_guard') || $canEditBanking)
            && in_array($case->status, ['Sanctioned', 'Disbursed'], true);
        $canReassign = $user->hasCrmPermission('bm_allocation_guard')
            && (! $workspaceLocked || $canOverrideLock);
        $canVerifyDocs = ($user->hasCrmPermission('bm_allocation_guard')
            || $user->hasCrmPermission('pms_verification_guard')
            || $user->hasCrmPermission('manage_permissions_guard'))
            && (! $workspaceLocked || $canOverrideLock);
        $canPms = $user->hasCrmPermission('pms_verification_guard');

        $brShow = is_array($case->bm_reco) ? $case->bm_reco : [];
        $recoStatus = (string) ($brShow['approval_status'] ?? $brShow['status'] ?? 'Draft');
        if ($recoStatus === '' || $recoStatus === 'Submitted') {
            // Legacy "Submitted" = awaiting BM
            $recoStatus = $recoStatus === 'Submitted' ? 'Pending BM' : 'Draft';
        }
        $recoLocked = in_array($recoStatus, ['Pending BM', 'Pending Cluster', 'Submitted', 'Approved'], true);

        $role = (int) ($user->crm_role_type ?? -1);
        $job = strtolower(trim((string) ($user->job_role ?? '')));
        $isSuperOps = $user->isSuperAdmin() || $user->hasCrmPermission('manage_permissions_guard');
        $isBmReviewer = $role === 8 || in_array($job, ['bm', 'branch_manager'], true)
            || $user->hasCrmPermission('bm_allocation_guard');
        // Cluster is final — RD/MD are not in this chain.
        $isClusterReviewer = $role === 7 || $user->hasCrmPermission('approve_bm_reco_guard');

        // Sales assignee authors the reco. BM/Cluster can also fill + advance approval from Draft.
        $isCaseAssignee = (int) ($case->owner_id ?? 0) === (int) $user->id;
        $canAuthorReco = $canEdit && ($isCaseAssignee || $isSuperOps);
        $canEditReco = $canAuthorReco && ! $recoLocked;
        $rejectedStage = strtolower((string) ($brShow['rejected_stage'] ?? ''));
        $recoOpen = in_array($recoStatus, ['Draft', 'Rejected'], true)
            && (! $workspaceLocked || $canOverrideLock);

        // Sales always submits / resubmits to BM (including after Cluster reject).
        // Once BM has sent to Cluster (Pending Cluster / Approved), sales has no submit.
        $canSubmitReco = $canAuthorReco && $recoOpen && ! $isBmReviewer && ! $isClusterReviewer;
        $submitRecoTarget = 'bm';

        // BM can fill Draft/Rejected and submit directly for Cluster approval (even if not assignee).
        $canBmSubmitToCluster = $recoOpen
            && $isBmReviewer
            && ! $isClusterReviewer;

        // BM who is also assignee: treat as BM submit-to-cluster (not sales→BM).
        if ($canAuthorReco && $recoOpen && $isBmReviewer && ! $isClusterReviewer) {
            $canSubmitReco = true;
            $submitRecoTarget = 'cluster';
            $canBmSubmitToCluster = true;
        }

        $recoReviewStage = null;
        if (in_array($recoStatus, ['Pending BM', 'Submitted'], true)) {
            $recoReviewStage = 'bm';
        } elseif ($recoStatus === 'Pending Cluster') {
            $recoReviewStage = 'cluster';
        }
        // Cluster may final-approve from Draft when BM never submitted.
        $canClusterFinalFromDraft = $recoStatus === 'Draft'
            && (! $workspaceLocked || $canOverrideLock)
            && ($isClusterReviewer || $isSuperOps);
        $canApproveReco = (! $workspaceLocked || $canOverrideLock)
            && (
                (
                    $recoReviewStage !== null
                    && (
                        ($recoReviewStage === 'bm' && ($isBmReviewer || $isSuperOps))
                        || ($recoReviewStage === 'cluster' && ($isClusterReviewer || $isSuperOps))
                    )
                )
                || $canClusterFinalFromDraft
            );
        if ($canClusterFinalFromDraft && $recoReviewStage === null) {
            $recoReviewStage = 'cluster';
        }

        // BM/Cluster can complete bank + requirement fields in Draft/Rejected or while reviewing
        // (sales may leave recommendation incomplete and still save).
        $canHigherFillReco = ($isBmReviewer || $isClusterReviewer || $isSuperOps)
            && in_array($recoStatus, ['Draft', 'Rejected'], true)
            && (! $workspaceLocked || $canOverrideLock);
        $canEditRecoCore = $canEditReco || $canApproveReco || $canHigherFillReco;
        $recoBankEmpty = ! filled($brShow['suggested_bank'] ?? null) && ! filled($brShow['bank_id'] ?? null);
        $canSelectRecoBank = $canEditRecoCore
            || (
                $recoBankEmpty
                && ($isBmReviewer || $isClusterReviewer || $isSuperOps)
                && $recoStatus !== 'Approved'
                && (! $workspaceLocked || $canOverrideLock)
            );

        $bmId = $this->resolveCaseBranchManagerId($case);
        $branchManager = $bmId
            ? User::query()->find($bmId, ['id', 'name', 'job_role', 'crm_role_type', 'mobile', 'reports_to_user_id'])
            : null;
        $recoContacts = $this->resolveRecommendationContacts($case, $branchManager);

        $isCaseBm = $bmId && (int) $user->id === (int) $bmId;
        $canManageBankingAccess = (! $workspaceLocked || $canOverrideLock) && (
            $isCaseBm
            || $user->hasCrmPermission('bm_allocation_guard')
            || $user->hasCrmPermission('manage_permissions_guard')
            || $user->isSuperAdmin()
        );

        $progress = $this->caseProgressSteps($case);

        $canViewFollowups = $user->isSuperAdmin()
            || $user->hasCrmPermission('customer_visits_guard')
            || $user->hasCrmPermission('edit_case_workspace_guard')
            || $user->hasCrmPermission('manage_permissions_guard');

        // Documents checklist UI is deferred for a later release.
        $documentsFeatureEnabled = false;
        $workspaceTabs = [
            'overview' => ['label' => 'Overview', 'icon' => 'bi-grid'],
        ];
        if ($this->caseHasConnectorDetails($case)) {
            $workspaceTabs['connector'] = ['label' => 'Connector', 'icon' => 'bi-person-vcard'];
        }
        $workspaceTabs['customer'] = ['label' => 'Customer', 'icon' => 'bi-person'];
        $workspaceTabs['recommendation'] = ['label' => 'Recommendation', 'icon' => 'bi-lightbulb'];
        if ($documentsFeatureEnabled) {
            $workspaceTabs['documents'] = ['label' => 'Documents', 'icon' => 'bi-file-earmark'];
        }
        $workspaceTabs['banking'] = ['label' => 'Banking', 'icon' => 'bi-bank'];
        // Branch MIS tab removed from case workspace — commercials live in Banking
        // Disbursement Details; MIS exports/reports still use branch_mis backend.
        if ($canViewFollowups) {
            $workspaceTabs['followups'] = ['label' => 'Follow-ups', 'icon' => 'bi-geo-alt'];
        }

        // Prefer explicit ?tab= (sidebar / list deep-link); else consume session from module hub.
        // Legacy keys map into consolidated tabs + in-pane sections.
        $requestedTab = (string) request('tab', session('cw_tab', 'overview'));
        [$activeTab, $activeSection] = $this->resolveWorkspaceTab(
            $requestedTab,
            (string) request('section', ''),
            array_keys($workspaceTabs)
        );
        session()->forget('cw_tab');

        $scope = $this->scopedOrgIds();
        $reassignUsers = ($canReassign || $canEdit)
            ? $this->salesUsers($scope, $case->goal_org_unit_id)
            : collect();

        $bankingEditorIds = $case->bankingEditorIds();
        $bankingEditors = $bankingEditorIds !== []
            ? User::query()->whereIn('id', $bankingEditorIds)->orderBy('name')
                ->get(['id', 'name', 'job_role', 'crm_role_type'])
            : collect();
        $bankingShareCandidates = $canManageBankingAccess
            ? $this->salesUsers($scope, $case->goal_org_unit_id)
                ->reject(fn ($u) => in_array((int) $u->id, $bankingEditorIds, true)
                    || (int) $u->id === (int) $user->id)
                ->values()
            : collect();

        // Backfill Overview for stage notes saved before bank-query sync existed.
        foreach ($case->bankApplications as $bankApp) {
            $stages = $bankApp->normalizedProcessStages();
            foreach (['legal', 'technical', 'credit'] as $stageKey) {
                $note = trim((string) ($stages[$stageKey]['note'] ?? ''));
                $completed = (bool) ($stages[$stageKey]['completed'] ?? false);
                if ($note === '' || $completed) {
                    continue;
                }
                $ref = 'BQ-S'.$bankApp->id.'-'.strtoupper($stageKey);
                $exists = $case->bankQueries->first(
                    fn ($q) => $q->query_ref === $ref && $q->status !== 'Resolved'
                );
                if ($exists) {
                    continue;
                }
                $row = \App\Models\GoalBankQuery::withTrashed()->firstOrNew(['query_ref' => $ref]);
                if ($row->trashed()) {
                    $row->restore();
                }
                $row->fill([
                    'goal_loan_case_id' => $case->id,
                    'goal_bank_application_id' => $bankApp->id,
                    'details' => $bankApp->stageLabel($stageKey).' ('.$bankApp->lender_name.'): '.$note,
                    'responsible_user_id' => (int) ($case->owner_id ?: $user->id),
                    'raised_at' => ! empty($stages[$stageKey]['noted_at'])
                        ? \Carbon\Carbon::parse($stages[$stageKey]['noted_at'])
                        : now(),
                    'due_at' => $row->due_at ?: now()->addDays(3)->toDateString(),
                    'status' => 'Open',
                    'blocks_processing' => true,
                    'created_by' => (int) ($stages[$stageKey]['noted_by'] ?? $user->id),
                    'resolution_remarks' => null,
                    'resolved_by' => null,
                    'resolved_at' => null,
                ]);
                $row->save();
                if (! $case->bankQueries->contains('id', $row->id)) {
                    $case->setRelation('bankQueries', $case->bankQueries->push($row));
                }
            }
        }

        $openQuery = $case->bankQueries
            ->first(fn ($q) => $q->status !== 'Resolved');

        $activeSanction = $case->sanctions->firstWhere('status', 'Active');
        $verifiedDisbTotal = (float) $case->disbursements->whereNotNull('verified_at')->sum('amount');
        $pendingDisbTotal = (float) $case->disbursements
            ->whereNull('verified_at')
            ->where('status', 'Pending Verification')
            ->sum('amount');
        $sanctionCap = (float) ($activeSanction?->sanction_amount ?? $case->sanction_amount ?? 0);

        $docs = $this->ensureDocumentChecklist($case);
        $summary = $this->summarizeCaseDocuments($case);
        $docSummary = [
            'required' => $summary['required'],
            'received' => $summary['received'],
            'uploaded' => $summary['uploaded'],
            'pending' => $summary['pending'],
            'verified' => $summary['verified'],
            'rejected' => $summary['rejected'],
            'missing' => $summary['missing'],
        ];

        $products = Product::query()
            ->where('product_status', 1)
            ->orderBy('product_name')
            ->get(['id', 'product_name']);

        return view('goal.cases.show', compact(
            'case',
            'next',
            'canEdit',
            'canEditBanking',
            'canCorrectPmsMail',
            'canManageBankingAccess',
            'bankingEditors',
            'bankingShareCandidates',
            'canEditReco',
            'canEditRecoCore',
            'canSubmitReco',
            'canBmSubmitToCluster',
            'canClusterFinalFromDraft',
            'canApproveReco',
            'canSelectRecoBank',
            'recoBankEmpty',
            'submitRecoTarget',
            'recoStatus',
            'recoReviewStage',
            'canAdvanceStatus',
            'canCloseCase',
            'workspaceLocked',
            'canDisburse',
            'canReassign',
            'canVerifyDocs',
            'canPms',
            'branchManager',
            'recoContacts',
            'progress',
            'activeTab',
            'activeSection',
            'workspaceTabs',
            'reassignUsers',
            'openQuery',
            'activeSanction',
            'verifiedDisbTotal',
            'pendingDisbTotal',
            'sanctionCap',
            'docSummary',
            'products',
            'documentsFeatureEnabled'
        ));
    }

    public function grantBankingAccess(Request $request, GoalLoanCase $case)
    {
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'banking')) {
            return $redirect;
        }

        $user = auth()->user();
        $bmId = $this->resolveCaseBranchManagerId($case);
        $canManage = $user->isSuperAdmin()
            || $user->hasCrmPermission('manage_permissions_guard')
            || $user->hasCrmPermission('bm_allocation_guard')
            || ($bmId && (int) $user->id === (int) $bmId);
        if (! $canManage) {
            abort(403, 'Only the case BM (or admin) can share Banking access.');
        }

        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);
        $shareId = (int) $data['user_id'];
        $scope = $this->scopedOrgIds();
        $allowed = $this->salesUsers($scope, $case->goal_org_unit_id)->firstWhere('id', $shareId);
        if (! $allowed) {
            return $this->ajaxFail(['user_id' => 'Select a Sales user in this branch / scope.'], 'banking');
        }

        $case->grantBankingEditor($shareId);
        $case->save();

        GoalCaseAudit::record($case, 'banking_access', 'Banking access granted', $user, [
            'to' => $allowed->name,
            'user_id' => $shareId,
            'body' => $allowed->name.' can now edit Banking on this case.',
        ]);

        return $this->ajaxOk($allowed->name.' can now edit Banking on this case.', 'banking');
    }

    public function revokeBankingAccess(Request $request, GoalLoanCase $case)
    {
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'banking')) {
            return $redirect;
        }

        $user = auth()->user();
        $bmId = $this->resolveCaseBranchManagerId($case);
        $canManage = $user->isSuperAdmin()
            || $user->hasCrmPermission('manage_permissions_guard')
            || $user->hasCrmPermission('bm_allocation_guard')
            || ($bmId && (int) $user->id === (int) $bmId);
        if (! $canManage) {
            abort(403, 'Only the case BM (or admin) can revoke Banking access.');
        }

        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);
        $shareId = (int) $data['user_id'];
        $case->revokeBankingEditor($shareId);
        $case->save();

        $name = User::query()->whereKey($shareId)->value('name') ?: ('User #'.$shareId);

        GoalCaseAudit::record($case, 'banking_access', 'Banking access revoked', $user, [
            'from' => $name,
            'user_id' => $shareId,
            'body' => $name.' can no longer edit Banking on this case.',
        ]);

        return $this->ajaxOk($name.' can no longer edit Banking on this case.', 'banking');
    }

    /**
     * Map legacy / hub tab keys onto the consolidated workspace tabs.
     *
     * @param  list<string>  $visibleTabs
     * @return array{0: string, 1: string}
     */
    protected function resolveWorkspaceTab(string $requestedTab, string $requestedSection, array $visibleTabs): array
    {
        $legacy = [
            'lenders' => ['banking', 'lenders'],
            'queries' => ['banking', 'queries'],
            'sanction' => ['banking', 'sanction'],
            'disbursement' => ['banking', 'disbursement'],
            'mis' => ['banking', 'disbursement'],
            'visits' => ['followups', 'visits'],
            'activity' => ['followups', 'activity'],
            'pending_approval' => ['recommendation', ''],
        ];

        if (isset($legacy[$requestedTab])) {
            [$tab, $section] = $legacy[$requestedTab];
        } elseif ($requestedTab === 'banking') {
            $tab = 'banking';
            $section = $requestedSection !== '' ? $requestedSection : 'lenders';
        } elseif ($requestedTab === 'followups') {
            $tab = 'followups';
            $section = $requestedSection !== '' ? $requestedSection : 'visits';
        } else {
            $tab = $requestedTab;
            $section = '';
        }

        $bankingSections = ['lenders', 'queries', 'sanction', 'disbursement'];
        $followSections = ['visits', 'activity'];

        if ($tab === 'banking' && ! in_array($section, $bankingSections, true)) {
            $section = 'lenders';
        }
        if ($tab === 'followups' && ! in_array($section, $followSections, true)) {
            $section = 'visits';
        }

        if (! in_array($tab, $visibleTabs, true)) {
            // Hidden by role — fall back to overview (or first visible).
            $tab = in_array('overview', $visibleTabs, true) ? 'overview' : ($visibleTabs[0] ?? 'overview');
            $section = '';
        }

        return [$tab, $section];
    }

    public function updateWorkspace(Request $request, GoalLoanCase $case)
    {
        $user = auth()->user();
        $cwTabGate = (string) $request->input('cw_tab', 'overview');
        $roleGate = (int) ($user->crm_role_type ?? -1);
        $jobGate = strtolower(trim((string) ($user->job_role ?? '')));
        $isRecoHigherAuth = $cwTabGate === 'recommendation' && (
            $user->isSuperAdmin()
            || $user->hasCrmPermission('manage_permissions_guard')
            || $user->hasCrmPermission('bm_allocation_guard')
            || $user->hasCrmPermission('approve_bm_reco_guard')
            || $roleGate === 8
            || $roleGate === 7
            || in_array($jobGate, ['bm', 'branch_manager'], true)
        );
        if (! $user->hasCrmPermission('edit_case_workspace_guard') && ! $isRecoHigherAuth) {
            $this->requireGoalPermission('edit_case_workspace_guard');
        }
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, $cwTabGate)) {
            return $redirect;
        }

        $mobileRule = PhoneNumber::mobileRules(false);
        $request->merge([
            'loan_amount' => $this->parseAmount($request->input('loan_amount')),
        ]);
        $data = $request->validate([
            'customer_name' => 'required|string|max:150',
            'mobile' => PhoneNumber::mobileRules(true),
            'product' => 'nullable|string|max:100',
            'loan_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'consent_recorded' => 'nullable|boolean',
            'lender_name' => 'nullable|string|max:150',
            'application_ref' => 'nullable|string|max:100',
            'customer_details' => 'nullable|array',
            'customer_details.applicant.name' => 'nullable|string|max:150',
            'customer_details.applicant.mobile' => $mobileRule,
            'customer_details.applicant.email' => 'nullable|email|max:150',
            'customer_details.applicant.official_email' => 'nullable|email|max:150',
            'customer_details.co_applicant.mobile' => $mobileRule,
            'customer_details.co_applicant.email' => 'nullable|email|max:150',
            'customer_details.co_applicant.official_email' => 'nullable|email|max:150',
            'customer_details.documents' => 'nullable|array',
            'customer_details.documents.*.key' => 'nullable|string|max:60',
            'customer_details.documents.*.label' => 'nullable|string|max:120',
            'customer_details.documents.*.status' => 'nullable|in:Pending,Verified,Rejected,Uploaded',
            'customer_details.documents.*.reviewer' => 'nullable|string|max:120',
            'customer_details.documents.*.rejection_reason' => 'nullable|string|max:500',
            'bm_reco' => 'nullable|array',
            'collateral' => 'nullable|array',
            'existing_loans' => 'nullable|array',
            'branch_mis' => 'nullable|array',
            'cw_tab' => 'nullable|string|max:40',
        ], array_merge([
            'customer_name.required' => 'Customer name is required.',
            'loan_amount.numeric' => 'Enter a valid requested amount.',
            'loan_amount.min' => 'Requested amount must be zero or greater.',
            'consent_recorded.boolean' => 'Consent recorded is required.',
        ], PhoneNumber::messages('mobile'), PhoneNumber::messages('customer_details.applicant.mobile'), PhoneNumber::messages('customer_details.co_applicant.mobile')));

        if ((string) ($data['cw_tab'] ?? $request->input('cw_tab', '')) === 'customer') {
            $customerErrors = [];
            if (trim((string) ($data['product'] ?? '')) === '') {
                $customerErrors['product'] = 'Product is required.';
            }
            if (($data['loan_amount'] ?? null) === null || (float) $data['loan_amount'] <= 0) {
                $customerErrors['loan_amount'] = 'Requested amount is required.';
            }
            $case->loadMissing('lead:id,source,consent_recorded');
            if (! $request->boolean('consent_recorded')) {
                $customerErrors['consent_recorded'] = 'Consent recorded is required.';
            }
            if ($customerErrors !== []) {
                return $this->workspaceValidationError($request, $customerErrors, 'customer');
            }
        }

        // Use the full posted customer_details payload. $request->validate() / validated()
        // drops nested keys that are not listed in the rules (e.g. father_name, employment),
        // which made most Customer-tab fields appear to "save" then vanish on reload.
        $incomingCd = is_array($request->input('customer_details'))
            ? $request->input('customer_details')
            : [];

        $docs = data_get($incomingCd, 'documents', []);
        if (is_array($docs)) {
            foreach ($docs as $i => $doc) {
                if (($doc['status'] ?? '') === 'Rejected' && empty(trim((string) ($doc['rejection_reason'] ?? '')))) {
                    return $this->workspaceValidationError(
                        $request,
                        ["customer_details.documents.$i.rejection_reason" => 'Rejection reason is required for rejected documents.'],
                        $data['cw_tab'] ?? 'documents'
                    );
                }
            }
        }

        // Empty co-applicant / optional selects often post as "" — normalize before required checks.
        $incomingCd = $this->normalizeCustomerDetailsInput($incomingCd);
        if ($incomingCd !== []) {
            $reqErrors = GoalCaseRequiredFields::validateCustomerDetails($incomingCd);
            if ($reqErrors !== []) {
                return $this->workspaceValidationError(
                    $request,
                    $reqErrors,
                    $data['cw_tab'] ?? 'customer'
                );
            }
        }
        $mergedCd = $this->mergeWorkspaceJson($case->customer_details, $incomingCd);
        // Preserve verification status from stored docs — only verify endpoints may set Verified/Rejected.
        if (array_key_exists('documents', $incomingCd)) {
            $existingByKey = collect(data_get($case->customer_details, 'documents', []) ?: [])
                ->keyBy(fn ($d) => ($d['party'] ?? 'Applicant').'|'.($d['key'] ?? ''));
            $mergedDocs = [];
            foreach (array_values($incomingCd['documents'] ?? []) as $doc) {
                $k = ($doc['party'] ?? 'Applicant').'|'.($doc['key'] ?? '');
                $prev = $existingByKey->get($k, []);
                $incomingStatus = $doc['status'] ?? null;
                if (in_array($incomingStatus, ['Verified', 'Rejected'], true)) {
                    $doc['status'] = $prev['status'] ?? 'Pending';
                    $doc['reviewer'] = $prev['reviewer'] ?? null;
                    $doc['rejection_reason'] = $prev['rejection_reason'] ?? null;
                }
                // Keep file path / upload metadata from stored row unless newly uploaded elsewhere.
                foreach (['path', 'storage_path', 'file_name', 'uploaded_at', 'uploaded_by', 'uploaded_by_id'] as $fileKey) {
                    if (empty($doc[$fileKey]) && ! empty($prev[$fileKey])) {
                        $doc[$fileKey] = $prev[$fileKey];
                    }
                }
                $mergedDocs[] = $doc;
            }
            $mergedCd['documents'] = $mergedDocs;
        }

        // Keep top-level identity in sync with applicant form fields when provided
        $applicantName = trim((string) data_get($incomingCd, 'applicant.name', ''));
        $applicantMobile = preg_replace('/\D+/', '', (string) data_get($incomingCd, 'applicant.mobile', ''));
        if ($applicantName !== '') {
            $data['customer_name'] = $applicantName;
            data_set($mergedCd, 'applicant.name', $applicantName);
        }
        if ($applicantMobile !== '') {
            $data['mobile'] = $applicantMobile;
            data_set($mergedCd, 'applicant.mobile', $applicantMobile);
        }

        $previousProduct = (string) ($case->product ?? '');
        $previousAmount = $this->parseAmount($case->loan_amount);
        $case->customer_name = $data['customer_name'];
        $case->mobile = $data['mobile'] ?? $case->mobile;
        if (array_key_exists('product', $data)) {
            $case->product = $data['product'] ?? $case->product;
        }
        if (array_key_exists('loan_amount', $data)) {
            $parsedAmount = $this->parseAmount($data['loan_amount']);
            if ($parsedAmount !== null && (float) $parsedAmount > 0) {
                $case->loan_amount = $parsedAmount;
            } elseif ($case->loan_amount === null || (float) $case->loan_amount == 0.0) {
                // Blank / 0.00 from form — keep lead amount instead of wiping.
                $case->loadMissing('lead:id,loan_amount');
                if ($case->lead && $case->lead->loan_amount !== null && (float) $case->lead->loan_amount > 0) {
                    $case->loan_amount = $case->lead->loan_amount;
                }
            }
            // else keep the existing positive case amount
        }
        $case->lender_name = $data['lender_name'] ?? $case->lender_name;
        $case->application_ref = $data['application_ref'] ?? $case->application_ref;
        $before = [
            'customer_name' => $case->customer_name,
            'mobile' => $case->mobile,
            'product' => $case->product,
            'loan_amount' => (string) $case->loan_amount,
        ];

        if ((string) ($data['cw_tab'] ?? $request->input('cw_tab', '')) === 'customer' && $request->boolean('consent_recorded')) {
            $prevConsent = data_get($mergedCd, 'consent');
            if (! is_array($prevConsent) || empty($prevConsent['recorded'])) {
                $mergedCd['consent'] = [
                    'recorded' => true,
                    'recorded_at' => now()->toIso8601String(),
                    'recorded_by' => auth()->id(),
                ];
            }
            if ($case->lead && ! $case->lead->consent_recorded) {
                $case->lead->consent_recorded = true;
                $case->lead->save();
            }
        }
        // Customer tab saved with a real name → case becomes visible in Loan Cases list.
        if ((string) ($data['cw_tab'] ?? $request->input('cw_tab', '')) === 'customer'
            && trim((string) ($data['customer_name'] ?? $case->customer_name ?? '')) !== ''
        ) {
            unset($mergedCd['pending_customer']);
        }
        $case->customer_details = $mergedCd;
        $prevEquifax = data_get($case->bm_reco, 'equifax');
        $prevBm = is_array($case->bm_reco) ? $case->bm_reco : [];
        $prevRecoStatus = (string) ($prevBm['approval_status'] ?? $prevBm['status'] ?? 'Draft');
        $cwTabEarly = (string) ($data['cw_tab'] ?? $request->input('cw_tab', 'customer'));
        // Prefer full posted bm_reco / collateral / loans (same validated()-key trap as customer_details).
        $incomingBm = $request->input('bm_reco');
        if (is_array($incomingBm)) {
            unset($incomingBm['equifax']); // Equifax managed via dedicated record route
            // Approval workflow fields are controlled by submit/review routes only.
            unset(
                $incomingBm['approval_status'],
                $incomingBm['status'],
                $incomingBm['submitted_at'],
                $incomingBm['submitted_by'],
                $incomingBm['submitted_by_id'],
                $incomingBm['bm_reviewed_at'],
                $incomingBm['bm_reviewed_by'],
                $incomingBm['bm_reviewed_by_id'],
                $incomingBm['approved_at'],
                $incomingBm['approved_by'],
                $incomingBm['approved_by_id'],
                $incomingBm['rejected_at'],
                $incomingBm['rejected_by'],
                $incomingBm['rejected_by_id'],
                $incomingBm['rejection_reason'],
                $incomingBm['rejected_stage']
            );
        } else {
            $incomingBm = $data['bm_reco'] ?? null;
        }
        $prevRecoNorm = in_array($prevRecoStatus, ['Submitted', ''], true)
            ? ($prevRecoStatus === 'Submitted' ? 'Pending BM' : 'Draft')
            : $prevRecoStatus;
        $authUser = auth()->user();
        $roleFill = (int) ($authUser->crm_role_type ?? -1);
        $jobFill = strtolower(trim((string) ($authUser->job_role ?? '')));
        $isSuperFill = $authUser->isSuperAdmin() || $authUser->hasCrmPermission('manage_permissions_guard');
        $isBmFill = $roleFill === 8 || in_array($jobFill, ['bm', 'branch_manager'], true)
            || $authUser->hasCrmPermission('bm_allocation_guard');
        $isClusterFill = $roleFill === 7 || $authUser->hasCrmPermission('approve_bm_reco_guard');
        $isHigherRecoFill = $isBmFill || $isClusterFill || $isSuperFill;
        $isCaseAssigneeFill = (int) ($case->owner_id ?? 0) === (int) $authUser->id;

        // BM/Cluster may complete bank / requirement / remarks while Draft/Rejected or while reviewing.
        if (
            $cwTabEarly === 'recommendation'
            && is_array($incomingBm)
            && $isHigherRecoFill
            && ! $isCaseAssigneeFill
            && in_array($prevRecoNorm, ['Draft', 'Rejected', 'Pending BM', 'Pending Cluster', 'Submitted'], true)
        ) {
            $filledBm = $prevBm;
            $coreKeys = [
                'bank_id', 'suggested_bank', 'bank_code', 'bank_branch',
                'banker_name', 'banker_contact', 'banker_mail',
                'amount', 'recommended_amount', 'requirement',
                'remarks', 'by', 'date',
            ];
            foreach ($coreKeys as $key) {
                if (array_key_exists($key, $incomingBm)) {
                    $filledBm[$key] = is_string($incomingBm[$key])
                        ? trim($incomingBm[$key])
                        : $incomingBm[$key];
                }
            }
            $filledBm = $this->hydrateBmRecoBankFromMaster($filledBm);
            $reqAmt = \App\Helpers\MoneyFormatter::parseAmount($filledBm['amount'] ?? $filledBm['required_amount'] ?? null);
            $recAmt = \App\Helpers\MoneyFormatter::parseAmount($filledBm['recommended_amount'] ?? null);
            if (
                $reqAmt !== null
                && $recAmt !== null
                && (float) $recAmt > ((float) $reqAmt + 0.009)
            ) {
                return $this->ajaxFail([
                    'bm_reco.recommended_amount' => 'Recommended amount must be less than or equal to required amount.',
                ], 'recommendation');
            }
            $filledBm = $this->stampBmRecoBankSelector($filledBm, $prevBm, $prevRecoNorm, $authUser);
            if (! filled($filledBm['approval_status'] ?? null) && ! filled($filledBm['status'] ?? null)) {
                $filledBm['approval_status'] = 'Draft';
                $filledBm['status'] = 'Draft';
            }
            $case->bm_reco = $filledBm;
            if (filled($filledBm['suggested_bank'] ?? null)) {
                $case->lender_name = (string) $filledBm['suggested_bank'];
            }
            if (filled($filledBm['requirement'] ?? null)) {
                $case->product = (string) $filledBm['requirement'];
            }
            $case->save();
            GoalCaseAudit::record($case, 'bm_reco', 'Recommendation details updated by BM / Cluster', $authUser, [
                'suggested_bank' => $filledBm['suggested_bank'] ?? null,
                'bank_code' => $filledBm['bank_code'] ?? null,
                'bank_branch' => $filledBm['bank_branch'] ?? null,
            ]);

            return $this->ajaxOk('Recommendation details saved.', 'recommendation', true);
        }

        if ($cwTabEarly === 'recommendation' && in_array($prevRecoNorm, ['Pending BM', 'Pending Cluster', 'Approved'], true)) {
            return $this->ajaxFail([
                'bm_reco' => 'Recommendation is '.$prevRecoNorm.' and locked. Reject at the current stage to allow edits, or wait for Cluster final approval.',
            ], 'recommendation');
        }
        if ($cwTabEarly === 'recommendation' && is_array($incomingBm)) {
            $requiredAmt = \App\Helpers\MoneyFormatter::parseAmount($incomingBm['amount'] ?? $incomingBm['required_amount'] ?? null);
            $recommendedAmt = \App\Helpers\MoneyFormatter::parseAmount($incomingBm['recommended_amount'] ?? null);
            if (
                $requiredAmt !== null
                && $recommendedAmt !== null
                && (float) $recommendedAmt > ((float) $requiredAmt + 0.009)
            ) {
                return $this->ajaxFail([
                    'bm_reco.recommended_amount' => 'Recommended amount must be less than or equal to required amount.',
                ], 'recommendation');
            }
        }
        $case->bm_reco = $this->mergeWorkspaceJson($case->bm_reco, $incomingBm);
        if ($cwTabEarly === 'recommendation') {
            $authUser = auth()->user();
            $mergedBmStamp = is_array($case->bm_reco) ? $case->bm_reco : [];
            // Prefer posted recommendation date only when selector stamp allows / first fill.
            $postedDate = is_array($incomingBm) ? trim((string) ($incomingBm['date'] ?? '')) : '';
            if ($postedDate !== '' && ! filled($prevBm['date'] ?? null)) {
                $mergedBmStamp['date'] = $postedDate;
            } elseif ($postedDate !== '' && $prevRecoNorm === 'Rejected') {
                $mergedBmStamp['date'] = $postedDate;
            } elseif (filled($prevBm['date'] ?? null)) {
                $mergedBmStamp['date'] = $prevBm['date'];
            }
            $mergedBmStamp = $this->stampBmRecoBankSelector($mergedBmStamp, $prevBm, $prevRecoNorm, $authUser);
            if (! filled($mergedBmStamp['approval_status'] ?? null) && ! filled($mergedBmStamp['status'] ?? null)) {
                $mergedBmStamp['approval_status'] = 'Draft';
                $mergedBmStamp['status'] = 'Draft';
            }
            // Contacts always mirror case team (owner chain + BM); not free-typed.
            $mergedBmStamp['contacts'] = $this->resolveRecommendationContacts($case);
            $mergedBmStamp = $this->hydrateBmRecoBankFromMaster($mergedBmStamp);
            $case->bm_reco = $mergedBmStamp;
        }
        if (is_array($prevEquifax) && (
            ! empty($prevEquifax['path'])
            || ! empty($prevEquifax['received'])
            || filled($prevEquifax['recorded_at'] ?? null)
        )) {
            $mergedBm = is_array($case->bm_reco) ? $case->bm_reco : [];
            $mergedBm['equifax'] = $prevEquifax;
            $case->bm_reco = $mergedBm;
        }

        // Keep Borrower Profile (age/DOB/PAN/etc.) in sync with Customer tab.
        $cwTab = (string) ($data['cw_tab'] ?? $request->input('cw_tab', 'customer'));
        [$syncedCd, $syncedBm] = $this->syncBorrowerProfileWithCustomer(
            is_array($case->customer_details) ? $case->customer_details : [],
            is_array($case->bm_reco) ? $case->bm_reco : [],
            $cwTab
        );
        $case->customer_details = $syncedCd;
        $case->bm_reco = $syncedBm;
        if ($cwTab === 'customer') {
            $bm = is_array($case->bm_reco) ? $case->bm_reco : [];
            $storedAmount = $this->parseAmount($bm['amount'] ?? $bm['required_amount'] ?? null);
            $newAmount = $this->parseAmount($case->loan_amount);
            $amountFollowsCustomer = $storedAmount === null
                || $storedAmount <= 0
                || ($previousAmount !== null && abs($storedAmount - $previousAmount) < 0.009);
            if ($newAmount !== null && $newAmount > 0 && $amountFollowsCustomer) {
                $bm['amount'] = $newAmount;
            }
            $storedRequirement = trim((string) ($bm['requirement'] ?? ''));
            if (filled($case->product) && ($storedRequirement === '' || $storedRequirement === $previousProduct)) {
                $bm['requirement'] = (string) $case->product;
            }
            $case->bm_reco = $bm;
        }
        $incomingCollateral = $request->input('collateral');
        $case->collateral = $this->mergeWorkspaceJson(
            $case->collateral,
            is_array($incomingCollateral) ? $incomingCollateral : ($data['collateral'] ?? null)
        );
        $incomingLoans = $request->input('existing_loans');
        if (! is_array($incomingLoans)) {
            $incomingLoans = $data['existing_loans'] ?? null;
        }
        if (is_array($incomingLoans)) {
            if (array_key_exists('bt_source', $incomingLoans)) {
                $bt = $incomingLoans['bt_source'];
                if (is_array($bt) && (isset($bt[0]) || $bt === [])) {
                    $incomingLoans['bt_source'] = array_values(array_filter(
                        array_map(function ($row) {
                            if (! is_array($row)) {
                                return null;
                            }
                            foreach (['loan_amt', 'emi', 'roi'] as $moneyKey) {
                                if (array_key_exists($moneyKey, $row) && $row[$moneyKey] !== null && $row[$moneyKey] !== '') {
                                    $parsed = $this->parseAmount($row[$moneyKey]);
                                    $row[$moneyKey] = $parsed !== null ? $parsed : $row[$moneyKey];
                                }
                            }

                            return $row;
                        }, $bt),
                        static fn ($row) => is_array($row)
                    ));
                }
            }
            if (array_key_exists('rows', $incomingLoans) && is_array($incomingLoans['rows'])) {
                $incomingLoans['rows'] = array_values(array_filter(
                    $incomingLoans['rows'],
                    static fn ($row) => is_array($row)
                ));
            }
        }
        $case->existing_loans = $this->mergeWorkspaceJson($case->existing_loans, $incomingLoans);
        if (is_array($incomingLoans)) {
            $mergedLoans = is_array($case->existing_loans) ? $case->existing_loans : [];
            if (array_key_exists('bt_source', $incomingLoans)) {
                $mergedLoans['bt_source'] = $incomingLoans['bt_source'];
            }
            if (array_key_exists('rows', $incomingLoans)) {
                $mergedLoans['rows'] = $incomingLoans['rows'];
            }
            $case->existing_loans = $mergedLoans;
        }
        if (array_key_exists('branch_mis', $data) || ($data['cw_tab'] ?? '') === 'mis') {
            $case->branch_mis = app(\App\Services\Goal\GoalBranchMisService::class)
                ->apply($case, $data['branch_mis'] ?? []);
        } else {
            $case->branch_mis = $this->mergeWorkspaceJson($case->branch_mis, $data['branch_mis'] ?? null);
        }
        $case->save();
        $this->syncLinkedLeadFromCase($case);

        GoalCaseAudit::record($case, 'updated', 'Case details updated', auth()->user(), [
            'from' => json_encode($before),
            'to' => json_encode([
                'customer_name' => $case->customer_name,
                'mobile' => $case->mobile,
                'product' => $case->product,
                'loan_amount' => (string) $case->loan_amount,
            ]),
        ]);

        $tab = $data['cw_tab'] ?? 'customer';
        if ($request->expectsJson() || $request->ajax()) {
            $live = $this->workspaceLivePayload($case);

            return response()->json([
                'success' => true,
                'message' => 'Case workspace saved.',
                'cw_tab' => $tab,
                'reload' => false,
                'customer_name' => $live['customer_name'] ?? $case->customer_name,
                'mobile' => $live['mobile'] ?? $case->mobile,
                'borrower_profile' => data_get($case->bm_reco, 'profile', []) ?: [],
                'customer_details' => [
                    'applicant' => data_get($case->customer_details, 'applicant', []) ?: [],
                    'co_applicant' => data_get($case->customer_details, 'co_applicant', []) ?: [],
                    'employment' => data_get($case->customer_details, 'employment', []) ?: [],
                    'residence' => data_get($case->customer_details, 'residence', []) ?: [],
                    'property' => data_get($case->customer_details, 'property', []) ?: [],
                    'purpose' => data_get($case->customer_details, 'purpose'),
                    'tenure' => data_get($case->customer_details, 'tenure', data_get($case->customer_details, 'loan.tenure')),
                    'preferred_contact_time' => data_get($case->customer_details, 'preferred_contact_time'),
                    'obligations' => data_get($case->customer_details, 'obligations'),
                ],
                'live' => $live,
            ]);
        }

        return back()
            ->with('success', 'Case workspace saved.')
            ->with('cw_tab', $tab);
    }

    /**
     * @param  array<string, string|array<int, string>>  $errors
     */
    protected function workspaceValidationError(Request $request, array $errors, string $tab = 'customer')
    {
        $normalized = [];
        foreach ($errors as $key => $message) {
            $normalized[$key] = is_array($message) ? array_values($message) : [(string) $message];
        }

        if ($request->expectsJson() || $request->ajax()) {
            $first = collect($normalized)->flatten()->first() ?: 'Please fix the highlighted fields.';

            return response()->json([
                'message' => $first,
                'errors' => $normalized,
                'cw_tab' => $tab,
            ], 422);
        }

        $flat = [];
        foreach ($normalized as $key => $messages) {
            $flat[$key] = $messages[0] ?? 'Invalid.';
        }

        return back()
            ->withInput()
            ->withErrors($flat)
            ->with('cw_tab', $tab);
    }

    protected function assertCaseInScope(GoalLoanCase $case): void
    {
        $scope = $this->scopedOrgIds();
        if ($scope !== [] && $case->goal_org_unit_id && !in_array((int) $case->goal_org_unit_id, array_map('intval', $scope), true)) {
            abort(403, 'Unauthorized action.');
        }
        $this->assertSalesOwnsCase($case);
    }

    protected function mergeWorkspaceJson($existing, $incoming): array
    {
        $base = is_array($existing) ? $existing : [];
        $in = is_array($incoming) ? $incoming : [];
        if ($in === []) {
            return $base;
        }

        return array_replace_recursive($base, $in);
    }

    /**
     * Fill missing bank_code / bank_branch / suggested_bank from Goal bank master when bank_id is known.
     *
     * @param  array<string, mixed>  $br
     * @return array<string, mixed>
     */
    /**
     * Stamp "Bank Recommended by" / date to the user who selects or changes the bank.
     * Viewing or saving other fields does not change the name.
     *
     * @param  array<string, mixed>  $incoming
     * @param  array<string, mixed>  $previous
     * @return array<string, mixed>
     */
    protected function stampBmRecoBankSelector(array $incoming, array $previous, string $prevStatus, $authUser): array
    {
        $prevBy = trim((string) ($previous['by'] ?? $previous['recommended_by'] ?? ''));
        $prevById = (int) ($previous['by_user_id'] ?? 0);
        $prevDate = trim((string) ($previous['date'] ?? ''));
        $prevBankKey = strtolower(trim(
            (string) ($previous['bank_id'] ?? '').'|'.(string) ($previous['suggested_bank'] ?? '').'|'.(string) ($previous['bank_code'] ?? '')
        ));
        $nextBankKey = strtolower(trim(
            (string) ($incoming['bank_id'] ?? '').'|'.(string) ($incoming['suggested_bank'] ?? '').'|'.(string) ($incoming['bank_code'] ?? '')
        ));
        $hasBank = $nextBankKey !== '' && $nextBankKey !== '||';
        $bankChanged = $hasBank && $nextBankKey !== $prevBankKey;
        $firstSelect = $hasBank && ($prevBankKey === '' || $prevBankKey === '||');
        // Bank present but Recommended by never saved (common on direct submit/approve).
        $missingSelector = $hasBank && $prevBy === '';

        // Bank selected/changed, or first time filling missing by → stamp current user.
        if ($firstSelect || $bankChanged || $missingSelector) {
            $incoming['by'] = (string) ($authUser->name ?? '');
            $incoming['by_user_id'] = (int) ($authUser->id ?? 0);
            if ($firstSelect || $bankChanged || $prevDate === '') {
                $incoming['date'] = now()->format('d-m-Y');
            } elseif ($prevDate !== '') {
                $incoming['date'] = $prevDate;
            }

            return $incoming;
        }

        // No bank change: keep previous selector (ignore posted/logged-in name).
        if ($prevBy !== '') {
            $incoming['by'] = $prevBy;
            if ($prevById > 0) {
                $incoming['by_user_id'] = $prevById;
            }
        }
        if ($prevDate !== '') {
            $incoming['date'] = $prevDate;
        }

        return $incoming;
    }

    protected function hydrateBmRecoBankFromMaster(array $br): array
    {
        $bankId = (int) ($br['bank_id'] ?? 0);
        if ($bankId <= 0) {
            // Fallback: parse "Name (CODE)" from suggested bank label.
            $label = trim((string) ($br['suggested_bank'] ?? ''));
            if ($label !== '' && preg_match('/^(.*)\s*\(([^)]+)\)\s*$/', $label, $m)) {
                if (! filled($br['suggested_bank'] ?? null) || str_contains($label, '(')) {
                    $br['suggested_bank'] = trim((string) ($m[1] ?? $label));
                }
                if (! filled($br['bank_code'] ?? null)) {
                    $br['bank_code'] = trim((string) ($m[2] ?? ''));
                }
            }

            return $br;
        }

        $bank = \App\Models\GoalBank::query()->find($bankId);
        if (! $bank) {
            return $br;
        }

        if (! filled($br['suggested_bank'] ?? null)) {
            $br['suggested_bank'] = (string) $bank->name;
        }
        if (! filled($br['bank_code'] ?? null) && filled($bank->code)) {
            $br['bank_code'] = (string) $bank->code;
        }
        if (! filled($br['bank_branch'] ?? null) && filled($bank->branch)) {
            $br['bank_branch'] = (string) $bank->branch;
        }

        return $br;
    }

    /**
     * Snapshot used by the case workspace JS to refresh Overview / header / cross-tab UI without reload.
     *
     * @return array<string, mixed>
     */
    protected function workspaceLivePayload(GoalLoanCase $case): array
    {
        $cd = is_array($case->customer_details) ? $case->customer_details : [];
        $app = is_array($cd['applicant'] ?? null) ? $cd['applicant'] : [];
        $emp = is_array($cd['employment'] ?? null) ? $cd['employment'] : [];
        $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
        $mobileDigits = preg_replace('/\D+/', '', (string) ($case->mobile ?? '')) ?: '';
        $mobileDisplay = strlen($mobileDigits) === 10
            ? ('+91 '.substr($mobileDigits, 0, 5).' '.substr($mobileDigits, 5))
            : ($case->mobile ? ('+91 '.$case->mobile) : '—');
        $email = trim((string) ($app['email'] ?? ($cd['email'] ?? '')));
        $fmt = function ($n): string {
            if ($n === null || $n === '') {
                return '—';
            }
            $parsed = $this->parseAmount($n);
            $num = $parsed === null ? 0.0 : $parsed;
            $neg = $num < 0;
            $num = abs($num);
            $int = (string) (int) floor($num);
            $dec = round($num - floor($num), 2);
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            if ($rest !== '') {
                $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
                $int = $rest.','.$last3;
            }
            $out = '₹ '.$int;
            if ($dec > 0) {
                $out .= '.'.str_pad((string) (int) round($dec * 100), 2, '0', STR_PAD_LEFT);
            }

            return ($neg ? '-' : '').$out;
        };

        return [
            'customer_name' => $case->enteredCustomerName(),
            'mobile' => (string) ($case->mobile ?? ''),
            'mobile_digits' => $mobileDigits,
            'mobile_display' => $mobileDisplay,
            'email' => $email !== '' ? $email : '—',
            'product' => (string) ($case->product ?: '—'),
            'loan_amount' => $case->loan_amount,
            'loan_amount_display' => $fmt($case->loan_amount),
            'branch' => (string) ($case->orgUnit?->name ?? '—'),
            'status' => (string) ($case->status ?? ''),
            'employment_type' => (string) (($emp['type_applicant'] ?? $cd['employment_type'] ?? '') ?: '—'),
            'monthly_income_display' => $fmt($emp['income_applicant'] ?? ($cd['monthly_income'] ?? null)),
            'lender_name' => (string) (($case->lender_name ?: ($mis['bank_name'] ?? '')) ?: '—'),
            'sanction_amount_display' => $fmt($case->sanction_amount),
            'lan_number' => (string) ((
                ($mis['lan_number'] ?? null)
                ?: ($case->application_ref ?? null)
                ?: data_get($cd, 'lan_number')
                ?: ''
            ) ?: '—'),
            'applicant_name' => (string) ($app['name'] ?? $case->enteredCustomerName()),
            'applicant_age' => (string) ($app['age'] ?? ''),
            'applicant_dob' => (string) ($app['dob'] ?? ''),
            'applicant_pan' => (string) (($app['pan'] ?? ($cd['pan'] ?? '')) ?: '—'),
        ];
    }

    /**
     * Two-way sync between customer_details and bm_reco.profile for shared borrower fields.
     *
     * @param  array<string, mixed>  $customerDetails
     * @param  array<string, mixed>  $bmReco
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected function syncBorrowerProfileWithCustomer(array $customerDetails, array $bmReco, string $tab): array
    {
        $filled = static function ($value): bool {
            if ($value === null) {
                return false;
            }
            if (is_string($value)) {
                return trim($value) !== '';
            }

            return $value !== '';
        };

        $parties = [
            'applicant' => 'applicant',
            'co_applicant' => 'co_applicant',
        ];

        foreach ($parties as $cdKey => $bmParty) {
            $profile = data_get($bmReco, "profile.$bmParty", []);
            if (! is_array($profile)) {
                $profile = [];
            }

            $name = data_get($customerDetails, "$cdKey.name");
            $age = data_get($customerDetails, "$cdKey.age");
            $dob = data_get($customerDetails, "$cdKey.dob");
            $pan = data_get($customerDetails, "$cdKey.pan");
            $relationship = $cdKey === 'applicant'
                ? (data_get($customerDetails, "$cdKey.relationship") ?: 'Self')
                : data_get($customerDetails, "$cdKey.relationship");
            $profession = $cdKey === 'applicant'
                ? (data_get($customerDetails, 'employment.designation_applicant')
                    ?: data_get($customerDetails, 'employment.type_applicant'))
                : (data_get($customerDetails, 'employment.designation_co')
                    ?: data_get($customerDetails, 'employment.type_co'));
            $netIncome = $cdKey === 'applicant'
                ? data_get($customerDetails, 'employment.income_applicant')
                : data_get($customerDetails, 'employment.income_co');
            $grossIncome = $cdKey === 'applicant'
                ? (data_get($customerDetails, 'employment.gross_income_applicant') ?: $netIncome)
                : (data_get($customerDetails, 'employment.gross_income_co') ?: $netIncome);

            $customerMap = [
                'name' => $name,
                'age' => $age,
                'dob' => $dob,
                'pan' => $pan,
                'relationship' => $relationship,
                'profession' => $profession,
                'net_income' => $netIncome,
                'gross_income' => $grossIncome,
            ];

            if ($tab === 'recommendation') {
                // Recommendation edits write back into Customer when filled.
                foreach (['name', 'age', 'dob', 'pan', 'relationship'] as $field) {
                    $v = $profile[$field] ?? null;
                    if ($filled($v)) {
                        data_set($customerDetails, "$cdKey.$field", is_string($v) ? trim($v) : $v);
                    }
                }
                if ($filled($profile['profession'] ?? null)) {
                    $prof = trim((string) $profile['profession']);
                    if ($cdKey === 'applicant') {
                        if (! $filled(data_get($customerDetails, 'employment.designation_applicant'))) {
                            data_set($customerDetails, 'employment.designation_applicant', $prof);
                        }
                    } elseif (! $filled(data_get($customerDetails, 'employment.designation_co'))) {
                        data_set($customerDetails, 'employment.designation_co', $prof);
                    }
                }
                if ($filled($profile['net_income'] ?? null)) {
                    $incomePath = $cdKey === 'applicant' ? 'employment.income_applicant' : 'employment.income_co';
                    if (! $filled(data_get($customerDetails, $incomePath))) {
                        data_set($customerDetails, $incomePath, $profile['net_income']);
                    }
                }
                if ($filled($profile['gross_income'] ?? null)) {
                    $grossPath = $cdKey === 'applicant' ? 'employment.gross_income_applicant' : 'employment.gross_income_co';
                    data_set($customerDetails, $grossPath, $profile['gross_income']);
                }
            }

            // Always keep BM Borrower Profile filled from Customer when profile slot is empty,
            // and overwrite shared borrower fields from Customer after Customer-tab saves.
            // Prevents AJAX Customer save + stale empty Recommendation form from wiping profile.
            foreach ($customerMap as $field => $value) {
                if (! $filled($value)) {
                    continue;
                }
                $shouldWrite = $tab === 'customer'
                    ? true
                    : ! $filled($profile[$field] ?? null);
                if ($shouldWrite) {
                    $profile[$field] = is_string($value) ? trim($value) : $value;
                }
            }
            data_set($bmReco, "profile.$bmParty", $profile);
        }

        return [$customerDetails, $bmReco];
    }

    /**
     * Normalize posted customer_details (trim strings, drop empty nested leaves for cleaner JSON).
     *
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    protected function normalizeCustomerDetailsInput(array $incoming): array
    {
        $walk = function ($value) use (&$walk) {
            if (! is_array($value)) {
                if (is_string($value)) {
                    $value = trim($value);
                }

                return $value;
            }

            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = $walk($v);
            }

            return $out;
        };

        $normalized = $walk($incoming);

        // Applicant relationship defaults to Self when left blank.
        if (is_array($normalized['applicant'] ?? null)) {
            $rel = trim((string) ($normalized['applicant']['relationship'] ?? ''));
            if ($rel === '') {
                $normalized['applicant']['relationship'] = 'Self';
            }
        }

        return $normalized;
    }

    public function caseProgressSteps(GoalLoanCase $case): array
    {
        $case->loadMissing(['pmsItems', 'accountsItems.payout']);
        $status = $case->status;
        $stages = GoalWorkflow::CASE_PROGRESS_STAGES;
        $icons = [
            'Draft' => 'bi-file-earmark',
            'Ready for Login' => 'bi-clipboard-check',
            'Bank Login' => 'bi-bank',
            'Bank Query' => 'bi-search',
            'Processing' => 'bi-gear',
            'Sanctioned' => 'bi-file-earmark-check',
            'Disbursed' => 'bi-wallet',
            'PMS' => 'bi-flag',
        ];
        $order = array_flip($stages);
        $idx = $order[$status] ?? ($status === 'Rejected' || $status === 'Closed' ? 3 : 0);
        $pmsIdx = $order['PMS'] ?? (count($stages) - 1);

        // PD-01 opens PMS items while case.status may still be Disbursed — advance tracker to PMS.
        $pmsRejected = $case->hasPmsRejected();
        $pmsInReview = $case->hasPmsInReview();
        $pmsVerifiedOnly = ! $pmsRejected && ! $pmsInReview
            && $case->pmsItems->isNotEmpty()
            && $case->pmsItems->every(fn ($item) => in_array($item->status, ['Verified', 'Follow-up Due', 'Closed'], true));
        $pmsStepState = null; // active | rejected | done
        $pmsStepLabel = 'PMS';
        if ($pmsRejected) {
            $idx = max($idx, $pmsIdx);
            $pmsStepState = 'rejected';
            $pmsStepLabel = 'PMS Rejected';
        } elseif ($pmsInReview) {
            $idx = max($idx, $pmsIdx);
            $pmsStepState = 'active';
            $pmsStepLabel = 'PMS Review';
        } elseif ($pmsVerifiedOnly || $status === 'PMS') {
            $idx = max($idx, $pmsIdx);
            $pmsStepState = 'done';
            $pmsStepLabel = $pmsVerifiedOnly ? 'Verified' : 'PMS';
        }

        // Accounts workspace (post disbursement) — drives tracker past PMS when started.
        $accountsItem = $case->accountsItems->sortByDesc('id')->first();
        // Accounts queue can open in parallel, but PMS Review stays the current step
        // until that review is verified.
        $pmsHoldsCase = ! $case->isJourneyCompleted()
            && ($pmsInReview || $pmsRejected || ($status === 'PMS' && ! $pmsVerifiedOnly));
        if ($accountsItem) {
            $idx = max($idx, $pmsIdx);
        }

        // Map stage label -> first time case entered that status (from audit events / created_at).
        $reachedAt = [];
        $reachedAt['Draft'] = $case->created_at;
        $eventsAsc = collect($case->events ?? [])->sortBy('created_at')->values();
        foreach ($eventsAsc as $ev) {
            if (!in_array($ev->event_type, ['status', 'created', 'application', 'sanction', 'disbursement', 'query'], true)) {
                continue;
            }
            $to = trim((string) ($ev->to_value ?? ''));
            if ($to !== '' && isset($order[$to]) && empty($reachedAt[$to])) {
                $reachedAt[$to] = $ev->created_at;
            }
            // Heuristics from event titles when to_value is amount/ref rather than status
            $title = strtolower((string) $ev->title);
            if (str_contains($title, 'lender application') && empty($reachedAt['Bank Login'])) {
                $reachedAt['Bank Login'] = $ev->created_at;
            }
            if (str_contains($title, 'query raised') && empty($reachedAt['Bank Query'])) {
                $reachedAt['Bank Query'] = $ev->created_at;
            }
            if ((str_contains($title, 'sanction recorded') || str_contains($title, 'sanction')) && empty($reachedAt['Sanctioned'])) {
                $reachedAt['Sanctioned'] = $ev->created_at;
            }
            if (str_contains($title, 'disbursement verified') && empty($reachedAt['Disbursed'])) {
                $reachedAt['Disbursed'] = $ev->created_at;
            }
            if ((str_contains($title, 'transferred to pms') || str_contains($title, 'pms')) && empty($reachedAt['PMS'])) {
                $reachedAt['PMS'] = $ev->created_at;
            }
        }
        if (empty($reachedAt['PMS']) && $case->pmsItems->isNotEmpty()) {
            $reachedAt['PMS'] = $case->pmsItems->min('created_at') ?: $case->updated_at;
        }
        // Current status fallback timestamp
        if (empty($reachedAt[$status])) {
            $reachedAt[$status] = $case->updated_at ?? $case->created_at;
        }

        // Backfill skipped stages so the tracker shows timestamps like the design mock.
        for ($i = 0; $i <= $idx; $i++) {
            $label = $stages[$i];
            if (!empty($reachedAt[$label])) {
                continue;
            }
            $fill = null;
            for ($j = $i + 1; $j <= $idx; $j++) {
                if (!empty($reachedAt[$stages[$j]])) {
                    $fill = $reachedAt[$stages[$j]];
                    break;
                }
            }
            if (!$fill) {
                for ($j = $i - 1; $j >= 0; $j--) {
                    if (!empty($reachedAt[$stages[$j]])) {
                        $fill = $reachedAt[$stages[$j]];
                        break;
                    }
                }
            }
            if ($fill) {
                $reachedAt[$label] = $fill;
            }
        }

        $labels = [];
        foreach ($stages as $i => $label) {
            $state = 'todo';
            $stepLabel = $label;
            if ($label === 'PMS' && $pmsStepState) {
                $state = $pmsStepState;
                $stepLabel = $pmsStepLabel;
            } elseif ($status === 'Rejected' && $i === $idx) {
                $state = 'rejected';
                $stepLabel = 'Rejected';
            } elseif ($status === 'Closed' && $i === $idx) {
                $state = 'rejected';
            } elseif ($i < $idx) {
                $state = 'done';
            } elseif ($i === $idx) {
                $state = 'active';
            }

            $at = $reachedAt[$label] ?? null;
            $labels[] = [
                'key' => Str::slug($label),
                'label' => $stepLabel,
                'state' => $state,
                'icon' => $icons[$label] ?? 'bi-circle',
                'at' => $at,
                'at_label' => $at ? \Illuminate\Support\Carbon::parse($at)->timezone(config('app.timezone'))->format('d M, h:i a') : null,
            ];
        }

        // Append Accounts → Pay-in → Payout after PMS so BM/Accounts progress is visible on the case.
        if ($accountsItem || in_array($status, ['Disbursed', 'PMS'], true) || $pmsInReview || $pmsVerifiedOnly) {
            $fmtAt = function ($ts) {
                return $ts
                    ? \Illuminate\Support\Carbon::parse($ts)->timezone(config('app.timezone'))->format('d M, h:i a')
                    : null;
            };

            $bankDone = $accountsItem && ($accountsItem->bankInvoiceReceived() || filled($accountsItem->report_number));
            $companyDone = $accountsItem && $accountsItem->companyInvoiceSent();
            $payinDone = $accountsItem && $accountsItem->payinCompleted();
            $payinPartial = $accountsItem && $accountsItem->payin_status === 'Partial';
            $payoutPaid = ($accountsItem && ($accountsItem->payout?->status === 'Paid')) || $case->payoutIsPaid();
            $payoutReleased = $accountsItem && $accountsItem->payoutRequestReleased();
            $journeyDone = $payoutPaid || $payoutReleased;
            if ($journeyDone) {
                $payinDone = true;
            }
            $payoutRequested = $accountsItem && $accountsItem->payout_request_status === 'Requested';
            $awaitingBm = $accountsItem && $accountsItem->payoutRequestAwaitingBm();

            if ($payinDone || $companyDone || $bankDone) {
                $accState = 'done';
                $accAt = $accountsItem->company_invoice_sent_at ?? $accountsItem->bank_invoice_date ?? $accountsItem->updated_at;
            } elseif ($accountsItem) {
                $accState = 'active';
                $accAt = $accountsItem->created_at ?? $accountsItem->updated_at;
            } else {
                $accState = 'todo';
                $accAt = null;
            }

            if ($payinDone) {
                $payState = 'done';
                $payLabel = 'Pay-in';
                $payAt = $accountsItem->updated_at;
            } elseif ($payinPartial) {
                $payState = 'active';
                $payLabel = 'Pay-in Partial';
                $payAt = $accountsItem->updated_at;
            } elseif ($companyDone || $bankDone) {
                $payState = 'active';
                $payLabel = 'Pay-in';
                $payAt = null;
            } else {
                $payState = 'todo';
                $payLabel = 'Pay-in';
                $payAt = null;
            }

            if ($payoutPaid) {
                $outState = 'done';
                $outLabel = 'Payout Paid';
                $outAt = $accountsItem?->payout?->updated_at ?? $accountsItem?->payout_released_at;
            } elseif ($payoutReleased) {
                $outState = 'done';
                $outLabel = 'Payout Released';
                $outAt = $accountsItem->payout_released_at;
            } elseif ($payoutRequested) {
                $outState = 'active';
                $outLabel = 'Accounts Release';
                $outAt = $accountsItem->payout_requested_at;
            } elseif ($awaitingBm || $payinDone) {
                $outState = 'active';
                $outLabel = 'BM Payout Request';
                $outAt = $awaitingBm ? $accountsItem->updated_at : null;
            } else {
                $outState = 'todo';
                $outLabel = 'Payout';
                $outAt = null;
            }

            $tail = [
                ['key' => 'accounts', 'label' => 'Accounts', 'state' => $accState, 'icon' => 'bi-journal-check', 'at' => $accAt],
                ['key' => 'pay-in', 'label' => $payLabel, 'state' => $payState, 'icon' => 'bi-cash-coin', 'at' => $payAt],
                ['key' => 'payout', 'label' => $outLabel, 'state' => $outState, 'icon' => 'bi-wallet2', 'at' => $outAt],
            ];

            // Keep a single active step on the accounts tail, and only after PMS is done.
            // While PMS Review is open, Accounts / Pay-in / Payout must not highlight.
            if ($pmsHoldsCase) {
                foreach ($tail as $i => $t) {
                    if ($t['state'] === 'active') {
                        $tail[$i]['state'] = 'todo';
                    }
                }
            } else {
                $activeIdx = null;
                foreach ($tail as $i => $t) {
                    if ($t['state'] === 'active') {
                        $activeIdx = $i;
                    }
                }
                if ($activeIdx === null) {
                    foreach ($tail as $i => $t) {
                        if ($t['state'] !== 'done') {
                            $activeIdx = $i;
                            $tail[$i]['state'] = 'active';
                            break;
                        }
                    }
                } else {
                    foreach ($tail as $i => $t) {
                        if ($t['state'] === 'active' && $i !== $activeIdx) {
                            $tail[$i]['state'] = 'todo';
                        }
                    }
                }

                // Accounts becomes the current step only after PMS review has finished.
                if ($accountsItem) {
                    foreach ($labels as &$step) {
                        if ($step['state'] === 'active') {
                            $step['state'] = 'done';
                        }
                    }
                    unset($step);
                }
            }

            foreach ($tail as $t) {
                $labels[] = [
                    'key' => $t['key'],
                    'label' => $t['label'],
                    'state' => $t['state'],
                    'icon' => $t['icon'],
                    'at' => $t['at'],
                    'at_label' => $fmtAt($t['at']),
                ];
            }
        }

        return $labels;
    }

    public function transition(Request $request, GoalLoanCase $case, Pd01Service $pd01)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        $data = $request->validate([
            'to_status' => 'required|string',
            'lender_name' => 'nullable|string|max:150',
            'application_ref' => 'nullable|string|max:100',
            'bank_query' => 'nullable|string',
            'bank_query_due' => 'nullable|date',
            'sanction_amount' => 'nullable|numeric|min:0',
            'sanction_date' => 'nullable|date',
            'rejection_reason' => 'nullable|string|max:500',
            'amount' => 'nullable|numeric|min:0',
            'disbursed_on' => 'nullable|date',
            'bank_reference' => 'nullable|string|max:100',
            'evidence_note' => 'nullable|string|max:255',
        ]);

        if ($data['to_status'] === 'Closed') {
            $case->loadMissing(['accountsItems', 'payouts']);
            if ((string) $case->status === 'Closed') {
                return $this->ajaxFail(['to_status' => 'Case is already closed.'], 'overview');
            }
            if ($case->isPayoutSettled()) {
                return $this->ajaxFail([
                    'to_status' => 'Cannot close a case after payout is Paid or Released. It belongs in Completed Cases.',
                ], 'overview');
            }
            if (! GoalWorkflow::canCase((string) $case->status, 'Closed')) {
                return $this->ajaxFail(['to_status' => 'This case cannot be closed from its current status.'], 'overview');
            }
            if (! filled(trim((string) ($data['rejection_reason'] ?? '')))) {
                return $this->ajaxFail(['rejection_reason' => 'Closure reason is required.'], 'overview');
            }
        }

        if ($data['to_status'] === 'Disbursed') {
            $this->requireGoalPermission('record_disbursement_guard');
            $case->loadMissing('disbursements');
            $hasVerified = $case->disbursements->whereNotNull('verified_at')->isNotEmpty();

            // Single PD-01 path: never atomically verify via status transition.
            // If amount fields are present, create Pending Verification only.
            if (! empty($data['amount']) || ! empty($data['bank_reference']) || ! empty($data['disbursed_on'])) {
                try {
                    $pd01->recordPending($case, [
                        'amount' => $data['amount'],
                        'disbursed_on' => $data['disbursed_on'],
                        'bank_reference' => $data['bank_reference'],
                        'evidence_note' => $data['evidence_note'] ?? null,
                    ], auth()->user());
                } catch (\Throwable $e) {
                    return $this->ajaxFail(['to_status' => $e->getMessage()], 'disbursement');
                }

                return $this->ajaxOk(
                    'Disbursement recorded as Pending Verification. Use Verify (PD-01) to recognize revenue and open PMS / Accounts.',
                    'disbursement'
                );
            }

            if (! $hasVerified) {
                return $this->ajaxFail([
                    'to_status' => 'Record and verify a disbursement (PD-01) before moving the case to Disbursed.',
                ], 'disbursement');
            }
            // Fall through: allow status update when verified disbursement already exists.
        }

        $case->loadMissing(['bankApplications', 'bankQueries', 'sanctions', 'disbursements']);
        // Document checklist gate deferred — do not block Draft → Ready for Login.
        $requiredDocsComplete = true;
        // Customer name + product are enough to leave Draft (amount can be completed later).
        $caseDetailsComplete = filled($case->customer_name) && filled($case->product);
        $bmRecoStatus = (string) (data_get($case->bm_reco, 'approval_status')
            ?: data_get($case->bm_reco, 'status')
            ?: 'Draft');
        $bmRecoApproved = $bmRecoStatus === 'Approved';
        $hasLender = $case->bankApplications->isNotEmpty() || filled($data['lender_name'] ?? $case->lender_name);
        $queriesCleared = !$case->bankQueries
            ->where('blocks_processing', true)
            ->contains(fn ($q) => $q->status !== 'Resolved');
        $activeSanc = $case->sanctions->firstWhere('status', 'Active');
        $hasSancEvidence = $activeSanc && filled($activeSanc->evidence_path);

        $ctx = [
            'lender' => $hasLender ? ($data['lender_name'] ?? $case->lender_name ?: 'app') : null,
            'queryText' => $data['bank_query'] ?? $case->bank_query,
            'queryDue' => $data['bank_query_due'] ?? $case->bank_query_due,
            'queryOwner' => true, // legacy transition path; dedicated query store enforces owner
            'sancAmt' => $data['sanction_amount'] ?? $activeSanc?->sanction_amount ?? $case->sanction_amount,
            'sancDate' => $data['sanction_date'] ?? $activeSanc?->sanction_date ?? $case->sanction_date,
            'sancEvidence' => $hasSancEvidence,
            'reason' => $data['rejection_reason'] ?? null,
            'requiredDocsComplete' => $requiredDocsComplete,
            'caseDetailsComplete' => $caseDetailsComplete,
            'bmRecoApproved' => $bmRecoApproved,
            'queriesCleared' => $queriesCleared,
            'verifiedDisbursement' => $case->disbursements->whereNotNull('verified_at')->isNotEmpty(),
            'pmsEligible' => $case->status === 'Disbursed' && $case->disbursements->whereNotNull('verified_at')->isNotEmpty(),
        ];
        $fromStatus = $case->status;
        $gate = GoalWorkflow::validateCase($fromStatus, $data['to_status'], $ctx);
        if (!$gate['ok']) {
            return $this->ajaxFail(['to_status' => implode(' ', $gate['errors'])], 'overview');
        }

        if (!empty($data['lender_name'])) {
            $case->lender_name = $data['lender_name'];
        }
        if (!empty($data['application_ref'])) {
            $case->application_ref = $data['application_ref'];
        }
        if (!empty($data['bank_query'])) {
            $case->bank_query = $data['bank_query'];
        }
        if (!empty($data['bank_query_due'])) {
            $case->bank_query_due = $data['bank_query_due'];
        }
        if (!empty($data['sanction_amount'])) {
            $case->sanction_amount = $data['sanction_amount'];
        }
        if (!empty($data['sanction_date'])) {
            $case->sanction_date = $data['sanction_date'];
        }
        if (!empty($data['rejection_reason'])) {
            $case->rejection_reason = $data['rejection_reason'];
        }
        $case->status = $data['to_status'];
        $case->save();

        $auditMeta = [
            'from' => $fromStatus,
            'to' => $data['to_status'],
        ];
        if (in_array($data['to_status'], ['Closed', 'Rejected'], true) && filled($data['rejection_reason'] ?? null)) {
            $auditMeta['reason'] = (string) $data['rejection_reason'];
        }
        GoalCaseAudit::record(
            $case,
            'status',
            $data['to_status'] === 'Closed' ? 'Case closed / lost' : 'Case status changed',
            auth()->user(),
            $auditMeta
        );

        return $this->ajaxOk(
            $data['to_status'] === 'Closed' ? 'Case closed / lost.' : 'Case status updated.',
            'overview'
        );
    }

    public function storeTask(Request $request, GoalLoanCase $case)
    {
        $this->requireGoalPermission('edit_case_workspace_guard');
        $this->assertCaseInScope($case);
        if ($redirect = $this->assertCaseWorkspaceUnlocked($case, 'overview')) {
            return $redirect;
        }
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'task_type' => 'nullable|in:visit,followup,document,other',
            'due_at' => 'nullable|date|after_or_equal:now',
            'notes' => 'nullable|string',
        ], [
            'due_at.after_or_equal' => 'Task due date must be today or a future date/time.',
        ]);
        $task = GoalCaseTask::create([
            'goal_loan_case_id' => $case->id,
            'title' => $data['title'],
            'task_type' => $data['task_type'] ?? 'visit',
            'due_at' => $data['due_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'assigned_to' => $case->owner_id,
            'created_by' => auth()->id(),
            'status' => GoalCaseTask::STATUS_OPEN,
        ]);
        GoalCaseAudit::record($case, 'visit', 'Task scheduled', auth()->user(), [
            'to' => optional($task->due_at)->format('d-m-Y H:i'),
            'related_type' => GoalCaseTask::class,
            'related_id' => $task->id,
            'body' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Task added.')->with('cw_tab', 'followups');
    }

    protected function salesUsers(array $scope, $branchId = null): Collection
    {
        return User::query()
            ->where(function ($q) {
                $q->whereIn('crm_role_type', [10, 11, 12])
                    ->orWhereIn('job_role', ['jsm', 'sm', 'ssm']);
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($inner) use ($branchId) {
                    $inner->where('goal_org_unit_id', $branchId)
                        ->orWhereNull('goal_org_unit_id');
                });
            })
            ->when(!$branchId && $scope !== [], function ($q) use ($scope) {
                $q->where(function ($inner) use ($scope) {
                    $inner->whereIn('goal_org_unit_id', $scope)
                        ->orWhereNull('goal_org_unit_id');
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'job_role', 'crm_role_type', 'goal_org_unit_id', 'reports_to_user_id', 'mobile', 'email']);
    }

    protected function bmUsers(array $scope): Collection
    {
        return User::query()
            ->where(function ($q) {
                $q->where('crm_role_type', 8)
                    ->orWhereIn('job_role', ['bm', 'branch_manager']);
            })
            ->when($scope !== [], function ($q) use ($scope) {
                $q->where(function ($inner) use ($scope) {
                    $inner->whereIn('goal_org_unit_id', $scope)
                        ->orWhereNull('goal_org_unit_id');
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'job_role', 'crm_role_type', 'goal_org_unit_id', 'reports_to_user_id']);
    }

    protected function parseAmount($value): ?float
    {
        if ($value === null) {
            return null;
        }
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }
        $clean = preg_replace('/[^\d.]/', '', $raw);
        if ($clean === '' || $clean === '.') {
            return null;
        }
        return round((float) $clean, 2);
    }

    protected function documentCatalog(): array
    {
        return \App\Services\Goal\GoalDocumentCatalog::catalog();
    }

    protected function documentsForProduct(?string $productName): array
    {
        return \App\Services\Goal\GoalDocumentCatalog::forProduct($productName);
    }

    protected function productKey(?string $name): string
    {
        return \App\Services\Goal\GoalDocumentCatalog::productKey($name);
    }

    protected function selectableLeadsQuery(array $scope)
    {
        return GoalLoanLead::query()
            ->whereDoesntHave('loanCase')
            ->whereNotIn('status', ['Closed / Lost'])
            ->when($scope !== [], fn ($q) => $q->whereIn('goal_org_unit_id', $scope));
    }

    protected function findSelectableLead(int $id, array $scope, bool $withCase = false): ?GoalLoanLead
    {
        return GoalLoanLead::query()
            ->with(['assignee:id,name,job_role,crm_role_type', 'orgUnit:id,name'])
            ->when($withCase, fn ($query) => $query->with(['loanCase:id,goal_loan_lead_id,case_no,bm_reco']))
            ->when($scope !== [], fn ($query) => $query->whereIn('goal_org_unit_id', $scope))
            ->where('id', $id)
            ->first();
    }

    protected function findEligibleLead(int $id, array $scope, bool $withCase = false): ?GoalLoanLead
    {
        return $this->findSelectableLead($id, $scope, $withCase);
    }

    protected function leadEligibilityError(GoalLoanLead $lead): ?string
    {
        if ($lead->relationLoaded('loanCase') ? $lead->loanCase : $lead->loanCase()->exists()) {
            $caseNo = $lead->loanCase->case_no ?? $lead->loanCase()->value('case_no');

            return 'This lead already has case ' . $caseNo . '.';
        }
        if (!in_array($lead->status, ['Qualified', 'Documents Pending'], true)) {
            return 'Lead must be Qualified before creating a case. Current status: ' . $lead->status . '. Update the lead status on Lead Details first.';
        }

        return null;
    }

    protected function customerRefForLead(GoalLoanLead $lead): string
    {
        $mobile = preg_replace('/\D+/', '', (string) $lead->mobile);

        return 'CUS-' . strtoupper(substr(sha1($mobile ?: ('L' . $lead->id)), 0, 10));
    }

    protected function defaultBmForBranch($branchId, array $scope): ?User
    {
        if (!$branchId) {
            return null;
        }

        return $this->bmUsers($scope)
            ->first(fn (User $u) => (int) $u->goal_org_unit_id === (int) $branchId);
    }

    protected function serializeLeadForCreate(GoalLoanLead $lead): array
    {
        $bm = $this->defaultBmForBranch($lead->goal_org_unit_id, $this->scopedOrgIds());
        $bmReco = null;
        if ($lead->relationLoaded('loanCase') && $lead->loanCase && is_array($lead->loanCase->bm_reco) && $lead->loanCase->bm_reco !== []) {
            $raw = $lead->loanCase->bm_reco;
            $bmReco = [
                'amount' => $raw['amount'] ?? $raw['recommended_amount'] ?? null,
                'by' => $raw['by'] ?? $raw['recommended_by'] ?? null,
                'date' => $raw['date'] ?? $raw['recommended_at'] ?? null,
                'remarks' => $raw['remarks'] ?? $raw['note'] ?? null,
                'status' => $raw['status'] ?? 'Recorded',
            ];
            if (empty($bmReco['amount']) && empty($bmReco['remarks'])) {
                $bmReco = null;
            }
        }

        $fmtOwner = function (?User $u) {
            if (!$u) {
                return null;
            }
            $role = match ((int) ($u->crm_role_type ?? -1)) {
                10 => 'JSM',
                11 => 'SM',
                12 => 'SSM',
                8 => 'BM',
                default => strtoupper((string) ($u->job_role ?: 'User')),
            };

            return $role . ' - ' . $u->name;
        };

        return [
            'id' => $lead->id,
            'ref_no' => $lead->ref_no,
            'customer_ref' => $this->customerRefForLead($lead),
            'customer_name' => $lead->customer_name,
            'mobile' => $lead->mobile,
            'email' => $lead->email,
            'product' => $lead->product,
            'loan_amount' => $lead->loan_amount,
            'goal_org_unit_id' => $lead->goal_org_unit_id,
            'branch_name' => $lead->orgUnit?->name,
            'owner_id' => $lead->assigned_to,
            'owner_label' => $fmtOwner($lead->assignee),
            'branch_manager_id' => $bm?->id,
            'branch_manager_label' => $fmtOwner($bm),
            'consent_recorded' => (bool) $lead->consent_recorded,
            'source' => $lead->source,
            'source_label' => $this->sourceLabel($lead->source),
            'status' => $lead->status,
            'bm_reco' => $bmReco,
            'documents' => $this->documentsForProduct($lead->product),
        ];
    }

    /**
     * Keep Loan Leads list in sync when Case Workspace updates customer / product fields.
     */
    protected function syncLinkedLeadFromCase(GoalLoanCase $case): void
    {
        if (! $case->goal_loan_lead_id) {
            return;
        }

        $lead = $case->relationLoaded('lead')
            ? $case->lead
            : GoalLoanLead::query()->find($case->goal_loan_lead_id);

        if (! $lead) {
            return;
        }

        $name = trim((string) ($case->customer_name ?? ''));
        if ($name === '') {
            $name = trim((string) data_get($case->customer_details, 'applicant.name', ''));
        }
        $mobile = preg_replace('/\D+/', '', (string) ($case->mobile ?? ''));
        if ($mobile === '') {
            $mobile = preg_replace('/\D+/', '', (string) data_get($case->customer_details, 'applicant.mobile', ''));
        }
        $email = trim((string) data_get($case->customer_details, 'applicant.email', ''));

        $dirty = false;
        if ($name !== '' && (string) $lead->customer_name !== $name) {
            $lead->customer_name = \Illuminate\Support\Str::limit($name, 150, '');
            $dirty = true;
        }
        if ($mobile !== '' && (string) $lead->mobile !== $mobile) {
            $lead->mobile = $mobile;
            $dirty = true;
        }
        if ($email !== '' && (string) ($lead->email ?? '') !== $email) {
            $lead->email = \Illuminate\Support\Str::limit($email, 150, '');
            $dirty = true;
        }
        if (filled($case->product) && (string) ($lead->product ?? '') !== (string) $case->product) {
            $lead->product = $case->product;
            $dirty = true;
        }
        if ($case->loan_amount !== null && (string) ($lead->loan_amount ?? '') !== (string) $case->loan_amount) {
            $lead->loan_amount = $case->loan_amount;
            $dirty = true;
        }
        if (! empty(data_get($case->customer_details, 'consent.recorded')) && ! $lead->consent_recorded) {
            $lead->consent_recorded = true;
            $dirty = true;
        }

        if (! $dirty) {
            return;
        }

        $lead->save();
        app(\App\Services\Goal\GoalPartyService::class)->attachLead($lead);
    }

    protected function sourceLabel(?string $source): string
    {
        return match (strtolower((string) $source)) {
            'vrm' => 'VRM',
            'channel' => 'Channel',
            'walkin', 'walk-in' => 'Walk-in',
            'referral' => 'Referral',
            default => $source ? Str::title($source) : '—',
        };
    }
}
