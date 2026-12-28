<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Contracts\ProductRepository;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->can('catalog.manage') ?? false, 403);

        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ProductRepository $products): RedirectResponse
    {
        abort_unless(auth()->user()?->can('catalog.manage') ?? false, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
        ]);

        Category::query()->create($data);
        $products->forgetCategoryCache();

        return back()->with('status', 'Category created.');
    }

    public function update(Request $request, Category $category, ProductRepository $products): RedirectResponse
    {
        abort_unless(auth()->user()?->can('catalog.manage') ?? false, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category->id)],
        ]);

        DB::transaction(function () use ($category, $data): void {
            $oldName = $category->name;
            $category->update($data);

            DB::table('products')->where('category', $oldName)->update(['category' => $data['name']]);
        });

        $products->forgetCategoryCache();

        return back()->with('status', 'Category updated.');
    }

    public function destroy(Category $category, ProductRepository $products): RedirectResponse
    {
        abort_unless(auth()->user()?->can('catalog.manage') ?? false, 403);

        if (DB::table('products')->where('category', $category->name)->exists()) {
            return back()->withErrors([
                'category' => 'Move or delete its products before deleting this category.',
            ]);
        }

        $category->delete();
        $products->forgetCategoryCache();

        return back()->with('status', 'Category deleted.');
    }
}
