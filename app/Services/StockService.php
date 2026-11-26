<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Apply a signed quantity change to a variant and log it.
     * Throws DomainException if the stock would go below zero.
     */
    public function change(ProductVariant $variant, int $quantity, string $type, ?User $user = null, ?string $note = null): StockMovement
    {
        return DB::transaction(function () use ($variant, $quantity, $type, $user, $note) {
            $locked = ProductVariant::whereKey($variant->getKey())->lockForUpdate()->firstOrFail();
            $balance = $locked->stock + $quantity;

            if ($balance < 0) {
                throw new DomainException('পর্যাপ্ত মজুত নেই। বর্তমান মজুত: '.bn($locked->stock));
            }

            $locked->update(['stock' => $balance]);
            $variant->setAttribute('stock', $balance)->syncOriginalAttribute('stock');

            return StockMovement::create([
                'product_variant_id' => $locked->id,
                'user_id' => $user?->id,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $balance,
                'note' => $note,
            ]);
        });
    }
}
