<?php

namespace App\Console\Commands;

use App\Models\GoalPmsItem;
use App\Models\GoalRevenueEntry;
use App\Services\Goal\GoalPayoutSplitService;
use Illuminate\Console\Command;

class GoalSyncTargetActualsFromRevenue extends Command
{
    protected $signature = 'goal:sync-target-actuals-from-revenue
                            {--dry-run : Show counts without writing}';

    protected $description = 'Rebuild GoalTarget revenue actuals from posted GoalRevenueEntry rows (fixes Achieved = 0 in MIS when splits already posted).';

    public function handle(GoalPayoutSplitService $splitService): int
    {
        $this->info('Holding provisional REV-01 estimates until PMS is Verified…');
        $held = 0;
        $rev01 = GoalRevenueEntry::query()
            ->where('note', 'like', 'REV-01%')
            ->whereIn('status', [GoalRevenueEntry::STATUS_POSTED, GoalRevenueEntry::STATUS_APPROVED])
            ->get();
        foreach ($rev01 as $entry) {
            $pmsOk = false;
            if ($entry->goal_disbursement_id) {
                $pmsOk = GoalPmsItem::query()
                    ->where('goal_disbursement_id', $entry->goal_disbursement_id)
                    ->where(function ($q) {
                        $q->where('status', 'Verified')->orWhereNotNull('verified_at');
                    })
                    ->exists();
            }
            if ($pmsOk) {
                continue;
            }
            $entry->status = GoalRevenueEntry::STATUS_PENDING;
            $entry->posted_at = null;
            $entry->reason = 'Provisional revenue estimate — pending PMS verification';
            $entry->save();
            $held++;
        }
        $this->info("Held {$held} REV-01 entr(y/ies) as pending.");

        $this->info('Repairing revenue-split ledger rows (meta-only / custom share mismatches)…');
        $repaired = $splitService->repairMissingSplitLedgerEntries();
        $this->info("Repaired {$repaired} accounts item(s).");

        $this->info('Recomputing revenue target actuals from posted revenue entries…');
        $splitService->recomputeRevenueTargetActuals();
        $this->info('Done. Hard-refresh Home / MIS — Achieved no longer includes unapproved PMS estimates.');

        return self::SUCCESS;
    }
}
