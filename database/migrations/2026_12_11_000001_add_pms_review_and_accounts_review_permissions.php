<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('parent_permissions')) {
            return;
        }

        $parentId = DB::table('parent_permissions')
            ->where('name', 'Goal Allocation & Cases')
            ->value('id');

        if (! $parentId) {
            $parentId = DB::table('parent_permissions')->insertGetId([
                'name' => 'Goal Allocation & Cases',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $defs = [
            [
                'guard_name' => 'pms_review_guard',
                'name' => 'PMS Review',
                'description' => 'View PMS Review module under Loan Processing',
            ],
            [
                'guard_name' => 'accounts_review_guard',
                'name' => 'Accounts Review',
                'description' => 'View Accounts Review module under Loan Processing',
            ],
        ];

        $hasDeletedAt = Schema::hasColumn('permissions', 'deleted_at');
        $hasCrmPerm = Schema::hasColumn('permissions', 'crm_permission');
        $permIds = [];

        foreach ($defs as $def) {
            $existing = DB::table('permissions')
                ->where('guard_name', $def['guard_name'])
                ->first();

            $payload = [
                'parent_id' => $parentId,
                'name' => $def['name'],
                'guard_name' => $def['guard_name'],
                'description' => $def['description'],
                'updated_at' => now(),
            ];
            if ($hasCrmPerm) {
                $payload['crm_permission'] = 1;
            }
            if ($hasDeletedAt) {
                $payload['deleted_at'] = null;
            }

            if ($existing) {
                DB::table('permissions')->where('id', $existing->id)->update($payload);
                $permIds[] = (int) $existing->id;
            } else {
                $payload['created_at'] = now();
                $permIds[] = (int) DB::table('permissions')->insertGetId($payload);
            }
        }

        if (! Schema::hasTable('role_has_permission') || ! Schema::hasTable('roles')) {
            return;
        }

        // Attach to all roles that have view_loan_cases_guard (excluding PMS=13 and Accounts=14)
        // plus Super Admin / MD / CEO roles.
        $viewCasesPermId = DB::table('permissions')
            ->where('guard_name', 'view_loan_cases_guard')
            ->value('id');

        $roleIds = [];
        if ($viewCasesPermId) {
            $roleIds = DB::table('role_has_permission')
                ->where('permission_id', $viewCasesPermId)
                ->pluck('role_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $hasRoleType = Schema::hasColumn('roles', 'role_type');
        if ($hasRoleType) {
            $excludedRoleIds = DB::table('roles')
                ->whereIn('role_type', [13, 14])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $roleIds = array_values(array_diff($roleIds, $excludedRoleIds));

            $adminRoleIds = DB::table('roles')
                ->whereIn('role_type', [0, 4, 5])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $roleIds = array_values(array_unique(array_merge($roleIds, $adminRoleIds)));
        }

        foreach ($roleIds as $roleId) {
            foreach ($permIds as $permId) {
                $exists = DB::table('role_has_permission')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permId)
                    ->exists();
                if (! $exists) {
                    DB::table('role_has_permission')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }

        // Also sync users.crm_page_right JSON for existing users who have view_loan_cases_guard
        // (excluding PMS=13 and Accounts=14 roles) so permissions take effect immediately.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'crm_page_right')) {
            $newGuards = ['pms_review_guard', 'accounts_review_guard'];
            $hasUserRoleType = Schema::hasColumn('users', 'crm_role_type');

            $usersQuery = DB::table('users')->select(['id', 'crm_page_right']);
            if ($hasUserRoleType) {
                $usersQuery->whereNotIn('crm_role_type', [13, 14]);
            }

            foreach ($usersQuery->cursor() as $user) {
                $rights = json_decode($user->crm_page_right ?? '[]', true);
                if (! is_array($rights) || in_array('all', $rights, true)) {
                    continue;
                }
                if (! in_array('view_loan_cases_guard', $rights, true)) {
                    continue;
                }

                $updated = array_values(array_unique(array_merge($rights, $newGuards)));
                if (count($updated) !== count($rights)) {
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update(['crm_page_right' => json_encode($updated)]);
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permIds = DB::table('permissions')
            ->whereIn('guard_name', ['pms_review_guard', 'accounts_review_guard'])
            ->pluck('id')
            ->all();

        if ($permIds !== [] && Schema::hasTable('role_has_permission')) {
            DB::table('role_has_permission')->whereIn('permission_id', $permIds)->delete();
        }

        DB::table('permissions')
            ->whereIn('guard_name', ['pms_review_guard', 'accounts_review_guard'])
            ->delete();
    }
};
