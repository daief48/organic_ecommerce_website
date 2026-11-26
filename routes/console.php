<?php

use App\Services\Logo;
use Illuminate\Support\Facades\Artisan;

Artisan::command('shop:logo {path : Path to the logo image}', function (string $path) {
    $this->info('Logo installed: '.Logo::install($path));
})->purpose('Trim a logo image and install it for the website');
