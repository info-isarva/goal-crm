<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $this->authorizeProductAccess('manage_crm_product_guard');
        $products = Product::with(['category', 'owner', 'taxRate'])
            ->orderBy('product_name')
            ->limit(500)
            ->get();
        $kpis = [
            'total' => Product::query()->count(),
            'active' => Product::query()->where('product_status', true)->count(),
            'inactive' => Product::query()->where(function ($q) {
                $q->where('product_status', false)->orWhereNull('product_status');
            })->count(),
        ];

        return view('products.index', compact('products', 'kpis'));
    }

    public function create()
    {
        $this->authorizeProductAccess('create_crm_product_guard');

        return view('products.create');
    }

    public function store(Request $request)
    {
        $this->authorizeProductAccess('create_crm_product_guard');
        $validated = $this->validatedProductPayload($request);
        $validated['created_by'] = auth()->id();
        $validated['created_at'] = now();
        $validated['updated_by'] = auth()->id();
        $validated['product_status'] = $request->boolean('product_status') ? 1 : 0;
        $validated['product_type'] = 'default';
        $validated['unit_price'] = 0;
        $validated['commission_rate'] = null;
        $validated['tax_status'] = 0;
        $validated['product_category_id'] = null;
        $validated['product_owner_id'] = auth()->id();
        $validated['project_detail'] = null;

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }

    public function edit($id)
    {
        $this->authorizeProductAccess('edit_crm_product_guard');
        $product = Product::findOrFail($id);

        return view('products.edit', compact('product'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeProductAccess('edit_crm_product_guard');
        $product = Product::findOrFail($id);
        $validated = $this->validatedProductPayload($request, $id);
        $validated['updated_by'] = auth()->id();
        $validated['updated_at'] = now();
        $validated['product_status'] = $request->boolean('product_status') ? 1 : 0;

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }

    public function destroy($id)
    {
        $this->authorizeProductAccess('delete_crm_product_guard');
        $product = Product::findOrFail($id);
        $product->deleted_by = auth()->id();
        $product->deleted_at = now();
        $product->save();
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }

    public function uploadEditorImage(Request $request)
    {
        $user = auth()->user();
        if (
            !$user->hasCrmPermission('create_crm_product_guard')
            && !$user->hasCrmPermission('edit_crm_product_guard')
            && !$this->canManageGoalMasters($user)
        ) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'file' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:5120',
        ]);

        $file = $request->file('file');
        $dir = 'product-editor/' . auth()->id();
        $path = $file->store($dir, 'public');

        return response()->json([
            'location' => asset('storage/' . $path),
        ]);
    }

    protected function authorizeProductAccess(string $permission): void
    {
        $user = auth()->user();
        if ($user->hasCrmPermission($permission) || $this->canManageGoalMasters($user)) {
            return;
        }
        abort(403, 'Unauthorized action.');
    }

    protected function canManageGoalMasters($user): bool
    {
        if ((int) ($user->crm_role_type ?? -1) === 0) {
            return true;
        }

        return $user->hasCrmPermission('manage_products_guard')
            || $user->hasCrmPermission('manage_crm_product_guard');
    }

    protected function validatedProductPayload(Request $request, $ignoreId = null): array
    {
        $uniqueCode = 'unique:products,product_code';
        if ($ignoreId) {
            $uniqueCode .= ','.$ignoreId;
        }

        return $request->validate([
            'product_name' => 'required|string|max:150',
            'product_code' => 'required|string|max:150|'.$uniqueCode,
            'product_status' => 'nullable|boolean',
            'product_description' => 'nullable|string|max:5000',
        ], [
            'product_code.unique' => 'The product code has already been taken. Please use a different code.',
        ]);
    }

}
