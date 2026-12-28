<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Contracts\ProductRepository;
use App\Http\Requests\UpdateProductStockRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request, ProductRepository $products): View
    {
        $this->authorize('viewAny', Product::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'category' => $request->string('category')->toString(),
            'min' => $request->filled('min') ? $request->integer('min') : null,
            'max' => $request->filled('max') ? $request->integer('max') : null,
        ];

        return view('shop.index', [
            'products' => $products->search($filters),
            'categories' => $products->categories(),
            'filters' => $filters,
        ]);
    }

    public function show(Product $product): View
    {
        $this->authorize('view', $product);

        return view('shop.show', [
            'product' => $product,
        ]);
    }

    public function updateStock(UpdateProductStockRequest $request, Product $product, ProductRepository $products): RedirectResponse
    {
        $product->stock = $request->integer('stock');
        $product->save();
        $products->forgetCategoryCache();

        return back()->with('status', 'Stock updated.');
    }
}
