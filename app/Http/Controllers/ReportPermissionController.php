<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\Goal\GoalMisReportService;
use Illuminate\Http\Request;

/**
 * Report Permission (Super Admin only): the grid decides which roles can see and open each MIS report.
 * Ticked = the report card shows and the report opens for that role. A role with no ticks loses
 * MIS Reports entirely. Super Admin always has every report. Until saved, built-in rules apply.
 * See GoalMisReportService::catalogForUser() / canUseMis().
 */
class ReportPermissionController extends Controller
{
    protected const GROUP_LABELS = [
        'operational' => 'Operational',
        'financial' => 'Financial',
        'performance' => 'Performance',
    ];

    protected const GROUP_ICONS = [
        'operational' => ['bi-kanban', '#2563eb'],
        'financial' => ['bi-cash-stack', '#059669'],
        'performance' => ['bi-graph-up-arrow', '#7c3aed'],
    ];

    protected function ensureSuperAdmin(): void
    {
        if (! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Only Super Admin can manage report permissions.');
        }
    }

    protected function configurableRoles()
    {
        return Role::query()->where('id', '!=', 0)->orderBy('id')->get(['id', 'name']);
    }

    /** @return array<int, array{id:string,name:string,description:string,category:string,icon:string,icon_color:string}> */
    protected function catalog(): array
    {
        $out = [];
        foreach (GoalMisReportService::REPORTS as $key => [$title, $group, $description]) {
            [$icon, $color] = self::GROUP_ICONS[$group] ?? ['bi-file-earmark-bar-graph', '#475569'];
            $out[] = [
                'id' => (string) $key,
                'name' => (string) $title,
                'description' => (string) $description,
                'category' => self::GROUP_LABELS[$group] ?? ucfirst((string) $group),
                'icon' => $icon,
                'icon_color' => $color,
            ];
        }

        return $out;
    }

    /**
     * Report key => role ids that can open it today under the built-in rules
     * (a role counts when any of its users can). Used as the grid's starting ticks.
     */
    protected function builtInRoleAccess($roles): array
    {
        $svc = app(GoalMisReportService::class);
        $out = [];
        foreach ($roles as $role) {
            $users = User::query()->where('crm_role_type', $role->id)->get();
            if ($users->isEmpty()) {
                $users = collect([new User(['crm_role_type' => $role->id])]);
            }
            foreach (array_keys(GoalMisReportService::REPORTS) as $key) {
                if ($users->contains(fn ($u) => $svc->builtInCanUseMis($u) && array_key_exists($key, $svc->builtInCatalog($u)))) {
                    $out[$key][] = (int) $role->id;
                }
            }
        }

        return $out;
    }

    public function edit()
    {
        $this->ensureSuperAdmin();

        $catalog = collect($this->catalog());
        $roles = $this->configurableRoles();
        $saved = Company::current()->reportRoleAccess();

        $builtIn = $this->builtInRoleAccess($roles);
        $allowed = [];
        foreach ($catalog as $item) {
            $allowed[$item['id']] = $saved !== null && array_key_exists($item['id'], $saved)
                ? $saved[$item['id']]
                : ($builtIn[$item['id']] ?? []);
        }
        $unsaved = $catalog->pluck('id')->reject(fn ($id) => $saved !== null && array_key_exists($id, $saved))->count();

        return view('settings.report_permission', [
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

        // Every report is stored explicitly, so the grid becomes the rule for all of them.
        $map = [];
        foreach (array_keys(GoalMisReportService::REPORTS) as $key) {
            $ticked = array_map('intval', (array) ($input[$key] ?? []));
            $map[$key] = array_values(array_intersect($roleIds, $ticked));
        }

        $company = Company::query()->first();
        if (! $company) {
            $company = new Company();
            $company->name = config('app.name', 'CRM');
        }
        $company->report_role_access = $map;
        $company->save();

        return redirect()
            ->route('report_permission.edit')
            ->with('success', 'Report permissions saved. Ticked roles can now see and open those reports.');
    }
}
