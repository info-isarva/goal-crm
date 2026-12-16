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

        // Sidebar badge = open PMS cycle only (Verified cases leave this queue).
        $pmsReview = (clone $base)->whereHas(
            'pmsItems',
            fn ($pms) => $pms->whereIn('status', GoalPmsItem::OPEN_LIST_STATUSES)
        )->count();

        // Same rule as the Accounts Review "Pending Review" tab: PMS verified first,
        // and rejected payout requests are left out (they sit under the Rejected tab).
        $accountsReview = (clone $base)->whereHas(
            'accountsItems',
            fn ($q) => app(GoalAccountsQueueService::class)->restrictToPmsCleared($q)
                ->where(fn ($s) => $s->whereNull('payout_request_status')
                    ->orWhere('payout_request_status', '!=', 'Rejected'))
        )->count();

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
