<?php

namespace App\Http\Middleware;

use App\Services\SettingGrant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces the Super Admin "Setting Permission" grid on settings pages.
 * Granted role: the setting's permissions are added for this request only.
 * Blocked role: 403. Not configured / Super Admin: untouched (built-in rules apply).
 */
class ApplySettingPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $settingId = $user ? SettingGrant::settingForRoute($request->route()?->getName()) : null;

        if ($settingId !== null) {
            $decision = SettingGrant::decisionFor($user, $settingId);
            if ($decision === false) {
                abort(403, 'This setting is not available for your role.');
            }
            if ($decision === true) {
                $request->attributes->set(SettingGrant::REQUEST_ATTRIBUTE, $settingId);
                $user->grantRequestGuards(SettingGrant::guards()[$settingId] ?? []);
            }
        }

        return $next($request);
    }
}
