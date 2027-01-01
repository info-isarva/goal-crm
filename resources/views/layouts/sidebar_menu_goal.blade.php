{{-- Goal Loan CRM — SOW 7-group sidebar (role-scoped via guards) --}}
@php
    $u = auth()->user();
    $can = fn (string $g) => $u->hasCrmPermission($g);
    $roleType = (int) ($u->crm_role_type ?? -1);
    $isSuper = $roleType === 0;
    $goalRoleKey = app(\App\Services\Goal\GoalDashboardService::class)->resolveRoleKey($u);
    $isPmsRole = $goalRoleKey === 'pms' || $roleType === 13 || strtolower((string) ($u->job_role ?? '')) === 'pms';
    $isAccountsRole = $goalRoleKey === 'accounts' || $roleType === 14 || strtolower((string) ($u->job_role ?? '')) === 'accounts';
    // PMS/Accounts never see MIS/Scheduled (ops queues + Analytics only)
    $hideMisScheduledNav = $isPmsRole || $isAccountsRole;
    $isGoalTenant = \App\Services\Goal\GoalDashboardService::userUsesGoalDashboard($u);
    /** @var string $goalNavMode 'full' = 7 SOW groups; 'modules' = Goal ops only (classic CRM shell) */
    $goalNavMode = $goalNavMode ?? ($isGoalTenant ? 'full' : 'modules');
    $isFullGoalNav = $goalNavMode === 'full';

    $canLeadMgmt = $can('vrm_calling_guard') || $can('view_leads_guard') || $can('create_lead_guard')
        || $can('channel_lead_guard') || $can('bm_allocation_guard')
        || $can('import_contacts_guard') || $can('split_contacts_guard');
    // PMS/Accounts work from Post-Disbursement queues — hide Loan Cases hub by default
    // (case deep-links still use view_loan_cases_guard). Accounts sees hub only if also
    // granted edit_case_workspace (explicit loan-ops permission beyond the accounts package).
    $canLoanProc = $can('view_loan_cases_guard')
        && ! $isPmsRole
        && (! $isAccountsRole || $can('edit_case_workspace_guard'));
    // Case-ops sub-modules — dedicated guards, with edit_case_workspace as legacy fallback
    $canCaseOps = $can('edit_case_workspace_guard');
    $canVisitsHub = $can('customer_visits_guard') || $canCaseOps;
    $canBankHub = $can('bank_processing_guard') || $canCaseOps;
    $canSanctionHub = $can('sanction_disbursement_guard') || $canCaseOps || $can('record_disbursement_guard');
    $canPostDisb = $can('pms_verification_guard') || $can('accounts_queue_guard') || $can('payout_processing_guard');
    $canPerfFin = $can('view_targets_guard') || $can('manage_targets_guard') || $can('branch_mis_guard') || $can('revenue_ledger_guard');
    $canOrg = $can('manage_org_units_guard') || $can('manage_users_guard') || $can('manage_roles_guard')
        || $can('manage_permissions_guard') || $can('manage_company_guard')
        || $can('manage_crm_organization_guard') || $can('view_crm_organization_guard')
        || $can('manage_crm_user_guard') || $can('view_crm_user_guard') || $isSuper;
    $canProducts = $can('manage_products_guard') || $can('manage_crm_product_guard') || $isSuper;
    $canDispositions = $can('manage_dispositions_guard') || $isSuper;
    $canSources = $can('manage_sources_guard') || $can('manage_crm_lead_source_guard') || $isSuper;
    $canPurposes = $can('manage_purposes_guard') || $isSuper;
    $canBanks = $can('manage_banks_guard') || $isSuper;
    $canMasters = $canProducts || $canDispositions || $canSources || $canPurposes || $canBanks;
    $canAuditLogs = $isSuper || $can('view_audit_logs_guard') || $can('view_crm_activity_log_guard')
        || $can('manage_users_guard') || $can('manage_roles_guard');
    $canAnalytics = $isSuper || $can('goal_analytics_guard') || $can('mis_reports_guard')
        || $can('scheduled_reports_guard') || $canPerfFin;
    $hasAnyGoalModule = $canLeadMgmt || $canLoanProc || $canPostDisb || $canPerfFin || $can('manage_org_units_guard');

    $cwCase = request()->route('case');
    $cwTab = (string) request('tab', session('cw_tab', ''));
    $cwModule = (string) request('module', '');
    $cwHref = function (string $tab) use ($cwCase) {
        if ($tab === 'documents') {
            return route('goal.documents.index');
        }
        if ($tab === 'visits') {
            return route('goal.visits.index');
        }
        if (in_array($tab, ['lenders', 'queries'], true)) {
            return route('goal.bank-processing.index');
        }
        if (in_array($tab, ['sanction', 'disbursement'], true)) {
            return route('goal.sanction-disbursement.index');
        }
        if ($cwCase) {
            return route('goal.cases.show', $cwCase) . '?tab=' . urlencode($tab);
        }
        return route('goal.cases.index', ['module' => $tab]);
    };
    $cwTabActive = function (string $tab) use ($cwTab, $cwModule) {
        if ($tab === 'documents' && request()->routeIs('goal.documents.*')) {
            return true;
        }
        if ($tab === 'visits' && (request()->routeIs('goal.visits.*') || (request()->routeIs('goal.cases.show') && $cwTab === 'visits'))) {
            return true;
        }
        if (in_array($tab, ['lenders', 'queries'], true) && request()->routeIs('goal.bank-processing.*')) {
            return true;
        }
        if (in_array($tab, ['sanction', 'disbursement'], true) && request()->routeIs('goal.sanction-disbursement.*')) {
            return true;
        }
        if ($cwModule === $tab) {
            return true;
        }
        return request()->routeIs('goal.cases.show') && $cwTab === $tab;
    };
    $casesHubActive = request()->routeIs('goal.cases.*')
        && !request()->routeIs('goal.documents.*')
        && !request()->routeIs('goal.bank-processing.*')
        && !request()->routeIs('goal.sanction-disbursement.*')
        && !request()->routeIs('goal.visits.*')
        && !in_array($cwModule, ['visits', 'documents', 'lenders', 'queries', 'sanction', 'disbursement'], true)
        && !in_array($cwTab, ['documents', 'lenders', 'queries', 'sanction', 'disbursement', 'visits', 'activity'], true);
