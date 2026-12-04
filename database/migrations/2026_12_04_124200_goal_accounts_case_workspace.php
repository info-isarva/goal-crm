<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goal_accounts_items', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_accounts_items', 'bank_invoice_status')) {
                $table->string('bank_invoice_status', 40)->default('Pending')->after('status');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_status')) {
                $table->string('company_invoice_status', 40)->default('Draft')->after('bank_invoice_status');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'payin_status')) {
                $table->string('payin_status', 40)->default('Pending')->after('company_invoice_status');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'bank_invoice_number')) {
                $table->string('bank_invoice_number', 100)->nullable()->after('payin_status');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'bank_invoice_date')) {
                $table->date('bank_invoice_date')->nullable()->after('bank_invoice_number');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'bank_invoice_path')) {
                $table->string('bank_invoice_path', 500)->nullable()->after('bank_invoice_date');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'payin_pct_verified')) {
                $table->decimal('payin_pct_verified', 8, 4)->nullable()->after('bank_invoice_path');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'gst_pct')) {
                $table->decimal('gst_pct', 8, 4)->nullable()->after('payin_pct_verified');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'gst_amount')) {
                $table->decimal('gst_amount', 15, 2)->nullable()->after('gst_pct');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'invoice_taxable_amount')) {
                $table->decimal('invoice_taxable_amount', 15, 2)->nullable()->after('gst_amount');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'invoice_total_amount')) {
                $table->decimal('invoice_total_amount', 15, 2)->nullable()->after('invoice_taxable_amount');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'bank_invoice_verified_at')) {
                $table->timestamp('bank_invoice_verified_at')->nullable()->after('invoice_total_amount');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'bank_invoice_verified_by')) {
                $table->foreignId('bank_invoice_verified_by')->nullable()->after('bank_invoice_verified_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_number')) {
                $table->string('company_invoice_number', 100)->nullable()->after('bank_invoice_verified_by');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_date')) {
                $table->date('company_invoice_date')->nullable()->after('company_invoice_number');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_path')) {
                $table->string('company_invoice_path', 500)->nullable()->after('company_invoice_date');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_sent_at')) {
                $table->timestamp('company_invoice_sent_at')->nullable()->after('company_invoice_path');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_sent_by')) {
                $table->foreignId('company_invoice_sent_by')->nullable()->after('company_invoice_sent_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_to')) {
                $table->string('company_invoice_to', 255)->nullable()->after('company_invoice_sent_by');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'company_invoice_delivery_status')) {
                $table->string('company_invoice_delivery_status', 40)->nullable()->after('company_invoice_to');
            }
            if (! Schema::hasColumn('goal_accounts_items', 'workspace_meta')) {
                $table->json('workspace_meta')->nullable()->after('company_invoice_delivery_status');
            }
        });

        if (! Schema::hasTable('goal_accounts_payin_receipts')) {
            Schema::create('goal_accounts_payin_receipts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goal_accounts_item_id')->constrained('goal_accounts_items')->cascadeOnDelete();
                $table->decimal('amount', 15, 2);
                $table->date('received_on');
                $table->string('reference', 100)->nullable();
                $table->string('payment_mode', 60)->nullable();
                $table->string('document_path', 500)->nullable();
                $table->text('remarks')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['goal_accounts_item_id', 'received_on'], 'gap_payin_item_received_idx');
            });
        }

        Schema::table('goal_payout_receipts', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_payout_receipts', 'payment_mode')) {
                $table->string('payment_mode', 60)->nullable()->after('reference');
            }
            if (! Schema::hasColumn('goal_payout_receipts', 'document_path')) {
                $table->string('document_path', 500)->nullable()->after('payment_mode');
            }
            if (! Schema::hasColumn('goal_payout_receipts', 'remarks')) {
                $table->text('remarks')->nullable()->after('document_path');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goal_accounts_payin_receipts');

        Schema::table('goal_payout_receipts', function (Blueprint $table) {
            foreach (['remarks', 'document_path', 'payment_mode'] as $col) {
                if (Schema::hasColumn('goal_payout_receipts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('goal_accounts_items', function (Blueprint $table) {
            $cols = [
                'workspace_meta',
                'company_invoice_delivery_status',
                'company_invoice_to',
                'company_invoice_sent_by',
                'company_invoice_sent_at',
                'company_invoice_path',
                'company_invoice_date',
                'company_invoice_number',
                'bank_invoice_verified_by',
                'bank_invoice_verified_at',
                'invoice_total_amount',
                'invoice_taxable_amount',
                'gst_amount',
                'gst_pct',
                'payin_pct_verified',
                'bank_invoice_path',
                'bank_invoice_date',
                'bank_invoice_number',
                'payin_status',
                'company_invoice_status',
                'bank_invoice_status',
            ];
            foreach (['company_invoice_sent_by', 'bank_invoice_verified_by'] as $fk) {
                if (Schema::hasColumn('goal_accounts_items', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach ($cols as $col) {
                if (in_array($col, ['company_invoice_sent_by', 'bank_invoice_verified_by'], true)) {
                    continue;
                }
                if (Schema::hasColumn('goal_accounts_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
