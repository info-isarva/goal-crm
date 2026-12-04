<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goal_vrm_call_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('goal_vrm_call_logs', 'email')) {
                $table->string('email', 150)->nullable()->after('mobile');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goal_vrm_call_logs', function (Blueprint $table) {
            if (Schema::hasColumn('goal_vrm_call_logs', 'email')) {
                $table->dropColumn('email');
            }
        });
    }
};
