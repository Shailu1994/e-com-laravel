<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Contracts\ProductRepository;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminProductController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Product::class);

        return view('admin.products.index', [
            'products' => Product::query()->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(),
            'categories' => Category::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request, ProductRepository $products): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $product = Product::query()->create([
            ...$this->validated($request),
            'badge' => 'New',
            'rating' => 0,
            'reviews' => 0,
            'highlights' => [],
            'delivery' => 'Ships in 2–3 days',
            'sku' => 'SKU-'.Str::upper(Str::random(12)),
        ]);
        $products->forgetCategoryCache();

        return redirect()->route('admin.products.index')->with('status', "Product {$product->name} created.");
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function update(Request $request, Product $product, ProductRepository $products): RedirectResponse
    {
        $this->authorize('update', $product);
        $product->update($this->validated($request));
        $products->forgetCategoryCache();

        return redirect()->route('admin.products.index')->with('status', "Product {$product->name} updated.");
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $product->update(['status' => $product->status === 'active' ? 'blocked' : 'active']);

        return back()->with('status', "Product {$product->name} is now {$product->status}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        if ($product->orderItems()->exists() || $product->cartItems()->exists()) {
            return back()->withErrors([
                'product' => 'This product is referenced by an order or cart and cannot be permanently deleted. Block it instead.',
            ]);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('status', 'Product deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::exists('categories', 'name')],
            'brand' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'mrp' => ['required', 'integer', 'gte:price', 'max:100000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        return [
            ...$validated,
            'image' => $validated['image'] ?? '',
            'description' => $validated['description'] ?? '',
        ];
    }
}
