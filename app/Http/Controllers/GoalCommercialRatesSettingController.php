<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\Goal\GoalCommercialRates;
use Illuminate\Http\Request;

class GoalCommercialRatesSettingController extends Controller
{
    protected function ensureSuperAdmin(): void
    {
        if ((int) (auth()->user()->crm_role_type ?? -1) !== 0 && ! \App\Services\SettingGrant::grantedNow('goal_commercial_rates')) {
            abort(403, 'Only Super Admin can manage commercial rate settings.');
        }
    }

    public function edit()
    {
        $this->ensureSuperAdmin();

        $company = Company::query()->first() ?? new Company();
        $rates = GoalCommercialRates::map($company);

        return view('settings.goal_commercial_rates', [
            'company' => $company,
            'rates' => $rates,
            'configPayin' => round(((float) config('goal.revenue_rate', 0.0035)) * 100, 4),
            'configPayout' => round(((float) config('goal.payout_rate', 0.00875)) * 100, 4),
        ]);
    }

    public function update(Request $request)
    {
        $this->ensureSuperAdmin();

        $data = $request->validate([
            'payin_pct' => 'required|numeric|min:0|max:100',
            'payout_pct' => 'required|numeric|min:0|max:100',
        ], [
            'payin_pct.required' => 'Payin % is required.',
            'payout_pct.required' => 'Payout % is required.',
        ]);

        $normalized = GoalCommercialRates::normalizeFromRequest($data);

        $company = Company::query()->first();
        if (! $company) {
            $company = new Company();
            $company->name = config('app.name', 'CRM');
        }

        $company->goal_commercial_rates = $normalized;
        $company->save();

        return redirect()
            ->route('goal_commercial_rates.settings.edit')
            ->with('success', 'Commercial rates saved. New disbursement defaults will use these values.');
    }
}
