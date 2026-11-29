<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\TrackController;
use App\Http\Controllers\Store;
use Illuminate\Support\Facades\Route;

/* ---------- Public storefront ---------- */
Route::get('/', [Store\HomeController::class, 'index'])->name('home');
Route::get('/products', [Store\ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [Store\ProductController::class, 'show'])->name('products.show');
Route::get('/search/suggest', [Store\ProductController::class, 'suggest'])->middleware('throttle:suggest')->name('search.suggest');
Route::get('/about', [Store\PageController::class, 'about'])->name('about');
Route::get('/contact', [Store\PageController::class, 'contact'])->name('contact');
Route::post('/contact', [Store\PageController::class, 'send'])->middleware('throttle:forms')->name('contact.send');

/* ---------- Cart, checkout, tracking ---------- */
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->middleware('throttle:forms')->name('cart.coupon');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
Route::patch('/cart/{variant}', [CartController::class, 'update'])->where('variant', '[0-9]{1,18}')->name('cart.update');
Route::delete('/cart/{variant}', [CartController::class, 'remove'])->where('variant', '[0-9]{1,18}')->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:forms')->block(15, 15)->name('checkout.store');
Route::get('/checkout/success/{order:order_number}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/track', [TrackController::class, 'index'])->middleware('throttle:30,1')->name('track.index');

/* ---------- Authentication ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.attempt');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:forms')->name('register.store');
});

/* ---------- Signed in users ---------- */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::get('/account/orders/{order:order_number}', [AccountController::class, 'showOrder'])->name('account.orders.show');
    Route::post('/account/orders/{order:order_number}/cancel', [AccountController::class, 'cancelOrder'])->name('account.orders.cancel');

    Route::get('/wishlist', [Store\WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [Store\WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/products/{product:slug}/reviews', [Store\ReviewController::class, 'store'])->name('reviews.store');
});

/* ---------- Management panel ---------- */
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('role:owner,manager')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::resource('coupons', Admin\CouponController::class)->except('show');
        Route::resource('banners', Admin\BannerController::class)->except('show');
        Route::resource('zones', Admin\ZoneController::class)->except('show');

        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/approve', [Admin\ReviewController::class, 'approve'])->name('reviews.approve');
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::patch('orders/{order}/status', [Admin\OrderController::class, 'status'])->name('orders.status');
        Route::patch('orders/{order}/assign', [Admin\OrderController::class, 'assign'])->name('orders.assign');
        Route::patch('orders/{order}/payment', [Admin\OrderController::class, 'payment'])->name('orders.payment');
        Route::patch('orders/{order}/call', [Admin\OrderController::class, 'call'])->name('orders.call');
        Route::post('orders/{order}/refund', [Admin\RefundController::class, 'store'])->name('orders.refund');
        Route::delete('orders/{order}/refund', [Admin\RefundController::class, 'destroy'])->name('orders.refund.destroy');

        Route::get('blocked-phones', [Admin\BlockedPhoneController::class, 'index'])->name('blocked.index');
        Route::post('blocked-phones', [Admin\BlockedPhoneController::class, 'store'])->name('blocked.store');
        Route::delete('blocked-phones/{blockedPhone}', [Admin\BlockedPhoneController::class, 'destroy'])->name('blocked.destroy');

        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::patch('messages/{message}/read', [Admin\MessageController::class, 'read'])->name('messages.read');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
    });

    Route::middleware('role:owner,manager,stock')->group(function () {
        Route::get('stock', [Admin\StockController::class, 'index'])->name('stock.index');
        Route::get('stock/history', [Admin\StockController::class, 'history'])->name('stock.history');
        Route::post('stock/{variant}', [Admin\StockController::class, 'adjust'])->name('stock.adjust');
    });

    Route::middleware('role:owner')->group(function () {
        Route::resource('staff', Admin\StaffController::class)->except('show')->parameters(['staff' => 'staff']);
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });
});

/* ---------- Delivery staff ---------- */
Route::middleware(['auth', 'role:delivery'])->prefix('delivery')->name('delivery.')->group(function () {
    Route::get('/', [DeliveryController::class, 'index'])->name('index');
    Route::get('/orders/{order}', [DeliveryController::class, 'show'])->name('show');
    Route::patch('/orders/{order}', [DeliveryController::class, 'status'])->name('status');
});
