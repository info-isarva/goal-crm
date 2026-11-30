<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\TaxRate;
use App\Models\User;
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
        $categories = ProductCategory::orderBy('category_name')->get();
        $taxRates = TaxRate::orderBy('name')->get();
        $currentUser = auth()->user();
        $users = $this->productOwnerOptions($currentUser?->id);

        return view('products.create', compact('categories', 'taxRates', 'users', 'currentUser'));
    }

    public function store(Request $request)
    {
        $this->authorizeProductAccess('create_crm_product_guard');
        $validated = $this->validatedProductPayload($request);
        $validated['created_by'] = auth()->id();
        $validated['created_at'] = now();
        $validated['updated_by'] = auth()->id();
        $validated['product_status'] = $request->boolean('product_status') ? 1 : 0;
        $validated['tax_status'] = $request->boolean('tax_status');
        $taxRateId = $validated['tax_status'] ? ($validated['tax_rate_id'] ?? null) : null;
        unset($validated['tax_rate_id']);

        $product = Product::create($validated);
        if ($taxRateId) {
            \DB::table('product_tax')->insert([
                'product_id' => $product->id,
                'tax_id' => $taxRateId,
            ]);
        }

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }

    public function edit($id)
    {
        $this->authorizeProductAccess('edit_crm_product_guard');
        $product = Product::findOrFail($id);
        $categories = ProductCategory::orderBy('category_name')->get();
        $taxRates = TaxRate::orderBy('name')->get();
        $users = $this->productOwnerOptions($product->product_owner_id);
        $productTax = \DB::table('product_tax')->where('product_id', $product->id)->first();
        $product->tax_rate_id = $productTax ? $productTax->tax_id : null;

        return view('products.edit', compact('product', 'categories', 'taxRates', 'users'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeProductAccess('edit_crm_product_guard');
        $product = Product::findOrFail($id);
        $validated = $this->validatedProductPayload($request, $id);
        $validated['updated_by'] = auth()->id();
        $validated['updated_at'] = now();
        $validated['product_status'] = $request->boolean('product_status') ? 1 : 0;
        $validated['tax_status'] = $request->boolean('tax_status');
        $taxRateId = $validated['tax_status'] ? ($validated['tax_rate_id'] ?? null) : null;
        unset($validated['tax_rate_id']);

        $product->update($validated);
        \DB::table('product_tax')->where('product_id', $product->id)->delete();
        if ($taxRateId) {
            \DB::table('product_tax')->insert([
                'product_id' => $product->id,
                'tax_id' => $taxRateId,
            ]);
        }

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
            'product_type' => 'required|in:default,product',
            'product_owner_id' => 'required|exists:users,id',
            'product_status' => 'nullable|boolean',
            'product_category_id' => 'required|exists:product_categories,id',
            'unit_price' => 'required|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'tax_status' => 'nullable|boolean',
            'tax_rate_id' => 'nullable|exists:tax_rates,id',
            'product_description' => 'nullable|string|max:5000',
            'project_detail' => 'nullable|string',
        ], [
            'product_code.unique' => 'The product code has already been taken. Please use a different code.',
        ]);
    }

    /** Product owners: CRM staff only (not every account). Always include current owner if editing. */
    protected function productOwnerOptions($includeUserId = null)
    {
        return User::query()
            ->where(function ($q) use ($includeUserId) {
                $q->whereIn('crm_role_type', [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12])
                    ->orWhereIn('job_role', ['md', 'ceo', 'rd', 'cluster', 'bm', 'jsm', 'sm', 'ssm', 'branch_manager']);
                if ($includeUserId) {
                    $q->orWhere('id', (int) $includeUserId);
                }
            })
            ->orderBy('name')
            ->limit(300)
            ->get(['id', 'name', 'job_role', 'crm_role_type']);
    }
}
