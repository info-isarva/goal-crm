<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * VRM default package: calling + lead register only.
 * Standalone Create Lead stays available as create_lead_guard / channel_lead_guard
 * for admins to grant per user when needed.
 */
return new class extends Migration
{
    private array $guardsToRemove = [
        'create_lead_guard',
        'channel_lead_guard',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permIds = DB::table('permissions')
            ->whereIn('guard_name', $this->guardsToRemove)
            ->pluck('id', 'guard_name');

        if ($permIds->isEmpty()) {
            return;
        }

        // Detach from VRM role (crm_role_type 9) if roles table links by type/name.
        if (Schema::hasTable('role_has_permission') && Schema::hasTable('roles')) {
            $vrmRoleIds = DB::table('roles')
                ->where(function ($q) {
                    $q->where('name', 'VRM')
                        ->orWhere('name', 'like', 'VRM%');
                })
                ->when(Schema::hasColumn('roles', 'crm_role_type'), function ($q) {
                    $q->orWhere('crm_role_type', 9);
                })
                ->pluck('id');

            if ($vrmRoleIds->isNotEmpty()) {
                DB::table('role_has_permission')
                    ->whereIn('role_id', $vrmRoleIds)
                    ->whereIn('permission_id', $permIds->values())
                    ->delete();
            }
        }

        // Sync users.crm_page_right for VRM users (runtime checks use this JSON).
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'crm_page_right')) {
            $users = DB::table('users')
                ->where(function ($q) {
                    $q->where('crm_role_type', 9)
                        ->orWhere('job_role', 'vrm');
                })
                ->select(['id', 'crm_page_right'])
                ->get();

            foreach ($users as $user) {
                $rights = json_decode($user->crm_page_right ?? '[]', true);
                if (! is_array($rights) || $rights === []) {
                    continue;
                }

                $filtered = array_values(array_filter(
                    $rights,
                    fn ($g) => ! in_array($g, $this->guardsToRemove, true)
                ));

                if ($filtered === $rights) {
                    continue;
                }

                DB::table('users')->where('id', $user->id)->update([
                    'crm_page_right' => json_encode($filtered),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty — re-grant create_lead_guard / channel_lead_guard per user if needed.
    }
};
