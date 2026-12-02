<?php

namespace App\Http\Controllers\Goal\Concerns;

use App\Models\GoalLoanCase;
use App\Models\User;
use App\Services\Goal\GoalDashboardService;
use App\Services\Goal\GoalWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait AuthorizesGoal
{
    protected function requireGoalPermission(string $guard): void
    {
        if (! auth()->user()->hasCrmPermission($guard)) {
            abort(403, 'Unauthorized action.');
        }
    }

    /**
     * Banking Add/Edit (Login ID, lender stages, disbursement) is a BM ops process.
     * Allowed: BM; sales with permanent edit_case_banking_guard; or case banking_editors share.
     * View-only for MD / CEO / RD / Cluster / others even if they inherit the guard.
     */
    protected function userCanEditCaseBanking(?GoalLoanCase $case = null, $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        $roleKey = app(\App\Services\Goal\GoalDashboardService::class)->resolveRoleKey($user);

        // BM owns the banking workflow.
        if ($roleKey === 'bm' || (int) ($user->crm_role_type ?? -1) === 8) {
            return true;
        }

        // Temporary per-case access granted by BM.
        if ($case && $case->hasBankingEditor((int) $user->id)) {
            return true;
        }

        // Permanent Banking permission for sales roles only (not executives / reviewers).
        if ($user->hasCrmPermission('edit_case_banking_guard')
            && in_array($roleKey, ['sm', 'jsm', 'ssm'], true)) {
            return true;
        }

        return false;
    }

    protected function requireCaseBankingEdit(GoalLoanCase $case): void
    {
        if (! $this->userCanEditCaseBanking($case)) {
            abort(403, 'Banking edit requires permission or case access from BM.');
        }
    }

    protected function wantsAjaxResponse(?Request $request = null): bool
    {
        $request = $request ?: request();

        return $request instanceof Request && ($request->expectsJson() || $request->ajax());
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function ajaxOk(string $message, ?string $tab = null, bool $reload = true, array $extra = [])
    {
        if ($this->wantsAjaxResponse()) {
            return response()->json(array_merge([
                'success' => true,
                'message' => $message,
                'cw_tab' => $tab,
                'reload' => $reload,
            ], $extra));
        }

        $response = back()->with('success', $message);
        if ($tab) {
            $response->with('cw_tab', $tab);
        }

        return $response;
    }

    /**
     * @param  array<string, string|array<int, string>>  $errors
     */
    protected function ajaxFail(array $errors, ?string $tab = null, int $status = 422)
    {
        $normalized = [];
        foreach ($errors as $key => $message) {
            $normalized[$key] = is_array($message) ? array_values($message) : [(string) $message];
        }

        if ($this->wantsAjaxResponse()) {
            $first = collect($normalized)->flatten()->first() ?: 'Please fix the highlighted fields.';

            return response()->json([
                'message' => $first,
                'errors' => $normalized,
                'cw_tab' => $tab,
            ], $status);
        }

        $flat = [];
        foreach ($normalized as $key => $messages) {
            $flat[$key] = $messages[0] ?? 'Invalid.';
        }

        $response = back()->withInput()->withErrors($flat);
        if ($tab) {
            $response->with('cw_tab', $tab);
        }

        return $response;
    }

    /**
     * Block sales/workspace mutations once the case is Disbursed / PMS / Rejected / Closed.
     * Admins with manage_permissions_guard may override.
     */
    protected function assertCaseWorkspaceUnlocked(GoalLoanCase $case, ?string $cwTab = null): RedirectResponse|JsonResponse|null
    {
        if (! GoalWorkflow::isWorkspaceLocked($case->status)) {
            return null;
        }
        if (auth()->user()?->hasCrmPermission('manage_permissions_guard')) {
            return null;
        }

        $message = GoalWorkflow::workspaceLockMessage($case->status);
        $request = request();
        if ($request instanceof Request && ($request->expectsJson() || $request->ajax())) {
            return response()->json([
                'message' => $message,
                'errors' => ['workspace' => [$message]],
            ], 423);
        }

        return back()
            ->withInput()
            ->withErrors(['workspace' => $message])
            ->with('cw_tab', $cwTab ?: 'overview');
    }

    protected function scopedOrgIds(): array
    {
        return auth()->user()->goalScopedOrgUnitIds();
    }

    /**
     * JSM / SM / SSM only work their own assigned cases.
     */
    protected function userIsSalesAssignee(?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);

        return in_array($roleKey, ['jsm', 'sm', 'ssm'], true);
    }

    protected function restrictCasesToAssigneeIfSales($query): void
    {
        if ($this->userIsSalesAssignee()) {
            $query->where('owner_id', auth()->id());
        }
    }

    protected function assertSalesOwnsCase(GoalLoanCase $case): void
    {
        if ($this->userIsSalesAssignee() && (int) $case->owner_id !== (int) auth()->id()) {
            abort(403, 'You can only open cases assigned to you.');
        }
    }

    /**
     * Restrict a query that relates to a loan case.
     * Empty scope (no org unit, non-global) ⇒ no rows — never unfiltered "see all".
     */
    protected function scopeByLoanCase(Builder $query, string $relation = 'loanCase'): Builder
    {
        $scope = $this->scopedOrgIds();
        if ($scope === []) {
            return $query->whereRaw('0 = 1');
        }

        return $query->whereHas($relation, function (Builder $q) use ($scope) {
            $q->whereIn('goal_org_unit_id', $scope);
        });
    }

    /**
     * Restrict a query that has goal_org_unit_id on the root table.
     */
    protected function scopeByOrgColumn(Builder $query, string $column = 'goal_org_unit_id'): Builder
    {
        $scope = $this->scopedOrgIds();
        if ($scope === []) {
            return $query->whereRaw('0 = 1');
        }

        return $query->whereIn($column, $scope);
    }
}
