<?php

namespace App\Http\Controllers;

use App\Models\TaxRate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaxRateController extends Controller
{
    public function index()
    {
        $this->authorizeTax('manage_crm_tax_guard');

        $taxRates = TaxRate::query()
            ->orderBy('name')
            ->limit(500)
            ->get();

        $kpis = [
            'total' => TaxRate::query()->count(),
            'percentage' => TaxRate::query()->where('type', 'percentage')->count(),
            'fixed' => TaxRate::query()->where('type', 'fixed')->count(),
        ];

        return view('tax_rates.index', compact('taxRates', 'kpis'));
    }

    public function store(Request $request)
    {
        $this->authorizeTax('create_crm_tax_guard');

        $validated = $this->validatedPayload($request);
        $validated['created_by'] = auth()->id();
        $validated['created_at'] = now();
        TaxRate::create($validated);

        return redirect()->route('tax_rates.index')->with('success', 'Tax rate created successfully!');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeTax('edit_crm_tax_guard');

        $taxRate = TaxRate::findOrFail($id);
        $validated = $this->validatedPayload($request, $taxRate->id);
        $validated['updated_by'] = auth()->id();
        $validated['updated_at'] = now();
        $taxRate->update($validated);

        return redirect()->route('tax_rates.index')->with('success', 'Tax rate updated successfully!');
    }

    public function destroy($id)
    {
        $this->authorizeTax('delete_crm_tax_guard');

        $taxRate = TaxRate::findOrFail($id);
        $taxRate->delete();

        return redirect()->route('tax_rates.index')->with('success', 'Tax rate deleted successfully!');
    }

    protected function validatedPayload(Request $request, $ignoreId = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tax_rates', 'name')->ignore($ignoreId),
            ],
            'rate' => 'required|numeric|between:0,100',
            'type' => 'required|in:percentage,fixed',
            'country' => 'nullable|string|max:100',
        ], [
            'rate.between' => 'Rate must be a number between 0 and 100.',
            'name.unique' => 'This tax name already exists.',
        ]);
    }

    public function create()
    {
        return redirect()->route('tax_rates.index');
    }

    public function edit($id)
    {
        return redirect()->route('tax_rates.index');
    }

    protected function authorizeTax(string $permission): void
    {
        $user = auth()->user();
        if ((int) ($user->crm_role_type ?? -1) === 0) {
            return;
        }
        if ($user->hasCrmPermission($permission) || $user->hasCrmPermission('manage_crm_tax_guard')) {
            return;
        }
        abort(403, 'Unauthorized action.');
    }
}
