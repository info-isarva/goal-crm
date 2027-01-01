<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'report_role_access')) {
            Schema::table('companies', function (Blueprint $table) {
                // Report Permission grid: MIS report key => role ids allowed. Null = built-in rules.
                $table->json('report_role_access')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'report_role_access')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('report_role_access');
            });
        }
    }
};
