<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goal_loan_cases', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_loan_cases', 'banking_editors')) {
                $table->json('banking_editors')->nullable()->after('branch_mis');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goal_loan_cases', function (Blueprint $table) {
            if (Schema::hasColumn('goal_loan_cases', 'banking_editors')) {
                $table->dropColumn('banking_editors');
            }
        });
    }
};
