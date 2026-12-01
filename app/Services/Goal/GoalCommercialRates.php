<?php

namespace App\Services\Goal;

use App\Models\Company;

class GoalCommercialRates
{
    /**
     * Default payin % (percent points), e.g. 0.35 for 0.35%.
     */
    public static function payinPct(?Company $company = null): float
    {
        $company = $company ?? Company::current();
        $stored = self::stored($company);

        if (isset($stored['payin_pct']) && is_numeric($stored['payin_pct'])) {
            return round((float) $stored['payin_pct'], 4);
        }

        return round(((float) config('goal.revenue_rate', 0.0035)) * 100, 4);
    }

    /**
     * Default payout % (percent points), e.g. 0.875 for 0.875%.
     */
    public static function payoutPct(?Company $company = null): float
    {
        $company = $company ?? Company::current();
        $stored = self::stored($company);

        if (isset($stored['payout_pct']) && is_numeric($stored['payout_pct'])) {
            return round((float) $stored['payout_pct'], 4);
        }

        return round(((float) config('goal.payout_rate', 0.00875)) * 100, 4);
    }

    /** Decimal rate for revenue (e.g. 0.0035). */
    public static function payinRate(?Company $company = null): float
    {
        return round(self::payinPct($company) / 100, 6);
    }

    /** Decimal rate for payout (e.g. 0.00875). */
    public static function payoutRate(?Company $company = null): float
    {
        return round(self::payoutPct($company) / 100, 6);
    }

    /**
     * @return array{payin_pct: float, payout_pct: float}
     */
    public static function map(?Company $company = null): array
    {
        return [
            'payin_pct' => self::payinPct($company),
            'payout_pct' => self::payoutPct($company),
        ];
    }

    /**
     * @param  array<string, mixed>  $incoming
     * @return array{payin_pct: float, payout_pct: float}
     */
    public static function normalizeFromRequest(array $incoming): array
    {
        $payin = isset($incoming['payin_pct']) ? (float) $incoming['payin_pct'] : self::payinPct();
        $payout = isset($incoming['payout_pct']) ? (float) $incoming['payout_pct'] : self::payoutPct();

        return [
            'payin_pct' => round(max(0, min(100, $payin)), 4),
            'payout_pct' => round(max(0, min(100, $payout)), 4),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function stored(?Company $company): array
    {
        if (! $company) {
            return [];
        }
        $rates = $company->goal_commercial_rates;

        return is_array($rates) ? $rates : [];
    }
}