@endphp

@if($isFullGoalNav)
{{-- 1. Dashboard --}}
<li class="nav-item sidebar-section"><span class="sidebar-section-label">Dashboard</span></li>
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
        <i class="bi bi-house-door"></i> <span class="nav-label">Home</span>
    </a>
</li>
@if($can('goal_analytics_guard') || $isSuper || $canPerfFin || $can('pms_verification_guard') || $can('accounts_queue_guard') || $can('payout_processing_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.analytics') ? 'active' : '' }}" href="{{ route('goal.analytics') }}">
        <i class="bi bi-bar-chart-fill"></i> <span class="nav-label">Analytics Dashboard</span>
    </a>
</li>
@endif
{{-- PMS/Accounts: never show MIS/Scheduled. Other roles: explicit guard, super, or PerfFin. --}}
@if(auth()->user() && app(\App\Services\Goal\GoalMisReportService::class)->canUseMis(auth()->user()))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.mis-reports', 'goal.mis-reports.*') ? 'active' : '' }}" href="{{ route('goal.mis-reports') }}">
        <i class="bi bi-file-earmark-bar-graph"></i> <span class="nav-label">MIS Reports</span>
    </a>
</li>
@endif
{{-- Hidden for next phase: Scheduled Reports
@if(! $hideMisScheduledNav && ($can('scheduled_reports_guard') || $isSuper || $canPerfFin))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.scheduled-reports.*') ? 'active' : '' }}" href="{{ route('goal.scheduled-reports.index') }}">
        <i class="bi bi-calendar2-check"></i> <span class="nav-label">Scheduled Reports</span>
    </a>
</li>
@endif
--}}
@elseif($hasAnyGoalModule)
<li class="nav-item sidebar-section"><span class="sidebar-section-label">Goal Loan CRM</span></li>
@endif

{{-- 2. Lead Management --}}
@if($canLeadMgmt)
@if($isFullGoalNav)<li class="nav-item sidebar-section"><span class="sidebar-section-label">Lead Management</span></li>@endif

