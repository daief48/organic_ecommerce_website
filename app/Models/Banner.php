<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    protected $fillable = ['title', 'highlight', 'subtitle', 'image', 'button_text', 'link', 'sort_order', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function scopeActive($q) { return $q->where('is_active', true)->orderBy('sort_order'); }

    public function getImageUrlAttribute(): ?string { return $this->image ? Storage::disk('public')->url($this->image) : null; }
}
