<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public static function allCached(): array
    {
        if (! app()->bound('shop.settings')) {
            app()->instance('shop.settings', static::query()->pluck('value', 'key')->all());
        }

        return app('shop.settings');
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::allCached()[$key] ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        app()->forgetInstance('shop.settings');
    }
}