@if($can('import_contacts_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.contacts.*') ? 'active' : '' }}" href="{{ route('goal.contacts.import') }}">
        <i class="bi bi-cloud-upload"></i> <span class="nav-label">Campaigns</span>
    </a>
</li>
@endif

@if($can('vrm_calling_guard'))
@php
    // Missing tab defaults to All Call Logs (matches GoalVrmController).
    $vrmTab = (string) request('tab', '');
    if ($vrmTab === '' && request()->routeIs('goal.vrm.*')) {
        $vrmTab = 'calls';
    }
    $vrmOnCallLogs = request()->routeIs('goal.vrm.*') && $vrmTab === 'calls';
    $vrmOnCalling = request()->routeIs('goal.vrm.*') && in_array($vrmTab, ['assigned', 'analytics'], true);
@endphp
<li class="nav-item">
    <a class="nav-link {{ $vrmOnCalling ? 'active' : '' }}" href="{{ route('goal.vrm.index', ['tab' => 'assigned']) }}">
        <i class="bi bi-telephone-outbound"></i> <span class="nav-label">VRM Calling</span>
    </a>
</li>
<li class="nav-item">
    <a class="nav-link {{ $vrmOnCallLogs ? 'active' : '' }}" href="{{ route('goal.vrm.index', ['tab' => 'calls']) }}">
        <i class="bi bi-telephone-forward"></i> <span class="nav-label">Call Logs</span>
    </a>
</li>
@endif

@if($can('view_leads_guard') || $can('create_lead_guard') || $can('channel_lead_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.leads.*') ? 'active' : '' }}" href="{{ route('goal.leads.index') }}">
        <i class="bi bi-people-fill"></i> <span class="nav-label">Loan Leads</span>
    </a>
</li>
@endif

@if($can('bm_allocation_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.allocation.*') ? 'active' : '' }}" href="{{ route('goal.allocation.index') }}">
        <i class="bi bi-diagram-3"></i> <span class="nav-label">BM Allocation</span>
    </a>
</li>
@endif
@endif

{{-- 3. Loan Processing — workspace tabs deep-link into Loan Cases --}}
@if($canLoanProc)
@php
    $reviewCounts = app(\App\Services\Goal\GoalCaseReviewCountService::class)->counts($u);
@endphp
<style>
    .sidebar-nav-count{
        display:inline-flex;align-items:center;justify-content:center;
        min-width:1.35rem;height:1.2rem;padding:0 .4rem;margin-left:auto;
        border-radius:999px;font-size:.68rem;font-weight:700;line-height:1;
        background:#e6f4ee;color:#047857;
    }
    /* Opposite contrast on active teal row so the count stays readable */
    .nav-link.active .sidebar-nav-count{
        background:#fff;
        color:#0f766e;
        box-shadow:0 0 0 1px rgba(15,118,110,.18);
    }
</style>
@if($isFullGoalNav)<li class="nav-item sidebar-section"><span class="sidebar-section-label">Loan Processing</span></li>@endif
<li class="nav-item">
    <a class="nav-link {{ $casesHubActive && !in_array(request('tab'), ['pms_review', 'accounts_review'], true) ? 'active' : '' }}" href="{{ route('goal.cases.index') }}">
        <i class="bi bi-briefcase-fill"></i> <span class="nav-label">Loan Cases</span>
    </a>
</li>
@if($can('pms_review_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.cases.index') && request('tab') === 'pms_review' ? 'active' : '' }}" href="{{ route('goal.cases.index', ['tab' => 'pms_review']) }}">
        <i class="bi bi-shield-check"></i> <span class="nav-label">PMS Review</span>
        <span class="sidebar-nav-count">{{ number_format($reviewCounts['pms_review']) }}</span>
    </a>
</li>
@endif
@if($can('accounts_review_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.cases.index') && request('tab') === 'accounts_review' ? 'active' : '' }}" href="{{ route('goal.cases.index', ['tab' => 'accounts_review']) }}">
        <i class="bi bi-receipt-cutoff"></i> <span class="nav-label">Accounts Review</span>
        <span class="sidebar-nav-count">{{ number_format($reviewCounts['accounts_review']) }}</span>
    </a>
