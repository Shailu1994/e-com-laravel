<?php

namespace App\Domain\Catalog\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ProductRepository
{
    /**
     * @param  array{q?: string|null, category?: string|null, min?: int|null, max?: int|null}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function search(array $filters, int $perPage = 12): LengthAwarePaginator;

    /**
     * @return Collection<int, string>
     */
    public function categories(): Collection;

    public function findActive(int $id): Product;

    public function forgetCategoryCache(): void;
}
