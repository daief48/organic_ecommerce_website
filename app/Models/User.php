<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'owner' => 'মালিক / প্রধান প্রশাসক',
        'manager' => 'ব্যবস্থাপক',
        'stock' => 'স্টক দায়িত্বপ্রাপ্ত',
        'delivery' => 'ডেলিভারি কর্মী',
        'customer' => 'গ্রাহক',
    ];

    protected $fillable = ['name', 'phone', 'email', 'password', 'role', 'address', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function orders() { return $this->hasMany(Order::class); }
    public function deliveries() { return $this->hasMany(Order::class, 'delivery_user_id'); }
    public function reviews() { return $this->hasMany(Review::class); }
    public function wishlist() { return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps(); }

    public function hasRole(string ...$roles): bool { return in_array($this->role, $roles, true); }
    public function isStaff(): bool { return $this->role !== 'customer'; }
    public function getRoleLabelAttribute(): string { return self::ROLES[$this->role] ?? $this->role; }

    /** Route name of the landing page for this role. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            'owner', 'manager' => 'admin.dashboard',
            'stock' => 'admin.stock.index',
            'delivery' => 'delivery.index',
            default => 'account.index',
        };
    }
}
