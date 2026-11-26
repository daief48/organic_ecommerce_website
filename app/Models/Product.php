<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'emoji', 'image', 'short_description', 'description',
        'origin', 'certificate_info', 'certificate_image', 'harvest_date', 'expiry_date', 'storage_instructions',
        'is_seasonal', 'season_start_month', 'season_end_month', 'is_featured', 'is_active', 'sold_count',
    ];

    protected function casts(): array
    {
        return [
            'harvest_date' => 'date', 'expiry_date' => 'date',
            'is_seasonal' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function variants() { return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('price'); }
    public function activeVariants() { return $this->variants()->where('is_active', true); }
    public function reviews() { return $this->hasMany(Review::class); }
    public function approvedReviews() { return $this->reviews()->where('is_approved', true)->latest(); }

    public function scopeActive($q) { return $q->where('products.is_active', true); }

    public function getImageUrlAttribute(): ?string { return $this->image ? Storage::disk('public')->url($this->image) : null; }
    public function getCertificateUrlAttribute(): ?string { return $this->certificate_image ? Storage::disk('public')->url($this->certificate_image) : null; }

    /** First in-stock active variant - used for list prices and quick add. Eager load activeVariants. */
    public function getDefaultVariantAttribute(): ?ProductVariant
    {
        return $this->activeVariants->first(fn ($v) => $v->stock > 0) ?? $this->activeVariants->first();
    }

    public function isInSeason(?int $month = null): bool
    {
        if (! $this->is_seasonal || ! $this->season_start_month || ! $this->season_end_month) {
            return true;
        }
        $month ??= (int) now()->month;
        [$start, $end] = [$this->season_start_month, $this->season_end_month];

        return $start <= $end ? ($month >= $start && $month <= $end) : ($month >= $start || $month <= $end);
    }

    public function isExpired(): bool { return $this->expiry_date !== null && $this->expiry_date->lt(today()); }

    public function isOrderable(): bool { return $this->is_active && $this->isInSeason() && ! $this->isExpired(); }

    public function inStock(): bool { return $this->activeVariants->contains(fn ($v) => $v->stock > 0); }
}
