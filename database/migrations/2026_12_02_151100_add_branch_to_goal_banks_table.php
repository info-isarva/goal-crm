<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goal_banks', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_banks', 'branch')) {
                $table->string('branch', 150)->nullable()->after('code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goal_banks', function (Blueprint $table) {
            if (Schema::hasColumn('goal_banks', 'branch')) {
                $table->dropColumn('branch');
            }
        });
    }
};