</li>
@endif
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.completed-cases.*') ? 'active' : '' }}" href="{{ route('goal.completed-cases.index') }}">
        <i class="bi bi-check2-circle"></i> <span class="nav-label">Completed Cases</span>
    </a>
</li>
@if($isFullGoalNav)
@if($canVisitsHub)
<li class="nav-item">
    <a class="nav-link {{ $cwTabActive('visits') || request()->routeIs('goal.visits.*') || request()->routeIs('tasks.*') ? 'active' : '' }}"
       href="{{ route('goal.visits.index') }}">
        <i class="bi bi-geo-alt"></i> <span class="nav-label">Customer Visits &amp; Follow-ups</span>
    </a>
</li>
@endif
@if($canBankHub)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.bank-processing.*') ? 'active' : '' }}" href="{{ route('goal.bank-processing.index') }}">
        <i class="bi bi-bank"></i> <span class="nav-label">Bank Processing</span>
    </a>
</li>
@endif
@if($canSanctionHub)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.sanction-disbursement.*') || $cwTabActive('sanction') || $cwTabActive('disbursement') ? 'active' : '' }}"
       href="{{ route('goal.sanction-disbursement.index') }}">
        <i class="bi bi-award"></i> <span class="nav-label">Sanction &amp; Disbursement</span>
    </a>
</li>
@endif
@endif
@endif

@if(! $canLoanProc && $canPostDisb)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.completed-cases.*') ? 'active' : '' }}" href="{{ route('goal.completed-cases.index') }}">
        <i class="bi bi-check2-circle"></i> <span class="nav-label">Completed Cases</span>
    </a>
</li>
@endif

{{-- 4. Post-Disbursement --}}
@if($canPostDisb)
@if($isFullGoalNav)<li class="nav-item sidebar-section"><span class="sidebar-section-label">Post-Disbursement</span></li>@endif

@if($can('pms_verification_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.pms.*') ? 'active' : '' }}" href="{{ route('goal.pms.index') }}">
        <i class="bi bi-layers"></i> <span class="nav-label">PMS Queue</span>
    </a>
</li>
@endif

@if($can('accounts_queue_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.accounts.*') ? 'active' : '' }}" href="{{ route('goal.accounts.index') }}">
        <i class="bi bi-journal-check"></i> <span class="nav-label">Accounts Queue</span>
    </a>
</li>
@endif

@if($can('payout_processing_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.payouts.*') ? 'active' : '' }}" href="{{ route('goal.payouts.index') }}">
        <i class="bi bi-cash-stack"></i> <span class="nav-label">Payout Management</span>
    </a>
</li>
@endif
@endif

{{-- 5. Performance & Finance --}}
@if($canPerfFin)
@if($isFullGoalNav)<li class="nav-item sidebar-section"><span class="sidebar-section-label">Performance &amp; Finance</span></li>@endif

@if($can('view_targets_guard') || $can('manage_targets_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.targets.*') ? 'active' : '' }}" href="{{ route('goal.targets.index') }}">
        <i class="bi bi-bullseye"></i> <span class="nav-label">Targets</span>
    </a>
</li>
@endif

@if($can('revenue_ledger_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.revenue-ledger', 'goal.revenue-ledger.*') ? 'active' : '' }}" href="{{ route('goal.revenue-ledger') }}">
        <i class="bi bi-currency-rupee"></i> <span class="nav-label">Revenue Ledger</span>
    </a>
</li>
@endif

@if($can('accounts_queue_guard') || $can('revenue_ledger_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.revenue-split.*') ? 'active' : '' }}" href="{{ route('goal.revenue-split.index') }}">
        <i class="bi bi-pie-chart"></i> <span class="nav-label">Revenue Split</span>
    </a>
</li>
@endif

{{-- Moved into MIS Reports -> Branch MIS
@if($can('branch_mis_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.branch-mis', 'goal.branch-mis.*') ? 'active' : '' }}" href="{{ route('goal.branch-mis') }}">
        <i class="bi bi-grid-3x3-gap"></i> <span class="nav-label">Branch MIS</span>
    </a>
</li>
@endif
--}}
@endif

{{-- 6. Masters --}}
@if($isFullGoalNav && $canMasters)
<li class="nav-item sidebar-section"><span class="sidebar-section-label">Masters</span></li>
@if($canProducts)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">
        <i class="bi bi-box-seam"></i> <span class="nav-label">Products</span>
    </a>
