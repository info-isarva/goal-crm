<?php

namespace App\Services\Goal;

use App\Models\GoalAccountsItem;
use App\Models\GoalLoanCase;
use App\Models\GoalOrgUnit;
use App\Models\GoalPayout;
use App\Models\GoalRevenueEntry;
use App\Models\GoalTarget;
use App\Models\User;

class GoalPayoutSplitService
{
    /**
     * Compute Connector share + equal split of the remaining payout pool across everyone on the case
     * (Owner/SM/JSM, Branch Manager, and VRM if VRM lead).
     *
     * @return array{
     *   base_amount: float,
     *   connector_pct: ?float,
     *   connector_amount: float,
     *   team_pool: float,
     *   members: list<array{user_id:int,name:string,role:string,share_pct:float,amount:float}>
     * }
     */
    public function computeSplit(GoalAccountsItem $item, ?float $baseAmount = null): array
    {
        $item->loadMissing(['loanCase.owner', 'loanCase.lead', 'payout', 'payoutRequester']);
        $case = $item->loanCase;

        $base = $baseAmount !== null
            ? (float) $baseAmount
            : (float) ($item->payout?->expected_amount ?? 0);
        $base = max(0.0, round($base, 2));

        $connectorPct = $item->referral_pct !== null ? max(0.0, min(100.0, (float) $item->referral_pct)) : null;
        $connectorAmt = ($connectorPct !== null && $base > 0)
            ? round($base * ($connectorPct / 100), 2)
            : 0.0;
        $teamPool = max(0.0, round($base - $connectorAmt, 2));

        $members = $case ? $this->caseTeamMembers($case, $item) : [];
        $count = count($members);
        $resultMembers = [];

        $customShares = is_array(data_get($item->workspace_meta, 'member_shares'))
            ? data_get($item->workspace_meta, 'member_shares')
            : [];
        $hasCustom = false;
        foreach ($members as $m) {
            if (array_key_exists((string) $m['user_id'], $customShares) && $customShares[(string) $m['user_id']] !== null && $customShares[(string) $m['user_id']] !== '') {
                $hasCustom = true;
                break;
            }
        }

        if ($count > 0 && $hasCustom) {
            foreach ($members as $m) {
                $uid = (string) $m['user_id'];
                $pct = isset($customShares[$uid]) && $customShares[$uid] !== ''
                    ? max(0.0, min(100.0, (float) $customShares[$uid]))
                    : 0.0;
                $amt = $base > 0 ? round($base * ($pct / 100), 2) : 0.0;

                $resultMembers[] = [
                    'user_id' => $m['user_id'],
                    'name' => $m['name'],
                    'role' => $m['role'],
                    'share_pct' => $pct,
                    'amount' => $amt,
                ];
            }
        } elseif ($count > 0 && $teamPool > 0) {
            $eachAmt = round($teamPool / $count, 2);
            $eachPct = round((100 - ($connectorPct ?? 0)) / $count, 2);
            $running = 0.0;

            foreach ($members as $idx => $m) {
                $amt = ($idx === $count - 1)
                    ? max(0.0, round($teamPool - $running, 2))
                    : $eachAmt;
                $running = round($running + $amt, 2);

                $resultMembers[] = [
                    'user_id' => $m['user_id'],
                    'name' => $m['name'],
                    'role' => $m['role'],
                    'share_pct' => $eachPct,
                    'amount' => $amt,
                ];
            }
        } else {
            foreach ($members as $m) {
                $resultMembers[] = [
                    'user_id' => $m['user_id'],
                    'name' => $m['name'],
                    'role' => $m['role'],
                    'share_pct' => 0.0,
                    'amount' => 0.0,
                ];
            }
        }

        return [
            'base_amount' => $base,
            'connector_pct' => $connectorPct,
            'connector_amount' => $connectorAmt,
            'team_pool' => $teamPool,
            'members' => $resultMembers,
        ];
    }

    /**
     * Automatically split net revenue equally across eligible case team members (based on source)
     * as soon as pay-in is marked Completed, posting GoalRevenueEntry rows and updating GoalTargets.
     */
    public function autoSplitOnPayinCompleted(GoalAccountsItem $item, User $actor, float $receivedPayin = 0.0): void
    {
        $item->loadMissing(['loanCase.owner', 'loanCase.lead', 'payout', 'payoutRequester']);
        $case = $item->loanCase;
        if (! $case || ! $item->payinCompleted()) {
            return;
        }

        $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
        $payinAmt = $receivedPayin > 0
            ? $receivedPayin
            : (float) ($item->payinReceipts()->sum('amount') ?: $item->invoice_taxable_amount ?: ($mis['payin_amt'] ?? $mis['payin_amount'] ?? 0));

        $payoutAmt = $case->isNoPayoutSource()
            ? 0.0
            : (float) ($item->payout?->expected_amount ?: ($mis['payout_amt'] ?? $mis['payout_amount'] ?? 0));

        $netPool = max(0.0, round($payinAmt - $payoutAmt, 2));
        if ($netPool <= 0) {
            return;
        }

        $this->recordNoPayoutTeamRevenues($item, $actor, $netPool);

        $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        if (empty($meta['revenue_split_posted_at'])) {
            $meta['revenue_split_posted_at'] = now()->toDateTimeString();
            $meta['revenue_split_posted_by'] = $actor->id;
            $meta['revenue_split_auto'] = true;
            $item->workspace_meta = $meta;
            $item->save();
        }
    }

