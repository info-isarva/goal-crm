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
            if (! Schema::hasColumn('goal_pms_items', 'bank_mail_cc')) {
                $table->string('bank_mail_cc', 500)->nullable()->after('bank_mail_to');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_mail_subject')) {
                $table->string('bank_mail_subject', 255)->nullable()->after('bank_mail_cc');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_mail_body')) {
                $table->text('bank_mail_body')->nullable()->after('bank_mail_subject');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('goal_pms_items')) {
            return;
        }

        Schema::table('goal_pms_items', function (Blueprint $table) {
            foreach (['bank_mail_cc', 'bank_mail_subject', 'bank_mail_body'] as $col) {
                if (Schema::hasColumn('goal_pms_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
