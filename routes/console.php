<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\Logo;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('shop:logo {path : Path to the logo image}', function (string $path) {
    $this->info('Logo installed: '.Logo::install($path));
})->purpose('Trim a logo image and install it for the website');

Artisan::command('shop:product-photos', function () {
    $added = 0;
    // free-licence sample photos; products that already have a picture are left alone
    foreach (Product::whereNull('image')->get() as $product) {
        $source = database_path("seeders/images/products/{$product->slug}.jpg");
        if (is_file($source)) {
            Storage::disk('public')->put($path = "products/sample-{$product->slug}.jpg", file_get_contents($source));
            $product->update(['image' => $path]);
            $added++;
        }
    }
    // a category without a picture borrows one of its products' sample photos
    foreach (Category::whereNull('image')->get() as $category) {
        $source = $category->products()->orderBy('id')->get()
            ->map(fn ($p) => database_path("seeders/images/products/{$p->slug}.jpg"))
            ->first(fn ($file) => is_file($file));
        if ($source) {
            Storage::disk('public')->put($path = "categories/sample-{$category->slug}.jpg", file_get_contents($source));
            $category->update(['image' => $path]);
            $added++;
        }
    }
    $this->info("Photos added: {$added}");
})->purpose('Give sample products their free-licence photos');
