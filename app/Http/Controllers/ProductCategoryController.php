<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Models\ProductCategoryType;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ProductCategoryController extends Controller
{
    /**
     * Active types from product_category_types (plus current value when editing legacy rows).
     */
    protected function typeOptions(?string $includeType = null): Collection
    {
        $types = ProductCategoryType::query()
            ->active()
            ->ordered()
            ->pluck('name')
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->values();

        if ($includeType !== null && $includeType !== '' && !$types->contains($includeType)) {
            $types->push($includeType);
        }

        return $types;
    }

    public function index(Request $request)
    {
        return redirect()->route('products.index');
    }

    public function create()
    {
        return redirect()->route('products.index');
    }

    public function store(Request $request)
    {
        return redirect()->route('products.index');
    }

    public function edit($id)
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

    protected function validatedPayload(Request $request, ?string $includeType = null): array
    {
        $allowedTypes = $this->typeOptions($includeType)->all();

        return $request->validate([
            'category_name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'type' => ['nullable', 'string', 'max:50', Rule::in($allowedTypes)],
            'status' => 'nullable|boolean',
        ], [
            'type.in' => 'Please select a valid type.',
        ]);
    }

    protected function authorizeCategory(string $permission): void
    {
        $user = auth()->user();
        if ((int) ($user->crm_role_type ?? -1) === 0) {
            return;
        }
        if ($user->hasCrmPermission($permission) || $user->hasCrmPermission('manage_crm_product_category_guard')) {
            return;
        }
        abort(403, 'Unauthorized action.');
    }
}
