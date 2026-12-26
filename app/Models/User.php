<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected static function booted(): void
    {
        // Any password change logs the user out on other devices/sessions.
        static::updated(function (User $user) {
            if (! $user->wasChanged('password')) {
                return;
            }

            $exceptSessionId = null;
            try {
                if (auth()->check() && (int) auth()->id() === (int) $user->id) {
                    $exceptSessionId = session()->getId();
                }
            } catch (\Throwable) {
                // No HTTP session (CLI / queue).
            }

            $user->invalidateOtherSessions($exceptSessionId);
        });
    }

    /**
     * Drop other browser sessions (and API tokens) so the user must log in again.
     * Keeps the current session when $exceptSessionId is provided (self password change).
     */
    public function invalidateOtherSessions(?string $exceptSessionId = null): void
    {
        $this->forceFill([
            'remember_token' => Str::random(60),
        ])->saveQuietly();

        $table = config('session.table', 'sessions');
        if (Schema::hasTable($table)) {
            $query = DB::table($table)->where('user_id', $this->id);
            if ($exceptSessionId) {
                $query->where('id', '!=', $exceptSessionId);
            }
            $query->delete();
        }

        if (method_exists($this, 'tokens')) {
            $this->tokens()->delete();
        }
    }

    public function userDetail()
    {
        return $this->hasOne(UserDetail::class, 'user_id');
    }

    public function orgUnit()
    {
        return $this->belongsTo(GoalOrgUnit::class, 'goal_org_unit_id');
    }

    public function crmRole()
    {
        return $this->belongsTo(Role::class, 'crm_role_type');
    }

    public function goalCrmRoleLabel(): string
    {
        if ($this->isSuperAdmin()) {
            return 'Super Admin';
        }

        return optional($this->crmRole)->name ?: 'Staff';
    }

    public function manager()
    {
        return $this->belongsTo(self::class, 'reports_to_user_id');
    }

    public function directReports()
    {
        return $this->hasMany(self::class, 'reports_to_user_id');
    }

    /**
     * Org unit IDs this user may see (own unit + descendants for managers).
     */
    public function goalScopedOrgUnitIds(): array
    {
        if ($this->isSuperAdmin() || in_array((int) ($this->crm_role_type ?? -1), [1, 4, 5], true)) {
            return GoalOrgUnit::query()->pluck('id')->all();
        }

        if (!$this->goal_org_unit_id) {
            return [];
        }

        $unit = $this->orgUnit;
        if (!$unit) {
            return [(int) $this->goal_org_unit_id];
        }

        // RD / Cluster Head / BM (and anyone assigned to a region/cluster unit, e.g. PMS) see subtree.
        // Branch-assigned staff see own branch only.
        if (in_array($unit->type, [GoalOrgUnit::TYPE_REGION, GoalOrgUnit::TYPE_CLUSTER], true)
            || in_array($this->job_role, ['rd', 'cluster', 'bm'], true)
            || in_array((int) $this->crm_role_type, [6, 7, 8], true)
        ) {
            return $unit->descendantIds();
        }

        return [(int) $this->goal_org_unit_id];
    }

    /**
     * User IDs whose VRM call logs this actor may view (self + reporting tree + org team).
     * Super Admin / Admin / MD / CEO: all non–Super Admin users.
     * VRM / sales staff: self only (unless they have direct reports).
     *
     * @return list<int>
     */
    public function goalTeamUserIds(): array
    {
        $selfId = (int) $this->id;
        $role = (int) ($this->crm_role_type ?? -1);

        if ($this->isSuperAdmin() || in_array($role, [1, 4, 5], true)) {
            $ids = User::query()
                ->where('crm_role_type', '!=', 0)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids[] = $selfId;

            return array_values(array_unique($ids));
        }

        $ids = [$selfId];
        $seen = [$selfId => true];
        $frontier = [$selfId];

        while ($frontier !== []) {
            $children = User::query()
                ->where(function ($q) use ($frontier) {
                    $q->whereIn('reports_to_user_id', $frontier)
                        ->orWhereIn('assign_manager', $frontier);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $frontier = [];
            foreach ($children as $childId) {
                if (isset($seen[$childId])) {
                    continue;
                }
                $seen[$childId] = true;
                $ids[] = $childId;
                $frontier[] = $childId;
            }
        }

        // Managers (RD / Cluster / BM): also include staff in their org subtree.
        if (in_array($role, [6, 7, 8], true)) {
            $orgIds = $this->goalScopedOrgUnitIds();
            if ($orgIds !== []) {
                // Field staff (VRM/JSM/SM/SSM) share one peer rank — multiples per branch/BM.
                $rankMap = [
                    4 => 10, 5 => 20, 6 => 30, 7 => 40, 8 => 50,
                    9 => 60, 10 => 60, 11 => 60, 12 => 60, 13 => 80, 14 => 80,
                ];
                $actorRank = $rankMap[$role] ?? 999;
                $orgUsers = User::query()
                    ->whereIn('goal_org_unit_id', $orgIds)
                    ->where('crm_role_type', '!=', 0)
                    ->get(['id', 'crm_role_type']);

                foreach ($orgUsers as $orgUser) {
                    $r = $rankMap[(int) $orgUser->crm_role_type] ?? 999;
                    if ($r > $actorRank) {
                        $ids[] = (int) $orgUser->id;
                    }
                }
            }
        }

        return array_values(array_unique($ids));
    }

    public function canViewGoalUserCallLogs(int $userId): bool
    {
        return in_array($userId, $this->goalTeamUserIds(), true);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'address',
        'mobile',
        'city',
        'state',
        'country',
        '2fa_enabled',
        'sales_target',
        'crm_page_right',
        'crm_role_type',
        'goal_org_unit_id',
        'reports_to_user_id',
        'job_role',
        'google_id',
        'google_token',
        'google_refresh_token',
        'avatar',
        'email_compose_font_family',
        'email_compose_font_size',
        'email_signature_name',
        'email_signature_html',
        'compliance_consent_agreed',
        'compliance_consent_agreed_at',
        'fcm_token',
        'device_platform'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_token',
        'google_refresh_token',
        'fcm_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'compliance_consent_agreed' => 'boolean',
            'compliance_consent_agreed_at' => 'datetime',
        ];
    }


    /**
     * Goal ↔ classic CRM guard equivalents.
     * Goal seeds manage_users_guard / manage_roles_guard, while Users / Roles /
     * Audit controllers still check manage_crm_* / view_crm_activity_log_guard.
     * Directed: key = guard being checked, values = other rights that also grant it.
     *
     * @return list<string>
     */
    public static function crmPermissionEquivalents(string $permission): array
    {
        static $map = [
            // Users
            'manage_crm_user_guard' => ['manage_users_guard'],
            'view_crm_user_guard' => ['manage_users_guard'],
            'create_crm_user_guard' => ['manage_users_guard'],
            'edit_crm_user_guard' => ['manage_users_guard'],
            'manage_users_guard' => ['manage_crm_user_guard'],
            // Roles
            'manage_crm_role_guard' => ['manage_roles_guard'],
            'create_crm_role_guard' => ['manage_roles_guard'],
            'edit_crm_role_guard' => ['manage_roles_guard'],
            'manage_roles_guard' => ['manage_crm_role_guard'],
            // Permissions catalog
            'manage_crm_permission_guard' => ['manage_permissions_guard'],
            'create_crm_permission_guard' => ['manage_permissions_guard'],
            'edit_crm_permission_guard' => ['manage_permissions_guard'],
            'manage_permissions_guard' => ['manage_crm_permission_guard'],
            // Audit logs — Goal managers with user/role admin may open audit
            'view_crm_activity_log_guard' => ['manage_users_guard', 'manage_roles_guard', 'view_audit_logs_guard'],
            'view_audit_logs_guard' => ['view_crm_activity_log_guard', 'manage_users_guard', 'manage_roles_guard'],
            // Company / Branches
            'manage_crm_organization_guard' => ['manage_company_guard'],
            'view_crm_organization_guard' => ['manage_company_guard'],
            'manage_company_guard' => ['manage_crm_organization_guard', 'view_crm_organization_guard'],
            // Case ops hubs (legacy edit_case_workspace still grants sub-modules)
            'customer_visits_guard' => ['edit_case_workspace_guard'],
            'case_documents_guard' => ['edit_case_workspace_guard'],
            // Banking hub / edits — not implied by general workspace edit
            'bank_processing_guard' => ['edit_case_banking_guard', 'sanction_disbursement_guard'],
            'sanction_disbursement_guard' => ['edit_case_banking_guard', 'record_disbursement_guard'],
            // Assign to SM role for permanent Banking Add/Edit (option A)
            'edit_case_banking_guard' => ['bank_processing_guard', 'sanction_disbursement_guard'],
            // Product catalog masters (Goal Masters / Settings Data & Catalog)
            'manage_crm_product_category_guard' => ['manage_products_guard', 'manage_crm_product_guard'],
            'create_crm_product_category_guard' => ['manage_crm_product_category_guard', 'manage_products_guard', 'manage_crm_product_guard'],
            'edit_crm_product_category_guard' => ['manage_crm_product_category_guard', 'manage_products_guard', 'manage_crm_product_guard'],
            'delete_crm_product_category_guard' => ['manage_crm_product_category_guard', 'manage_products_guard', 'manage_crm_product_guard'],
            'manage_crm_tax_guard' => ['manage_products_guard', 'manage_crm_product_guard'],
            'create_crm_tax_guard' => ['manage_crm_tax_guard', 'manage_products_guard', 'manage_crm_product_guard'],
            'edit_crm_tax_guard' => ['manage_crm_tax_guard', 'manage_products_guard', 'manage_crm_product_guard'],
            'delete_crm_tax_guard' => ['manage_crm_tax_guard', 'manage_products_guard', 'manage_crm_product_guard'],
            // Dashboard
            'goal_analytics_guard' => ['view_targets_guard', 'branch_mis_guard', 'revenue_ledger_guard'],
            'mis_reports_guard' => ['view_targets_guard', 'branch_mis_guard', 'revenue_ledger_guard'],
            'scheduled_reports_guard' => ['view_targets_guard', 'branch_mis_guard', 'revenue_ledger_guard'],
        ];

        return $map[$permission] ?? [];
    }

    /**
     * Check if user has a specific CRM permission.
     */
    /**
     * Guards granted by the Super Admin Setting Permission grid for this request only.
     * Never persisted — set by ApplySettingPermission on the granted setting's routes.
     *
     * @var array<int, string>
     */
    protected array $requestGrantedGuards = [];

    /** @param array<int, string> $guards */
    public function grantRequestGuards(array $guards): void
    {
        $this->requestGrantedGuards = array_values(array_unique(array_merge($this->requestGrantedGuards, $guards)));
    }

    public function hasCrmPermission($permission)
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $permission = (string) $permission;

        if (Permission::isWebFormsGuard($permission) && !Company::current()->isWebFormsEnabled()) {
            return false;
        }

        if (Permission::isSocialAdsGuard($permission) && !Company::current()->isSocialAdsEnabled()) {
            return false;
        }

        // Setting Permission grid: guards granted for the current settings page request only.
        if (in_array($permission, $this->requestGrantedGuards, true)) {
            return true;
        }

        $rights = json_decode($this->crm_page_right ?? '[]', true);
        if (!is_array($rights)) {
            return false;
        }
        if (in_array('all', $rights, true)) {
            return true;
        }

        $candidates = array_merge([$permission], self::crmPermissionEquivalents($permission));
        foreach ($candidates as $guard) {
            if (in_array($guard, $rights, true)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return (int) ($this->crm_role_type ?? -1) === 0;
    }

    /**
     * Count non-super-admin users for Access Control user limit checks.
     */
    public static function countNonSuperAdmins(): int
    {
        return static::whereNotIn('crm_role_type', [0, '0'])->count();
    }

    /**
     * Quotation / CRM email send: Super Admin always; others need Access Control flag + permission.
     */
    public function canSendQuotationEmail(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (!Company::current()->isEmailSendEnabled()) {
            return false;
        }

        return $this->hasCrmPermission('send_email_crm_quotations_guard');
    }

    /**
     * Quotation WhatsApp send: Super Admin always; others need Access Control flag + permission.
     */
    public function canSendQuotationWhatsApp(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (!Company::current()->isWhatsappSendEnabled()) {
            return false;
        }

        return $this->hasCrmPermission('send_whatsapp_crm_quotations_guard');
    }

    //user name accessor to return name in capitalized format
    public function getUserName()
    {        
        return ucwords($this->name);
    }
}
