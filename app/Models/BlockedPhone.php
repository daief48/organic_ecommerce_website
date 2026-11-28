<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockedPhone extends Model
{
    protected $fillable = ['phone', 'reason', 'user_id'];

    public function user() { return $this->belongsTo(User::class); }

    public static function has(string $phone): bool { return static::where('phone', $phone)->exists(); }
}
