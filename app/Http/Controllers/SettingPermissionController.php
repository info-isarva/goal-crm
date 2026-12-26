<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Role;
use Illuminate\Http\Request;

/**
 * Setting Permission (Super Admin only): the grid decides which roles can use each Settings item.
 * Ticked = the card shows AND its pages open for that role (overrides the built-in rule).
 * Unticked = hidden and blocked. Super Admin always has every setting.
 * See App\Services\SettingGrant and the ApplySettingPermission middleware.
 */
class SettingPermissionController extends Controller
{
    protected function ensureSuperAdmin(): void
    {
        if (! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Only Super Admin can manage setting permissions.');
        }
    }

    /** Roles that can be configured (Super Admin always sees everything). */
    protected function configurableRoles()
    {
        return Role::query()->where('id', '!=', 0)->orderBy('id')->get(['id', 'name']);
    }

    public function edit()
    {
        $this->ensureSuperAdmin();

        $catalog = collect(SettingsController::permissionCatalog());
        $roles = $this->configurableRoles();
        $saved = Company::current()->settingsRoleAccess();

        // Settings never saved in the grid start from what each role can use today.
        $builtIn = SettingsController::builtInRoleAccess($roles);
        $allowed = [];
        foreach ($catalog as $item) {
            $allowed[$item['id']] = $saved[$item['id']] ?? ($builtIn[$item['id']] ?? []);
        }
        $unsaved = $catalog->pluck('id')->reject(fn ($id) => array_key_exists($id, $saved))->count();

        return view('settings.setting_permission', [
            'groups' => $catalog->groupBy('category'),
            'roles' => $roles,
            'allowed' => $allowed,
            'unsavedCount' => $unsaved,
        ]);
    }

    public function update(Request $request)
    {
        $this->ensureSuperAdmin();

        $request->validate([
            'allowed' => 'nullable|array',
            'allowed.*' => 'array',
            'allowed.*.*' => 'integer',
        ]);

        $roleIds = $this->configurableRoles()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $input = (array) $request->input('allowed', []);

        // Every setting is stored explicitly, so the grid becomes the rule for all of them.
        $map = [];
        foreach (array_column(SettingsController::permissionCatalog(), 'id') as $settingId) {
            $ticked = array_map('intval', (array) ($input[$settingId] ?? []));
            $map[$settingId] = array_values(array_intersect($roleIds, $ticked));
        }

        $company = Company::query()->first();
        if (! $company) {
            $company = new Company();
            $company->name = config('app.name', 'CRM');
        }
        $company->settings_role_access = $map;
        $company->save();

        return redirect()
            ->route('settings_permission.edit')
            ->with('success', 'Setting permissions saved. Ticked roles can now see and open those settings.');
    }
}
