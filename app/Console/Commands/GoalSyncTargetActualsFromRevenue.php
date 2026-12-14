<?php

namespace App\Console\Commands;

use App\Services\Goal\GoalPayoutSplitService;
use Illuminate\Console\Command;

class GoalSyncTargetActualsFromRevenue extends Command
{
    protected $signature = 'goal:sync-target-actuals-from-revenue
                            {--dry-run : Show counts without writing}';

    protected $description = 'Rebuild GoalTarget revenue actuals from posted GoalRevenueEntry rows (fixes Achieved = 0 in MIS when splits already posted).';

    public function handle(GoalPayoutSplitService $splitService): int
    {
        $this->info('Repairing revenue-split ledger rows (meta-only / custom share mismatches)…');
        $repaired = $splitService->repairMissingSplitLedgerEntries();
        $this->info("Repaired {$repaired} accounts item(s).");

        $this->info('Recomputing revenue target actuals from posted revenue entries…');
        $splitService->recomputeRevenueTargetActuals();
        $this->info('Done. Hard-refresh MIS → Target vs Achievement to see updated Achieved values.');

        return self::SUCCESS;
    }
}
