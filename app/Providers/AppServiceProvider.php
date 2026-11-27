<?php

namespace App\Providers;

use App\Services\Cart;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Cart::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');
        Paginator::defaultSimpleView('components.pagination');

        // search suggestions fire while typing, so they get their own generous bucket
        RateLimiter::for('suggest', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('forms',fn (Request $request) => Limit::perMinute(10)->by($request->ip().'|'.$request->route()?->getName()));
    }
}