    /**
     * Record equal-split GoalRevenueEntry rows for each team member when payout is completed (idempotent).
     */
    public function recordSplitRevenues(GoalPayout $payout, User $actor): void
    {
        $payout->loadMissing(['loanCase.owner', 'loanCase.lead', 'disbursement.accountsItem.payoutRequester']);
        $case = $payout->loanCase;
        $item = $payout->disbursement?->accountsItem;
        if (! $case || ! $item) {
            return;
        }

        // Skip Direct Source (no payout)
        $srcRaw = strtolower(trim((string) (
            data_get($case->customer_details, 'case_source')
            ?: data_get($case->customer_details, 'lead_source')
            ?: $case->lead?->source
            ?: ''
        )));
        if (str_contains($srcRaw, 'direct')) {
            return;
        }

        // Idempotency guard: do not post duplicate payout split entries for the same case
        $alreadyPosted = GoalRevenueEntry::query()
            ->where('goal_loan_case_id', $case->id)
            ->where('note', 'like', 'Payout split:%')
            ->exists();
        if ($alreadyPosted) {
            return;
        }

        $paidTotal = (float) ($payout->received_amount > 0 ? $payout->received_amount : $payout->expected_amount);
        $split = $this->computeSplit($item, $paidTotal);

        $postedMembers = [];
        foreach ($split['members'] as $m) {
            if ($m['amount'] <= 0) {
                continue;
            }
            GoalRevenueEntry::create([
                'goal_loan_case_id' => $case->id,
                'goal_disbursement_id' => null,
                'amount' => $m['amount'],
                'attributed_user_id' => $m['user_id'],
                'goal_org_unit_id' => $case->goal_org_unit_id,
                'entry_type' => GoalRevenueEntry::TYPE_RECOGNIZED,
                'status' => GoalRevenueEntry::STATUS_POSTED,
                'posted_at' => now(),
                'created_by' => $actor->id,
                'note' => sprintf('Payout split: %s (%s%%)', $m['role'], rtrim(rtrim(number_format($m['share_pct'], 2), '0'), '.')),
                'reason' => sprintf('Payout revenue split for %s (%s)', $m['name'], $case->case_no ?: 'Case'),
            ]);
            $postedMembers[] = $m;
        }

        if ($postedMembers !== []) {
            $this->syncPayoutSplitTargets($case, $postedMembers, now()->format('Y-m'));
        }
    }

    /**
     * Record team revenue split entries for Direct Source / VRM Source cases (no external payout)
     * based on Pay-in amount, and roll into User & Branch revenue targets.
     */
    public function recordNoPayoutTeamRevenues(GoalAccountsItem $item, User $actor, float $baseAmount): void
    {
        $item->loadMissing(['loanCase.owner', 'loanCase.lead', 'payoutRequester']);
        $case = $item->loanCase;
        if (! $case || $baseAmount <= 0) {
            return;
        }

        // Idempotency guard: do not post duplicate split entries for the same case
        $alreadyPosted = GoalRevenueEntry::query()
            ->where('goal_loan_case_id', $case->id)
            ->where('note', 'like', 'Team split:%')
            ->exists();
        if ($alreadyPosted) {
            return;
        }

        $split = $this->computeSplit($item, $baseAmount);
        $postedMembers = [];
        foreach ($split['members'] as $m) {
            if ($m['amount'] <= 0) {
                continue;
            }
            GoalRevenueEntry::create([
                'goal_loan_case_id' => $case->id,
                'goal_disbursement_id' => null,
                'amount' => $m['amount'],
                'attributed_user_id' => $m['user_id'],
                'goal_org_unit_id' => $case->goal_org_unit_id,
                'entry_type' => GoalRevenueEntry::TYPE_RECOGNIZED,
                'status' => GoalRevenueEntry::STATUS_POSTED,
                'posted_at' => now(),
                'created_by' => $actor->id,
                'note' => sprintf('Team split: %s (%s%%)', $m['role'], rtrim(rtrim(number_format($m['share_pct'], 2), '0'), '.')),
                'reason' => sprintf('Team revenue split for %s (%s)', $m['name'], $case->case_no ?: 'Case'),
            ]);
            $postedMembers[] = $m;
        }

        if ($postedMembers !== []) {
            $this->syncPayoutSplitTargets($case, $postedMembers, now()->format('Y-m'));
        }
    }

