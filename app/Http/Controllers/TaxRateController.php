<?php

namespace App\Http\Controllers;

use App\Models\TaxRate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaxRateController extends Controller
{
    public function index()
    {
        return redirect()->route('products.index');
    }

    public function store(Request $request)
    {
        return redirect()->route('products.index');
    }

    public function update(Request $request, $id)
    {
        return redirect()->route('products.index');
    }

    public function destroy($id)
    {
        return redirect()->route('products.index');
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
        return redirect()->route('products.index');
    }

    public function edit($id)
    {
        return redirect()->route('products.index');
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
