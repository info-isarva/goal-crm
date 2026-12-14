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
     * Net revenue base for splits / target achievement: taxable pay-in (ex-GST), never GST-inclusive receipts.
     * Prefers invoice_taxable_amount → Branch MIS pay-in → receipts minus GST → raw hint.
     */
    public function resolveNetRevenueBaseAmount(GoalAccountsItem $item, float $receivedHint = 0.0): float
    {
        $item->loadMissing(['loanCase', 'payinReceipts']);
        $case = $item->loanCase;
        $mis = is_array($case?->branch_mis) ? $case->branch_mis : [];

        $taxable = (float) ($item->invoice_taxable_amount ?? 0);
        if ($taxable > 0) {
            return round($taxable, 2);
        }

        $misPayin = (float) ($mis['payin_amt'] ?? $mis['payin_amount'] ?? 0);
        if ($misPayin > 0) {
            return round($misPayin, 2);
        }

        $receipts = (float) ($item->relationLoaded('payinReceipts')
            ? $item->payinReceipts->sum('amount')
            : $item->payinReceipts()->sum('amount'));
        $gross = $receivedHint > 0 ? $receivedHint : $receipts;
        $gstAmount = (float) ($item->gst_amount ?? 0);
        $gstPct = (float) ($item->gst_pct ?? 0);

        if ($gross > 0 && $gstAmount > 0 && $gross > $gstAmount + 0.009) {
            return round($gross - $gstAmount, 2);
        }
        if ($gross > 0 && $gstPct > 0) {
            return round($gross / (1 + ($gstPct / 100)), 2);
        }
        if ($gross > 0) {
            return round($gross, 2);
        }

        return round((float) ($item->payin_received_amount ?? 0), 2);
    }

    /**
     * Automatically split net revenue equally across eligible case team members (based on source)
     * as soon as pay-in is marked Completed, posting GoalRevenueEntry rows and updating GoalTargets.
     */
    public function autoSplitOnPayinCompleted(GoalAccountsItem $item, User $actor, float $receivedPayin = 0.0): void
    {
        $item->loadMissing(['loanCase.owner', 'loanCase.lead', 'payout', 'payoutRequester', 'payinReceipts']);
        $case = $item->loanCase;
        if (! $case || ! $item->payinCompleted()) {
            return;
        }

        $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
        // Always use taxable pay-in (ex-GST). $receivedPayin is often GST-inclusive receipt total.
        $payinAmt = $this->resolveNetRevenueBaseAmount($item, $receivedPayin);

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

        $paidTotal = (float) ($payout->received_amount > 0 ? $payout->received_amount : $payout->expected_amount);
        $split = $this->computeSplit($item, $paidTotal);
        $postedMembers = [];

        if (! $alreadyPosted) {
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
        } else {
            $postedMembers = $split['members'] ?? [];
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

        // Idempotency: one Team-split ledger set per case. Replace only when custom shares
        // disagree with existing attributed users/amounts (so Achieved matches Revenue Split UI).
        $existingEntries = GoalRevenueEntry::query()
            ->where('goal_loan_case_id', $case->id)
            ->where('note', 'like', 'Team split:%')
            ->get();
        $alreadyPosted = $existingEntries->isNotEmpty();

        $split = $this->computeSplit($item, $baseAmount);
        $desired = collect($split['members'] ?? [])
            ->filter(fn ($m) => (float) ($m['amount'] ?? 0) > 0)
            ->values();

        $needsReplace = false;
        if ($alreadyPosted && $desired->isNotEmpty()) {
            $existingMap = $existingEntries
                ->groupBy(fn ($e) => (int) $e->attributed_user_id)
                ->map(fn ($rows) => round((float) $rows->sum('amount'), 2));
            $desiredMap = $desired
                ->groupBy(fn ($m) => (int) $m['user_id'])
                ->map(fn ($rows) => round((float) $rows->sum('amount'), 2));
            if ($existingMap->keys()->sort()->values()->all() !== $desiredMap->keys()->sort()->values()->all()) {
                $needsReplace = true;
            } else {
                foreach ($desiredMap as $uid => $amt) {
                    if (abs((float) $existingMap->get($uid, 0) - $amt) > 0.05) {
                        $needsReplace = true;
                        break;
                    }
                }
            }
        }

        if ($needsReplace) {
            GoalRevenueEntry::query()
                ->where('goal_loan_case_id', $case->id)
                ->where('note', 'like', 'Team split:%')
                ->delete();
            $alreadyPosted = false;
        }

        $postedMembers = [];
        if (! $alreadyPosted) {
            foreach ($desired as $m) {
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
        } else {
            $postedMembers = $desired->all();
        }

        if ($postedMembers !== []) {
            $this->syncPayoutSplitTargets($case, $postedMembers, now()->format('Y-m'));
        }
    }

    /**
     * Backfill Team-split ledger + target actuals for pay-in-completed cases that were marked
     * split-done in workspace_meta without GoalRevenueEntry rows (or with stale auto-split rows).
     *
     * @return int Number of accounts items repaired
     */
    public function repairMissingSplitLedgerEntries(?User $actor = null): int
    {
        $actor = $actor ?: User::query()->orderBy('id')->first();
        if (! $actor) {
            return 0;
        }

        $repaired = 0;
        $items = GoalAccountsItem::query()
            ->with(['loanCase.owner', 'loanCase.lead', 'payout', 'payinReceipts'])
            ->where('payin_status', 'Completed')
            ->latest('id')
            ->limit(500)
            ->get();

        foreach ($items as $item) {
            $case = $item->loanCase;
            if (! $case) {
                continue;
            }

            $isNoPayout = $case->isNoPayoutSource();
            $isPaid = $item->payout?->status === 'Paid';
            if (! $isNoPayout && ! $isPaid) {
                continue;
            }

            $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
            $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
            $payinAmt = $this->resolveNetRevenueBaseAmount($item);
            $payoutPaid = $isNoPayout ? 0.0 : (float) ($item->payout?->received_amount ?: $item->payout?->expected_amount ?: ($mis['payout_amt'] ?? $mis['payout_amount'] ?? 0));
            $netPool = max(0.0, round($payinAmt - $payoutPaid, 2));
            if ($netPool <= 0) {
                continue;
            }

            // Creates missing rows, or replaces GST-inflated / mismatched share amounts.
            $before = GoalRevenueEntry::query()
                ->where('goal_loan_case_id', $case->id)
                ->where('note', 'like', 'Team split:%')
                ->sum('amount');

            $this->recordNoPayoutTeamRevenues($item, $actor, $netPool);

            $after = GoalRevenueEntry::query()
                ->where('goal_loan_case_id', $case->id)
                ->where('note', 'like', 'Team split:%')
                ->sum('amount');

            if (empty($meta['revenue_split_posted_at'])) {
                $meta['revenue_split_posted_at'] = now()->toDateTimeString();
                $meta['revenue_split_posted_by'] = $actor->id;
                $meta['revenue_split_auto'] = true;
                $item->workspace_meta = $meta;
                $item->save();
            }

            if (abs((float) $before - (float) $after) > 0.05 || (float) $before <= 0) {
                $repaired++;
            }
        }

        $this->recomputeRevenueTargetActuals();

        return $repaired;
    }

    /**
     * Roll payout split revenue into Approved/Locked revenue targets for each team member and the branch (plus ancestor org units).
     *
     * @param  list<array{user_id:int,name:string,role:string,share_pct:float,amount:float}>  $members
     */
    protected function syncPayoutSplitTargets(GoalLoanCase $case, array $members, string $period): void
    {
        $userIds = [];
        foreach ($members as $m) {
            if ((float) ($m['amount'] ?? 0) > 0 && ! empty($m['user_id'])) {
                $userIds[] = (int) $m['user_id'];
            }
        }
        $userIds = array_values(array_unique($userIds));

        $orgIds = [];
        if ($case->goal_org_unit_id) {
            $orgIds[] = (int) $case->goal_org_unit_id;
            $unit = GoalOrgUnit::query()->find($case->goal_org_unit_id);
            if ($unit) {
                $orgIds = array_values(array_unique(array_merge($orgIds, $unit->ancestorIds())));
            }
        }

        // Rebuild from posted revenue entries so period mismatches (e.g. targets on next month)
        // and earlier incremental misses are corrected without double-counting.
        $this->recomputeRevenueTargetActuals($userIds, $orgIds, $period);
    }

    /**
     * Recompute revenue target actuals from posted GoalRevenueEntry rows for the given owners/orgs.
     * Event month prefers an exact-period target; otherwise credits next/prev/latest approved target.
     *
     * @param  list<int>  $userIds
     * @param  list<int>  $orgIds
     */
    public function recomputeRevenueTargetActuals(array $userIds = [], array $orgIds = [], ?string $hintPeriod = null): void
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        $orgIds = array_values(array_unique(array_filter(array_map('intval', $orgIds))));

        if ($userIds === [] && $orgIds === []) {
            // Full rebuild scope: everyone with a revenue target or a posted entry.
            $userIds = GoalRevenueEntry::query()
                ->whereNotNull('attributed_user_id')
                ->distinct()
                ->pluck('attributed_user_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $orgIds = GoalTarget::query()
                ->where('metric', 'revenue')
                ->whereNotNull('goal_org_unit_id')
                ->whereNull('user_id')
                ->distinct()
                ->pluck('goal_org_unit_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        foreach ($userIds as $uid) {
            $targets = GoalTarget::query()
                ->where('user_id', $uid)
                ->whereNull('goal_org_unit_id')
                ->where('metric', 'revenue')
                ->whereIn('status', [GoalTarget::STATUS_APPROVED, GoalTarget::STATUS_LOCKED])
                ->get();
            if ($targets->isEmpty()) {
                continue;
            }

            foreach ($targets as $t) {
                $t->actual = 0;
            }

            $entries = GoalRevenueEntry::query()
                ->where('attributed_user_id', $uid)
                ->whereIn('status', [GoalRevenueEntry::STATUS_POSTED, GoalRevenueEntry::STATUS_APPROVED])
                // Exclude provisional REV-01 estimates — Achieved counts taxable pay-in / team splits only.
                ->where(function ($q) {
                    $q->whereNull('note')->orWhere('note', 'not like', 'REV-01%');
                })
                ->get();

            foreach ($entries as $entry) {
                $amt = $this->signedRevenueAmount($entry);
                if ($amt == 0.0) {
                    continue;
                }
                $eventPeriod = $entry->posted_at
                    ? $entry->posted_at->format('Y-m')
                    : ($hintPeriod ?: now()->format('Y-m'));
                $bucket = $this->pickTargetForPeriod($targets, $eventPeriod);
                if ($bucket) {
                    $bucket->actual = round((float) $bucket->actual + $amt, 2);
                }
            }

            foreach ($targets as $t) {
                $t->recalculateClosingShortfall();
                $t->save();
            }
        }

        if ($orgIds === []) {
            return;
        }

        // Map each org unit -> itself + descendants (for rolling branch entries up to cluster/region).
        $allUnits = GoalOrgUnit::query()->get(['id', 'parent_id']);
        $childrenMap = [];
        foreach ($allUnits as $u) {
            $pid = $u->parent_id ? (int) $u->parent_id : null;
            if ($pid) {
                $childrenMap[$pid][] = (int) $u->id;
            }
        }
        $descendantsOf = function (int $root) use (&$descendantsOf, $childrenMap): array {
            $out = [$root];
            foreach ($childrenMap[$root] ?? [] as $child) {
                $out = array_merge($out, $descendantsOf($child));
            }

            return array_values(array_unique($out));
        };

        foreach ($orgIds as $oid) {
            $targets = GoalTarget::query()
                ->where('goal_org_unit_id', $oid)
                ->whereNull('user_id')
                ->where('metric', 'revenue')
                ->whereIn('status', [GoalTarget::STATUS_APPROVED, GoalTarget::STATUS_LOCKED])
                ->get();
            if ($targets->isEmpty()) {
                continue;
            }

            foreach ($targets as $t) {
                $t->actual = 0;
            }

            $scopeOrgIds = $descendantsOf($oid);
            $entries = GoalRevenueEntry::query()
                ->whereIn('goal_org_unit_id', $scopeOrgIds)
                ->whereIn('status', [GoalRevenueEntry::STATUS_POSTED, GoalRevenueEntry::STATUS_APPROVED])
                ->where(function ($q) {
                    $q->whereNull('note')->orWhere('note', 'not like', 'REV-01%');
                })
                ->get();

            foreach ($entries as $entry) {
                $amt = $this->signedRevenueAmount($entry);
                if ($amt == 0.0) {
                    continue;
                }
                $eventPeriod = $entry->posted_at
                    ? $entry->posted_at->format('Y-m')
                    : ($hintPeriod ?: now()->format('Y-m'));
                $bucket = $this->pickTargetForPeriod($targets, $eventPeriod);
                if ($bucket) {
                    $bucket->actual = round((float) $bucket->actual + $amt, 2);
                }
            }

            foreach ($targets as $t) {
                $t->recalculateClosingShortfall();
                $t->save();
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, GoalTarget>  $targets
     */
    protected function pickTargetForPeriod($targets, string $eventPeriod): ?GoalTarget
    {
        $byPeriod = $targets->groupBy(fn (GoalTarget $t) => (string) $t->period);
        if ($byPeriod->has($eventPeriod)) {
            return $byPeriod->get($eventPeriod)->first();
        }

        try {
            $cursor = \Carbon\Carbon::createFromFormat('Y-m', $eventPeriod)->startOfMonth();
            foreach ([
                $cursor->copy()->addMonthNoOverflow()->format('Y-m'),
                $cursor->copy()->subMonthNoOverflow()->format('Y-m'),
            ] as $alt) {
                if ($byPeriod->has($alt)) {
                    return $byPeriod->get($alt)->first();
                }
            }
        } catch (\Throwable) {
            // fall through
        }

        return $targets->sortByDesc(fn (GoalTarget $t) => (string) $t->period)->first();
    }

    protected function signedRevenueAmount(GoalRevenueEntry $entry): float
    {
        $amt = abs((float) $entry->amount);
        $type = (string) ($entry->entry_type ?: GoalRevenueEntry::TYPE_RECOGNIZED);
        if ($type === GoalRevenueEntry::TYPE_REVERSAL) {
            return -1 * $amt;
        }
        if ($type === GoalRevenueEntry::TYPE_ADJUSTMENT) {
            $dir = strtolower((string) ($entry->adjustment_direction ?? ''));
            if (in_array($dir, ['debit', 'decrease', 'minus', '-'], true)) {
                return -1 * $amt;
            }
        }

        return $amt;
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