    /**
     * Roll payout split revenue into Approved revenue targets for each team member and the branch (plus ancestor org units).
     *
     * @param  list<array{user_id:int,name:string,role:string,share_pct:float,amount:float}>  $members
     */
    protected function syncPayoutSplitTargets(GoalLoanCase $case, array $members, string $period): void
    {
        $totalTeamRevenue = 0.0;

        foreach ($members as $m) {
            $amt = round((float) $m['amount'], 2);
            if ($amt <= 0) {
                continue;
            }
            $totalTeamRevenue += $amt;

            $userTargets = GoalTarget::query()
                ->where('period', $period)
                ->where('status', 'Approved')
                ->where('metric', 'revenue')
                ->where('user_id', (int) $m['user_id'])
                ->whereNull('goal_org_unit_id')
                ->get();

            foreach ($userTargets as $target) {
                $target->actual = round((float) $target->actual + $amt, 2);
                $target->recalculateClosingShortfall();
                $target->save();
            }
        }

        if ($totalTeamRevenue > 0 && $case->goal_org_unit_id) {
            $orgIds = [(int) $case->goal_org_unit_id];
            $unit = GoalOrgUnit::query()->find($case->goal_org_unit_id);
            if ($unit) {
                $orgIds = array_values(array_unique(array_merge($orgIds, $unit->ancestorIds())));
            }

            $orgTargets = GoalTarget::query()
                ->where('period', $period)
                ->where('status', 'Approved')
                ->where('metric', 'revenue')
                ->whereIn('goal_org_unit_id', $orgIds)
                ->whereNull('user_id')
                ->get();

            foreach ($orgTargets as $target) {
                $target->actual = round((float) $target->actual + $totalTeamRevenue, 2);
                $target->recalculateClosingShortfall();
                $target->save();
            }
        }
    }

    /**
     * Collect unique team members on the case: Owner (SM/JSM/SSM), BM, and VRM (if VRM lead).
     *
     * @return list<array{user_id:int,name:string,role:string}>
     */
    protected function caseTeamMembers(GoalLoanCase $case, GoalAccountsItem $item): array
    {
        $seen = [];
        $members = [];
        $isVrmSource = $case->isVrmSource();

        $add = function (?User $u) use (&$seen, &$members, $isVrmSource) {
            if (! $u || ! $u->id || isset($seen[$u->id])) {
                return;
            }
            $roleType = (int) ($u->crm_role_type ?? -1);
            $jobRole = strtolower(trim((string) ($u->job_role ?? '')));

            $role = match (true) {
                $roleType === 8 || in_array($jobRole, ['bm', 'branch_manager'], true) => 'BM',
                $roleType === 9 || $jobRole === 'vrm' => 'VRM',
                $roleType === 10 || $jobRole === 'jsm' => 'JSM',
                $roleType === 11 || $jobRole === 'sm' => 'SM',
                $roleType === 12 || $jobRole === 'ssm' => 'SSM',
                default => null,
            };

            // Only include BM, VRM, and Sales Team (JSM / SM / SSM); exclude MD, Admin, Cluster, etc.
            // For VRM Source cases, split is only for VRM and Sales Team — exclude BM.
            if ($role === null || ($isVrmSource && $role === 'BM')) {
                return;
            }

            $seen[$u->id] = true;
            $members[] = [
                'user_id' => (int) $u->id,
                'name' => (string) $u->name,
                'role' => $role,
            ];
        };

        // 1. Branch Manager (only for non-VRM sources; VRM source splits only between VRM & Sales Team)
        if (! $isVrmSource) {
            $bmId = (int) data_get($case->customer_details, 'branch_manager_id');
            $bmUser = $bmId > 0 ? User::find($bmId) : null;
            if (! $bmUser && $item->payoutRequester) {
                $bmUser = $item->payoutRequester;
            }
            if (! $bmUser && $case->goal_org_unit_id) {
                $bmUser = User::query()
                    ->where('goal_org_unit_id', $case->goal_org_unit_id)
                    ->where(function ($q) {
                        $q->where('crm_role_type', 8)->orWhereIn('job_role', ['bm', 'branch_manager']);
                    })
                    ->first();
            }
            $add($bmUser);
        }

        // 2. Case Owner (only if BM / VRM / Sales Team)
        $add($case->owner);

        // 3. VRM (if VRM lead)
        $srcRaw = strtolower(trim((string) (
            data_get($case->customer_details, 'case_source')
            ?: data_get($case->customer_details, 'lead_source')
            ?: $case->lead?->source
            ?: ''
        )));
        if (str_contains($srcRaw, 'vrm') && $case->lead) {
            $vrmUser = $case->lead->vrmCalls()->with('user')->latest()->first()?->user
                ?? $case->lead->creator;
            $add($vrmUser);
        }

        return $members;
    }
}
