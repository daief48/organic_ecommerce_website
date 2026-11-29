<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\Logo;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

Artisan::command('shop:logo {path : Path to the logo image}', function (string $path) {
    try {
        $this->info('Logo installed: '.Logo::install($path));
    } catch (DomainException $e) {
        $this->error($e->getMessage());

        return 1;
    }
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

Artisan::command('shop:test-mail {address : Where to send one test message}', function (string $address) {
    if (Validator::make(['address' => $address], ['address' => ['required', 'email']])->fails()) {
        $this->error('একটি সঠিক ইমেইল ঠিকানা দিন।');

        return 1;
    }

    $mailer = config('mail.default');
    $config = config("mail.mailers.{$mailer}", []);
    $this->line("Mailer: {$mailer}");
    if (($config['transport'] ?? null) === 'smtp') {
        $this->line("SMTP: {$config['host']}:{$config['port']}");
    }
    $this->line('From: '.config('mail.from.name').' <'.config('mail.from.address').'>');

    if (($config['transport'] ?? null) === 'log') {
        $this->warn('ইমেইল আসলে পাঠানো হয়নি: MAIL_MAILER=log হলে মেইল শুধু লগ ফাইলে লেখা হয়। .env ফাইলে SMTP সেট করুন (README দেখুন)।');

        return 1;
    }

    try {
        Mail::raw('এটি একটি পরীক্ষামূলক ইমেইল। এটি পৌঁছালে দোকানের ইমেইল সেটিংস ঠিক আছে।', function ($message) use ($address) {
            $message->to($address)->subject('পরীক্ষামূলক ইমেইল — '.config('mail.from.name'));
        });
    } catch (Throwable $e) {
        $this->error('ইমেইল পাঠানো যায়নি: '.$e->getMessage());

        return 1;
    }

    $this->info("পরীক্ষামূলক ইমেইল পাঠানো হয়েছে: {$address} (ইনবক্স ও স্প্যাম ফোল্ডার দেখুন)।");
})->purpose('Send one test e-mail with the configured mailer');
