<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'emoji', 'color', 'description', 'image', 'sort_order', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function products() { return $this->hasMany(Product::class); }

    public function scopeActive($q) { return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name'); }

    public function getImageUrlAttribute(): ?string { return $this->image ? Storage::disk('public')->url($this->image) : null; }
}
