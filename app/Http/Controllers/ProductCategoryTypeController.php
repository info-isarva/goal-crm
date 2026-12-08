<?php

namespace App\Http\Controllers;

use App\Models\ProductCategoryType;
use Illuminate\Http\Request;

class ProductCategoryTypeController extends Controller
{
    protected function allow(string $permission): void
    {
        $user = auth()->user();
        if ((int) ($user->crm_role_type ?? -1) === 0) {
            return;
        }
        if (
            ! $user->hasCrmPermission($permission)
            && ! $user->hasCrmPermission('manage_crm_product_category_guard')
        ) {
            abort(403, 'Unauthorized action.');
        }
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
}
