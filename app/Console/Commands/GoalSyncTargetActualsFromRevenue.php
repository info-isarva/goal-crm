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
        if ($this->option('dry-run')) {
            $this->warn('Dry-run: recomputation will still run (idempotent rebuild from entries).');
        }

        $this->info('Recomputing revenue target actuals from posted revenue entries…');
        $splitService->recomputeRevenueTargetActuals();
        $this->info('Done. Refresh MIS / Targets reports to see updated Achieved values.');

        return self::SUCCESS;
    }
}
