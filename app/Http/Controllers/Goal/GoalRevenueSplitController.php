<?php

namespace App\Http\Controllers\Goal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Goal\Concerns\AuthorizesGoal;
use App\Models\GoalAccountsItem;
use App\Models\GoalOrgUnit;
use App\Models\GoalRevenueEntry;
use App\Services\Goal\GoalPayoutSplitService;
use Illuminate\Http\Request;

class GoalRevenueSplitController extends Controller
{
    use AuthorizesGoal;

    public function __construct(protected GoalPayoutSplitService $splitService)
    {
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        if (! $user || (! $user->hasCrmPermission('accounts_queue_guard') && ! $user->hasCrmPermission('revenue_ledger_guard'))) {
            abort(403, 'You do not have permission to access Revenue Split.');
        }

        $q = trim((string) $request->query('q', ''));
        $branchId = $request->query('branch_id');
        $sourceFilter = trim((string) $request->query('source', ''));
        $splitStatus = trim((string) $request->query('split_status', ''));

        $query = $this->scopeByLoanCase(GoalAccountsItem::query())
            ->with([
                'loanCase.orgUnit',
                'loanCase.owner',
                'loanCase.lead',
                'disbursement',
                'payout',
                'payinReceipts',
            ])
            ->where('payin_status', 'Completed')
            ->latest('id');

        if ($branchId !== null && $branchId !== '') {
            $query->whereHas('loanCase', fn ($c) => $c->where('goal_org_unit_id', (int) $branchId));
        }

        if ($q !== '') {
            $query->whereHas('loanCase', function ($c) use ($q) {
                $c->where('case_no', 'like', '%'.$q.'%')
                    ->orWhere('customer_name', 'like', '%'.$q.'%')
                    ->orWhere('lender_name', 'like', '%'.$q.'%');
            });
        }

        $allItems = $query->get();

        // Filter to closed/completed cases:
        // - Direct Source / VRM Source: Pay-in completed
        // - Connector / Other Source: Pay-in completed AND Payout status === 'Paid'
        $rows = [];
        foreach ($allItems as $item) {
            $case = $item->loanCase;
            if (! $case) {
                continue;
            }
            $isNoPayout = $case->isNoPayoutSource();
            $isPaid = $item->payout?->status === 'Paid';
            if (! $isNoPayout && ! $isPaid) {
                continue;
            }

            $srcType = $case->isDirectSource()
                ? 'Direct Source'
                : ($case->isVrmSource() ? 'VRM Source' : 'Connector Source');

            if ($sourceFilter !== '' && strtolower($srcType) !== strtolower($sourceFilter)) {
                continue;
            }

            $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
            $payinAmt = (float) (
                $item->payinReceipts()->sum('amount')
                ?: $item->invoice_taxable_amount
                ?: ($mis['payin_amt'] ?? $mis['payin_amount'] ?? $item->payin_received_amount ?? 0)
            );
            $payoutPaid = $isNoPayout ? 0.0 : (float) ($item->payout?->received_amount ?: $item->payout?->expected_amount ?: 0);
            $netPool = max(0.0, round($payinAmt - $payoutPaid, 2));

            $split = $this->splitService->computeSplit($item, $netPool);
            // For Revenue Split module, we split 100% of the Net Revenue Pool across internal handlers
            // (connector payout is already deducted above), so ignore connector_pct inside net-pool split.
            $members = $this->normalizeNetPoolMembers($item, $split['members'] ?? [], $netPool);

            $alreadyPosted = GoalRevenueEntry::query()
                ->where('goal_loan_case_id', $case->id)
                ->where(function ($w) {
                    $w->where('note', 'like', 'Team split:%')
                        ->orWhere('note', 'like', 'Payout split:%');
                })
                ->exists();

            // Only treat as completed when ledger rows exist (meta alone used to show Split Completed with Achieved 0).
            $isSplitDone = $alreadyPosted;

            if ($splitStatus === 'pending' && $isSplitDone) {
                continue;
            }
            if ($splitStatus === 'completed' && ! $isSplitDone) {
                continue;
            }

            $rows[] = [
                'item' => $item,
                'case' => $case,
                'source_label' => $srcType,
                'is_no_payout' => $isNoPayout,
                'payin_amt' => round($payinAmt, 2),
                'payout_paid' => round($payoutPaid, 2),
                'net_pool' => $netPool,
                'members' => $members,
                'is_split_done' => $isSplitDone,
                'posted_at' => data_get($item->workspace_meta, 'revenue_split_posted_at'),
            ];
        }

        $stats = [
            'total' => count($rows),
            'pending' => count(array_filter($rows, fn ($r) => ! $r['is_split_done'])),
            'completed' => count(array_filter($rows, fn ($r) => $r['is_split_done'])),
            'net_pool' => round(array_sum(array_map(fn ($r) => $r['net_pool'], $rows)), 2),
        ];

        $branches = GoalOrgUnit::query()
            ->where('type', 'branch')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('goal.revenue_split.index', compact(
            'rows', 'stats', 'branches', 'q', 'branchId', 'sourceFilter', 'splitStatus'
        ));
    }

