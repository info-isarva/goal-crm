<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Setting Permission (Super Admin): which roles may NOT see each Settings hub item.
 * Shape: { "<setting_id>": [<role_id>, ...] }. Null / missing = visible to every role.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'settings_hidden_roles')) {
                $table->json('settings_hidden_roles')->nullable()->after('goal_commercial_rates');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'settings_hidden_roles')) {
                $table->dropColumn('settings_hidden_roles');
            }
        });
    }
};
