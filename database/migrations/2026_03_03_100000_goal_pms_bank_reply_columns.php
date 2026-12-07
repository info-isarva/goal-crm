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
            if (! Schema::hasColumn('goal_pms_items', 'bank_reply_path')) {
                $table->string('bank_reply_path', 500)->nullable()->after('bank_mail_to');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reply_file_name')) {
                $table->string('bank_reply_file_name', 255)->nullable()->after('bank_reply_path');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reply_message')) {
                $table->text('bank_reply_message')->nullable()->after('bank_reply_file_name');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reply_received_at')) {
                $table->timestamp('bank_reply_received_at')->nullable()->after('bank_reply_message');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reply_uploaded_by')) {
                $table->foreignId('bank_reply_uploaded_by')->nullable()->after('bank_reply_received_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reply_data')) {
                $table->json('bank_reply_data')->nullable()->after('bank_reply_uploaded_by');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reject_attachment_path')) {
                $table->string('bank_reject_attachment_path', 500)->nullable()->after('bank_reject_reason');
            }
            if (! Schema::hasColumn('goal_pms_items', 'bank_reject_attachment_name')) {
                $table->string('bank_reject_attachment_name', 255)->nullable()->after('bank_reject_attachment_path');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('goal_pms_items')) {
            return;
        }

        Schema::table('goal_pms_items', function (Blueprint $table) {
            if (Schema::hasColumn('goal_pms_items', 'bank_reply_uploaded_by')) {
                $table->dropConstrainedForeignId('bank_reply_uploaded_by');
            }
            foreach ([
                'bank_reply_path',
                'bank_reply_file_name',
                'bank_reply_message',
                'bank_reply_received_at',
                'bank_reply_data',
                'bank_reject_attachment_path',
                'bank_reject_attachment_name',
            ] as $col) {
                if (Schema::hasColumn('goal_pms_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
