<?php

namespace App\Services\Goal;

use App\Models\GoalLoanCase;
use App\Models\GoalPmsItem;
use App\Models\User;
use App\Services\Goal\GoalDashboardService;

/**
 * Sidebar badge counts for Loan Processing review modules.
 * Mirrors the Loan Cases index scope (org scope + sales-assignee restriction + journey active)
 * so the numbers match the lists opened from the sidebar.
 */
class GoalCaseReviewCountService
{
    /**
     * @return array{pms_review:int, accounts_review:int}
     */
    public function counts(User $user): array
    {
        $scope = $user->goalScopedOrgUnitIds();

        $base = GoalLoanCase::query();
        if ($scope !== []) {
            $base->whereIn('goal_org_unit_id', $scope);
        }
        if ($this->isSalesAssignee($user)) {
            $base->where('owner_id', $user->id);
        }
        $base->journeyActive();

        $pmsReview = (clone $base)->where(function ($q) {
            $q->where('status', 'PMS')
                ->orWhereHas(
                    'pmsItems',
                    fn ($pms) => $pms->whereIn('status', GoalPmsItem::CASE_LIST_PMS_STATUSES)
                );
        })->count();

        $accountsReview = (clone $base)->whereHas('accountsItems')->count();

        return [
            'pms_review' => $pmsReview,
            'accounts_review' => $accountsReview,
        ];
    }

    private function isSalesAssignee(User $user): bool
    {
        $roleKey = app(GoalDashboardService::class)->resolveRoleKey($user);

        return in_array($roleKey, ['jsm', 'sm', 'ssm'], true);
    }
}