</li>
@endif
@if($canDispositions)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.dispositions.*') ? 'active' : '' }}" href="{{ route('goal.masters.dispositions.index') }}">
        <i class="bi bi-list-check"></i> <span class="nav-label">Dispositions</span>
    </a>
</li>
@endif
@if($canSources)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.sources.*') ? 'active' : '' }}" href="{{ route('goal.masters.sources.index') }}">
        <i class="bi bi-signpost-2"></i> <span class="nav-label">Sources</span>
    </a>
</li>
@endif
@if($canPurposes)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.purposes.*') ? 'active' : '' }}" href="{{ route('goal.masters.purposes.index') }}">
        <i class="bi bi-bullseye"></i> <span class="nav-label">Purposes</span>
    </a>
</li>
@endif
@if($canBanks)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.banks.*') ? 'active' : '' }}" href="{{ route('goal.masters.banks.index') }}">
        <i class="bi bi-bank"></i> <span class="nav-label">Banks</span>
    </a>
</li>
@endif
@elseif(!$isFullGoalNav && ($canDispositions || $canSources || $canPurposes || $canBanks || $canProducts))
@if($canProducts)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">
        <i class="bi bi-box-seam"></i> <span class="nav-label">Products</span>
    </a>
</li>
@endif
@if($canDispositions)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.dispositions.*') ? 'active' : '' }}" href="{{ route('goal.masters.dispositions.index') }}">
        <i class="bi bi-list-check"></i> <span class="nav-label">Dispositions</span>
    </a>
</li>
@endif
@if($canSources)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.sources.*') ? 'active' : '' }}" href="{{ route('goal.masters.sources.index') }}">
        <i class="bi bi-signpost-2"></i> <span class="nav-label">Sources</span>
    </a>
</li>
@endif
@if($canPurposes)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.purposes.*') ? 'active' : '' }}" href="{{ route('goal.masters.purposes.index') }}">
        <i class="bi bi-bullseye"></i> <span class="nav-label">Purposes</span>
    </a>
</li>
@endif
@if($canBanks)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.masters.banks.*') ? 'active' : '' }}" href="{{ route('goal.masters.banks.index') }}">
        <i class="bi bi-bank"></i> <span class="nav-label">Banks</span>
    </a>
</li>
@endif
@endif

{{-- 7. Organization --}}
@if($isFullGoalNav && $canOrg)
<li class="nav-item sidebar-section"><span class="sidebar-section-label">Organization</span></li>

@if($can('manage_org_units_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.org-units.*') ? 'active' : '' }}" href="{{ route('goal.org-units.index') }}">
        <i class="bi bi-diagram-2"></i> <span class="nav-label">Org Hierarchy</span>
    </a>
</li>
@endif

@if($can('manage_users_guard') || $can('manage_roles_guard') || $can('manage_permissions_guard') || $isSuper
    || $can('manage_crm_user_guard') || $can('view_crm_user_guard') || $can('create_crm_user_guard') || $can('edit_crm_user_guard')
    || $can('manage_crm_role_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('permissions.*') || request()->routeIs('access.settings.*') ? 'active' : '' }}"
       href="{{ route('users.index') }}">
        <i class="bi bi-people"></i> <span class="nav-label">User &amp; Role Management</span>
    </a>
</li>
@endif
@elseif(!$isFullGoalNav && $can('manage_org_units_guard'))
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('goal.org-units.*') ? 'active' : '' }}" href="{{ route('goal.org-units.index') }}">
        <i class="bi bi-diagram-2"></i> <span class="nav-label">Org Hierarchy</span>
    </a>
</li>
@endif

@if($isFullGoalNav)
{{-- 8. System --}}
<li class="nav-item sidebar-section"><span class="sidebar-section-label">System</span></li>
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
        <i class="bi bi-bell"></i> <span class="nav-label">Notifications</span>
    </a>
</li>
@if($canAuditLogs)
<li class="nav-item">
    <a class="nav-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}">
        <i class="bi bi-clipboard-data"></i> <span class="nav-label">Audit Logs</span>
    </a>
</li>
@endif
@include('layouts.sidebar_menu_settings')
@endif