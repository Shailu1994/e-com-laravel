<?php

namespace App\Domain\Ordering\Actions;

use App\Domain\Ordering\Exceptions\TransactionAborted;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Writes a stock change and then aborts. Callers can show that the row is unchanged.
 */
final class ProveTransactionRollback
{
    /**
     * @return array{before: int, after: int, rolled_back: bool}
     */
    public function handle(Product $product): array
    {
        $before = $product->stock;

        try {
            DB::transaction(function () use ($product): void {
                $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                $locked->stock = $locked->stock === 0 ? 1 : $locked->stock - 1;
                $locked->save();

                throw new TransactionAborted('Simulated payment failure after the stock write.');
            });
        } catch (TransactionAborted) {
            $after = (int) $product->fresh()?->stock;

            return [
                'before' => $before,
                'after' => $after,
                'rolled_back' => $after === $before,
            ];
        }
    }
}
