<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goal_accounts_items', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_accounts_items', 'payout_request_status')) {
                $table->string('payout_request_status', 40)->nullable()->after('payin_status');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'referral_pct')) {
                $table->decimal('referral_pct', 8, 4)->nullable()->after('payout_request_status');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'referral_name')) {
                $table->string('referral_name', 160)->nullable()->after('referral_pct');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'referral_note')) {
                $table->text('referral_note')->nullable()->after('referral_name');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'payout_request_note')) {
                $table->text('payout_request_note')->nullable()->after('referral_note');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'payout_requested_at')) {
                $table->timestamp('payout_requested_at')->nullable()->after('payout_request_note');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'payout_requested_by')) {
                $table->foreignId('payout_requested_by')->nullable()->after('payout_requested_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('goal_accounts_items', 'payout_released_at')) {
                $table->timestamp('payout_released_at')->nullable()->after('payout_requested_by');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'payout_released_by')) {
                $table->foreignId('payout_released_by')->nullable()->after('payout_released_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('goal_accounts_items', function (Blueprint $table) {
            foreach (['payout_released_by', 'payout_requested_by'] as $fk) {
                if (Schema::hasColumn('goal_accounts_items', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach ([
                'payout_released_at', 'payout_requested_at', 'payout_request_note',
                'referral_note', 'referral_name', 'referral_pct', 'payout_request_status',
            ] as $col) {
                if (Schema::hasColumn('goal_accounts_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
