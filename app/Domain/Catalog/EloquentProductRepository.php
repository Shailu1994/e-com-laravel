<?php

namespace App\Domain\Catalog;

use App\Domain\Catalog\Contracts\ProductRepository;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class EloquentProductRepository implements ProductRepository
{
    public function search(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()
            ->select(['id', 'name', 'category', 'brand', 'price', 'mrp', 'rating', 'badge', 'image', 'stock', 'status'])
            ->where('status', 'active');

        $this->applyFilters($query, $filters);

        return $query
            ->orderBy('category')
            ->orderBy('price')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function categories(): Collection
    {
        /** @var Collection<int, string> $categories */
        $categories = Cache::remember('catalog.categories', 300, function (): array {
            return Category::query()->orderBy('name')->pluck('name')->all();
        });

        return collect($categories);
    }

    public function findActive(int $id): Product
    {
        return Product::query()
            ->where('status', 'active')
            ->findOrFail($id);
    }

    public function forgetCategoryCache(): void
    {
        Cache::forget('catalog.categories');
    }

    /**
     * @param  Builder<Product>  $query
     * @param  array{q?: string|null, category?: string|null, min?: int|null, max?: int|null}  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('name', 'like', '%'.$term.'%')
                    ->orWhere('brand', 'like', '%'.$term.'%');
            });
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            $query->where('category', $category);
        }

        if (($filters['min'] ?? null) !== null) {
            $query->where('price', '>=', (int) $filters['min']);
        }

        if (($filters['max'] ?? null) !== null) {
            $query->where('price', '<=', (int) $filters['max']);
        }
    }
}
