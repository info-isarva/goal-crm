<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Setting Permission (Super Admin grid): which roles may use each Settings hub item.
 *
 * Once Super Admin saves the grid for a setting, the grid is the rule for that setting:
 *  - ticked role   → card shows and the setting's pages open (its permissions are granted
 *                    for that request only, see ApplySettingPermission middleware);
 *  - unticked role → card hidden and the setting's pages return 403.
 * A setting never saved in the grid keeps its built-in access rule.
 * Super Admin is never affected.
 */
class SettingGrant
{
    /** Request attribute holding the setting id granted by the grid for this request. */
    public const REQUEST_ATTRIBUTE = 'setting_grant';

    /**
     * Route-name patterns per setting (Str::is wildcards).
     *
     * @return array<string, array<int, string>>
     */
    public static function routes(): array
    {
        return [
            'personal_settings' => ['profile.edit', 'profile.update', 'profile.2fa.update'],
            'change_password' => ['password.edit', 'password.update'],
            'company_settings' => ['company.edit', 'company.update'],
            'close_financial_year' => ['company.close_financial_year', 'company.close_year.*'],
            'user_settings' => ['users.*'],
            'access_control' => ['access.settings.*'],
            'weekly_target_alert' => ['weekly_target_alert.settings.*'],
            'goal_case_required_fields' => ['goal_case_required_fields.settings.*'],
            'goal_commercial_rates' => ['goal_commercial_rates.settings.*'],
            'data_export' => ['data_export.*'],
            'roles' => ['roles.*'],
            'permissions' => ['permissions.*', 'parent-permissions.*'],
            'whatsapp_settings' => ['whatsapp.settings.*'],
            'email_settings' => ['email.settings.*'],
            'email_compose_settings' => ['email.compose.settings.*'],
            'web_forms' => ['web_forms.*'],
            'social_ads' => ['social_ads.*'],
            'gmail_settings' => ['gmail.settings.*'],
            'quotation_terms_settings' => ['quotation.settings.*'],
            'quotation_email_templates' => ['quotation_email_templates.*'],
            'quotation_templates' => ['quotation_templates.*'],
            'tax_rates' => ['tax_rates.*'],
            'product_categories' => ['product_categories.*'],
            'product_category_types' => ['product_category_types.*'],
            'main_categories' => ['main_categories.*'],
            'lead_sources' => ['lead_sources.*'],
            'outreach_types' => ['outreach_types.*'],
            'backup_data' => ['backup'],
            'audit_logs' => ['activity-logs.*'],
            'email_send_logs' => ['quotations.email_send_logs'],
            'whatsapp_send_logs' => ['quotations.whatsapp_send_logs'],
        ];
    }

    /**
     * Routes never controlled by the grid: called by external services or logged-out users.
     *
     * @return array<int, string>
     */
    public static function excludedRoutes(): array
    {
        return [
            'social_ads.webhook.*',
            'social_ads.meta.callback',
            'social_ads.linkedin.callback',
        ];
    }

    /**
     * Permissions a granted role receives while on that setting's pages (request-scoped).
     *
     * @return array<string, array<int, string>>
     */
    public static function guards(): array
    {
        $crud = fn (string $name) => [
            "manage_crm_{$name}_guard", "create_crm_{$name}_guard",
            "edit_crm_{$name}_guard", "delete_crm_{$name}_guard", "view_crm_{$name}_guard",
        ];

        return [
            'close_financial_year' => ['crm_close_financial_year_guard'],
            'user_settings' => $crud('user'),
            'roles' => $crud('role'),
            'permissions' => $crud('permission'),
            'web_forms' => $crud('web_forms'),
            'social_ads' => $crud('social_ads'),
            'gmail_settings' => ['send_email_crm_quotations_guard'],
            'quotation_terms_settings' => ['manage_crm_quotation_terms_guard'],
            'quotation_email_templates' => ['manage_crm_quotation_email_templates_guard'],
            'quotation_templates' => array_merge(
                \App\Http\Controllers\QuotationTemplateController::accessGuards(),
                ['create_crm_quotations_guard', 'edit_crm_quotations_guard', 'view_crm_quotations_guard']
            ),
            'tax_rates' => $crud('tax'),
            'product_categories' => $crud('product_category'),
            'product_category_types' => $crud('product_category'),
            'main_categories' => $crud('main_category'),
            'lead_sources' => $crud('lead_source'),
            'outreach_types' => $crud('outreach_type'),
            'backup_data' => ['crm_backup_guard'],
            'audit_logs' => ['view_crm_activity_log_guard'],
            'email_send_logs' => ['manage_crm_quotations_guard'],
            'whatsapp_send_logs' => ['manage_crm_quotations_guard'],
        ];
    }

    /** Setting id that owns a route, or null when the route is not a settings page. */
    public static function settingForRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }
        foreach (self::excludedRoutes() as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return null;
            }
        }
        foreach (self::routes() as $settingId => $patterns) {
            foreach ($patterns as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    return $settingId;
                }
            }
        }

        return null;
    }

    /**
     * Role ids allowed by the grid for a setting; null when the grid was never saved for it.
     *
     * @return array<int, int>|null
     */
    public static function configuredRoles(string $settingId): ?array
    {
        $map = Company::current()->settingsRoleAccess();

        return array_key_exists($settingId, $map) ? $map[$settingId] : null;
    }

    /**
     * Grid decision for a user: true = granted, false = blocked, null = not configured (built-in rule).
     * Super Admin always returns null so the built-in (full) access applies.
     */
    public static function decisionFor(User $user, string $settingId): ?bool
    {
        if ($user->isSuperAdmin()) {
            return null;
        }
        $roles = self::configuredRoles($settingId);
        if ($roles === null) {
            return null;
        }

        return in_array((int) ($user->crm_role_type ?? -1), $roles, true);
    }

    /** True when the grid granted this setting to the current user for the current request. */
    public static function grantedNow(string $settingId): bool
    {
        return request()->attributes->get(self::REQUEST_ATTRIBUTE) === $settingId;
    }
}
