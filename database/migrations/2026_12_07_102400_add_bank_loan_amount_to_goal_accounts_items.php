<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goal_accounts_items', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_accounts_items', 'bank_loan_amount')) {
                $table->decimal('bank_loan_amount', 15, 2)->nullable()->after('bank_invoice_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goal_accounts_items', function (Blueprint $table) {
            if (Schema::hasColumn('goal_accounts_items', 'bank_loan_amount')) {
                $table->dropColumn('bank_loan_amount');
            }
        });
    }
};
