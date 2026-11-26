<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const TYPES = ['in' => 'মজুত যোগ', 'out' => 'মজুত বিয়োগ', 'adjust' => 'সংশোধন', 'order' => 'অর্ডার', 'cancel' => 'অর্ডার বাতিল'];

    protected $fillable = ['product_variant_id', 'user_id', 'type', 'quantity', 'balance_after', 'note'];

    public function variant() { return $this->belongsTo(ProductVariant::class, 'product_variant_id'); }
    public function user() { return $this->belongsTo(User::class); }

    public function getTypeLabelAttribute(): string { return self::TYPES[$this->type] ?? $this->type; }
}
