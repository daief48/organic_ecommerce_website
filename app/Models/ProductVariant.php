<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'label', 'price', 'compare_price', 'stock', 'low_stock_threshold', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'compare_price' => 'decimal:2', 'is_active' => 'boolean', 'stock' => 'integer'];
    }

    public function product() { return $this->belongsTo(Product::class); }
    public function movements() { return $this->hasMany(StockMovement::class)->latest('id'); }

    public function scopeLowStock($q) { return $q->where('is_active', true)->whereColumn('stock', '<=', 'low_stock_threshold'); }

    public function isLowStock(): bool { return $this->stock <= $this->low_stock_threshold; }

    public function discountPercent(): int
    {
        return $this->compare_price > $this->price ? (int) round((1 - $this->price / $this->compare_price) * 100) : 0;
    }
}
