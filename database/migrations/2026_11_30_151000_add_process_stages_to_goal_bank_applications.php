<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goal_bank_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_bank_applications', 'process_stages')) {
                $table->json('process_stages')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goal_bank_applications', function (Blueprint $table) {
            if (Schema::hasColumn('goal_bank_applications', 'process_stages')) {
                $table->dropColumn('process_stages');
            }
        });
    }
};
