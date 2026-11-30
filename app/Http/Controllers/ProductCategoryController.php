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
        $this->authorizeCategory('manage_crm_product_category_guard');

        $categories = ProductCategory::query()
            ->orderBy('category_name')
            ->limit(500)
            ->get();
        $types = $this->typeOptions();
        $kpis = [
            'total' => ProductCategory::query()->count(),
            'active' => ProductCategory::query()->where('status', 1)->count(),
            'inactive' => ProductCategory::query()->where('status', 0)->count(),
        ];

        return view('product_categories.index', compact('categories', 'types', 'kpis'));
    }

    public function create()
    {
        return redirect()->route('product_categories.index');
    }

    public function store(Request $request)
    {
        $this->authorizeCategory('create_crm_product_category_guard');

        if ($request->input('type') === '') {
            $request->merge(['type' => null]);
        }

        $validated = $this->validatedPayload($request);
        $validated['status'] = $request->boolean('status') ? 1 : 0;
        $validated['created_by'] = auth()->id();
        $validated['created_at'] = now();
        ProductCategory::create($validated);

        return redirect()->route('product_categories.index')->with('success', 'Product category created successfully!');
    }

    public function edit($id)
    {
        return redirect()->route('product_categories.index');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeCategory('edit_crm_product_category_guard');
        $category = ProductCategory::findOrFail($id);

        if ($request->input('type') === '') {
            $request->merge(['type' => null]);
        }

        $validated = $this->validatedPayload($request, $category->type);
        $validated['status'] = $request->boolean('status') ? 1 : 0;
        $validated['updated_by'] = auth()->id();
        $validated['updated_at'] = now();
        $category->update($validated);

        return redirect()->route('product_categories.index')->with('success', 'Product category updated successfully!');
    }

    public function destroy($id)
    {
        $this->authorizeCategory('delete_crm_product_category_guard');
        $category = ProductCategory::findOrFail($id);
        $category->deleted_by = auth()->id();
        $category->deleted_at = now();
        $category->save();
        $category->delete();

        return redirect()->route('product_categories.index')->with('success', 'Product category deleted successfully!');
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
