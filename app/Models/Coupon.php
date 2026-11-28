<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'type', 'value', 'min_order', 'max_discount', 'usage_limit', 'used_count', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean'];
    }

    /** Coupons a customer can use today: errorFor() without the minimum order check. */
    public function scopeUsable($q)
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhereDate('starts_at', '<=', today()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhereDate('ends_at', '>=', today()))
            ->where(fn ($w) => $w->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    /** Reason the coupon can not be used, or null when it is valid. */
    public function errorFor(float $subtotal): ?string
    {
        if (! $this->is_active) return 'কুপনটি সক্রিয় নয়।';
        if ($this->starts_at && $this->starts_at->gt(today())) return 'কুপনটি এখনো চালু হয়নি।';
        if ($this->ends_at && $this->ends_at->lt(today())) return 'কুপনটির মেয়াদ শেষ।';
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) return 'কুপনটির ব্যবহার সীমা শেষ।';
        if ($subtotal < (float) $this->min_order) return 'এই কুপনের জন্য কমপক্ষে '.money($this->min_order).' এর অর্ডার প্রয়োজন।';

        return null;
    }

    public function discountFor(float $subtotal): float
    {
        $discount = $this->type === 'percent' ? $subtotal * (float) $this->value / 100 : (float) $this->value;
        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }
}
