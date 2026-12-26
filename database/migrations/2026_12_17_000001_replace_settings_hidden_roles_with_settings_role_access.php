<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Setting Permission grid becomes the access rule (grant + block), not only a hide list.
 * settings_role_access shape: { "<setting_id>": [<role_id>, ...] } — a key present means the grid
 * decides that setting (empty list = no role); a missing key keeps the setting's built-in rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'settings_role_access')) {
                $table->json('settings_role_access')->nullable()->after('goal_commercial_rates');
            }
        });
        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'settings_hidden_roles')) {
                $table->dropColumn('settings_hidden_roles');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'settings_hidden_roles')) {
                $table->json('settings_hidden_roles')->nullable()->after('goal_commercial_rates');
            }
        });
        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'settings_role_access')) {
                $table->dropColumn('settings_role_access');
            }
        });
    }
};
