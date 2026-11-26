<?php

use App\Models\Setting;

if (! function_exists('bn')) {
    /** Convert latin digits to Bengali digits. */
    function bn(mixed $value): string
    {
        return strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('money')) {
    /** 1250 => "৳ ১,২৫০" */
    function money(mixed $amount): string
    {
        $amount = (float) $amount;
        $decimals = floor($amount) == $amount ? 0 : 2;

        return '৳ '.bn(number_format($amount, $decimals));
    }
}

if (! function_exists('bn_date')) {
    /** "২৬ নভেম্বর ২০২৬" (optionally with time) */
    function bn_date(?\DateTimeInterface $date, bool $time = false): string
    {
        if (! $date) {
            return '—';
        }
        $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        $text = bn($date->format('j')).' '.$months[(int) $date->format('n')].' '.bn($date->format('Y'));

        return $time ? $text.', '.bn($date->format('g:i')).' '.$date->format('A') : $text;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, ?string $default = null): ?string
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('shop_name')) {
    function shop_name(): string
    {
        return setting('shop_name') ?: 'Imayra Bee & Honey Farm';
    }
}

if (! function_exists('logo_url')) {
    /** URL of the installed logo (public/images/logo.*), or null when there is none yet. */
    function logo_url(): ?string
    {
        foreach (['logo.png', 'logo.jpg', 'logo.jpeg', 'logo.webp'] as $file) {
            $path = public_path('images/'.$file);
            if (is_file($path)) {
                return asset('images/'.$file).'?v='.filemtime($path);
            }
        }

        return null;
    }
}
