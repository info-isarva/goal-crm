<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'goal_commercial_rates')) {
                $table->json('goal_commercial_rates')->nullable()->after('goal_case_required_fields');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'goal_commercial_rates')) {
                $table->dropColumn('goal_commercial_rates');
            }
        });
    }
};
