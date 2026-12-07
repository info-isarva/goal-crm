<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('goal_pms_items')) {
            return;
        }

        Schema::table('goal_pms_items', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_pms_items', 'bank_mail_sent_at')) {
                $table->timestamp('bank_mail_sent_at')->nullable()->after('verified_at');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_mail_sent_by')) {
                $table->foreignId('bank_mail_sent_by')->nullable()->after('bank_mail_sent_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_mail_to')) {
                $table->string('bank_mail_to', 255)->nullable()->after('bank_mail_sent_by');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reject_reason')) {
                $table->text('bank_reject_reason')->nullable()->after('bank_mail_to');
            }
            if (! Schema::hasColumn('goal_pms_items', 'resubmitted_at')) {
                $table->timestamp('resubmitted_at')->nullable()->after('bank_reject_reason');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('goal_pms_items')) {
            return;
        }

        Schema::table('goal_pms_items', function (Blueprint $table) {
            if (Schema::hasColumn('goal_pms_items', 'bank_mail_sent_by')) {
                $table->dropConstrainedForeignId('bank_mail_sent_by');
            }
            foreach (['bank_mail_sent_at', 'bank_mail_to', 'bank_reject_reason', 'resubmitted_at'] as $col) {
                if (Schema::hasColumn('goal_pms_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