    public function store(Request $request, GoalAccountsItem $item)
    {
        $user = auth()->user();
        if (! $user || (! $user->hasCrmPermission('accounts_queue_guard') && ! $user->hasCrmPermission('revenue_ledger_guard'))) {
            abort(403, 'You do not have permission to save Revenue Split.');
        }

        $item->loadMissing(['loanCase.owner', 'loanCase.lead', 'disbursement', 'payout']);
        $case = $item->loanCase;
        if (! $case) {
            abort(404);
        }

        $isNoPayout = $case->isNoPayoutSource();
        $isPaid = $item->payout?->status === 'Paid';
        if (! $item->payinCompleted() || (! $isNoPayout && ! $isPaid)) {
            return back()->withErrors(['split' => 'Case must be completed (Pay-in completed and Payout paid for Connector Source) before splitting revenue.']);
        }

        $data = $request->validate([
            'member_shares' => 'required|array|min:1',
            'member_shares.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $clean = [];
        $sum = 0.0;
        foreach ($data['member_shares'] as $uid => $pct) {
            if ($pct !== null && $pct !== '') {
                $p = round((float) $pct, 2);
                $clean[(string) (int) $uid] = $p;
                $sum += $p;
            }
        }
        if (round($sum, 2) > 100.0) {
            return back()->withErrors(['member_shares' => 'Total split percentage cannot exceed 100%.']);
        }
        if (round($sum, 2) <= 0.0) {
            return back()->withErrors(['member_shares' => 'Please enter split percentages greater than 0%.']);
        }

        $meta = is_array($item->workspace_meta) ? $item->workspace_meta : [];
        $meta['member_shares'] = $clean;
        $meta['revenue_split_posted_at'] = now()->toDateTimeString();
        $meta['revenue_split_posted_by'] = $user->id;
        $item->workspace_meta = $meta;
        $item->save();

        $mis = is_array($case->branch_mis) ? $case->branch_mis : [];
        $payinAmt = (float) (
            $item->payinReceipts()->sum('amount')
            ?: $item->invoice_taxable_amount
            ?: ($mis['payin_amt'] ?? $mis['payin_amount'] ?? $item->payin_received_amount ?? 0)
        );
        $payoutPaid = $isNoPayout ? 0.0 : (float) ($item->payout?->received_amount ?: $item->payout?->expected_amount ?: 0);
        $netPool = max(0.0, round($payinAmt - $payoutPaid, 2));

        if ($netPool > 0) {
            $this->splitService->recordNoPayoutTeamRevenues($item, $user, $netPool);
        } else {
            // Still refresh target actuals from any existing posted split entries.
            $this->splitService->recomputeRevenueTargetActuals(
                [],
                $case->goal_org_unit_id ? [(int) $case->goal_org_unit_id] : [],
                now()->format('Y-m')
            );
        }

        return redirect()
            ->route('goal.revenue-split.index')
            ->with('success', 'Revenue split saved for '.$case->case_no.'. User & Branch revenue targets updated.');
    }

    /**
     * Recompute member amounts directly against 100% of Net Revenue Pool (since connector payout is already deducted).
     */
    protected function normalizeNetPoolMembers(GoalAccountsItem $item, array $members, float $netPool): array
    {
        $count = count($members);
        if ($count === 0) {
            return [];
        }
        $custom = is_array(data_get($item->workspace_meta, 'member_shares'))
            ? data_get($item->workspace_meta, 'member_shares')
            : [];
        $hasCustom = false;
        foreach ($members as $m) {
            if (array_key_exists((string) $m['user_id'], $custom) && $custom[(string) $m['user_id']] !== null && $custom[(string) $m['user_id']] !== '') {
                $hasCustom = true;
                break;
            }
        }

        $out = [];
        if ($hasCustom) {
            foreach ($members as $m) {
                $uid = (string) $m['user_id'];
                $pct = isset($custom[$uid]) && $custom[$uid] !== '' ? max(0.0, min(100.0, (float) $custom[$uid])) : 0.0;
                $out[] = array_merge($m, [
                    'share_pct' => round($pct, 2),
                    'amount' => round($netPool * $pct / 100, 2),
                ]);
            }
        } else {
            $eachPct = floor((100 / $count) * 100) / 100;
            $runPct = 0.0;
            $runAmt = 0.0;
            foreach ($members as $idx => $m) {
                $pct = $idx === $count - 1 ? round(100 - $runPct, 2) : $eachPct;
                $runPct = round($runPct + $pct, 2);
                $amt = $idx === $count - 1 ? max(0.0, round($netPool - $runAmt, 2)) : round($netPool * $pct / 100, 2);
                $runAmt = round($runAmt + $amt, 2);
                $out[] = array_merge($m, [
                    'share_pct' => $pct,
                    'amount' => $amt,
                ]);
            }
        }

        return $out;
    }
}
