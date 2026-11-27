@props(['title' => null])
@php
    $shop = shop_name();
    $cartCount = app(\App\Services\Cart::class)->count();
    $nav = [['home', 'হোম'], ['products.index', 'সব পণ্য'], ['about', 'আমাদের সম্পর্কে'], ['contact', 'যোগাযোগ'], ['track.index', 'অর্ডার ট্র্যাক']];
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "$title — $shop" : "$shop — খাঁটি মধু ও অর্গানিক পণ্য" }}</title>
    <link rel="icon" href="{{ logo_url() ?? "data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐝</text></svg>" }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site flex min-h-screen flex-col">
    <div class="scroll-progress" aria-hidden="true"></div>
    <x-flash />
    @if (setting('announcement'))
        <div class="bg-leaf-900 px-4 py-2 text-center text-xs font-medium text-leaf-100">{{ setting('announcement') }}</div>
    @endif
    <header x-data="{ open: false, scrolled: false }" @scroll.window.passive="scrolled = window.scrollY > (scrolled ? 20 : 90)"
            class="sticky top-0 z-40 border-b border-leaf-100 bg-white/90 backdrop-blur-lg transition-shadow duration-300" :class="scrolled && 'shadow-lift'">
        <div class="container-page flex h-24 items-center gap-3 transition-all duration-300" :class="scrolled && '!h-20'">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $shop }}"><x-logo compact class="h-[5.25rem]" ::class="scrolled && '!h-[4.25rem]'" /></a>
            <nav class="ml-4 hidden items-center gap-1 lg:flex">
                @foreach ($nav as [$route, $label])
                    <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="nav-link whitespace-nowrap rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs($route) ? 'bg-leaf-100 text-leaf-800' : 'text-ink/70 hover:text-leaf-700' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <form action="{{ route('products.index') }}" class="relative ml-auto hidden w-56 md:block lg:hidden xl:block">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="পণ্য খুঁজুন..." class="input rounded-full pr-10" aria-label="পণ্য খুঁজুন">
                <button class="absolute right-3 top-1/2 -translate-y-1/2 text-leaf-600" aria-label="খুঁজুন"><x-icon name="search" class="size-4" /></button>
            </form>
            <div class="ml-auto flex items-center gap-1 md:ml-0 lg:ml-auto xl:ml-0">
                <a href="{{ route('wishlist.index') }}" class="hidden size-10 place-items-center rounded-full hover:bg-leaf-100 sm:grid" aria-label="পছন্দের তালিকা"><x-icon name="heart" /></a>
                <a href="{{ auth()->check() ? route(auth()->user()->homeRoute()) : route('login') }}" class="grid size-10 place-items-center rounded-full hover:bg-leaf-100" aria-label="আমার অ্যাকাউন্ট"><x-icon name="user" /></a>
                <a href="{{ route('cart.index') }}" class="btn btn-primary">
                    <x-icon name="cart" class="size-4" /> <span class="hidden sm:inline">কার্ট</span>
                    <span class="pop rounded-full bg-sun-400 px-1.5 py-0.5 text-xs text-leaf-900">{{ bn($cartCount) }}</span>
                </a>
                <button type="button" class="grid size-10 place-items-center rounded-full hover:bg-leaf-100 lg:hidden" @click="open = !open" aria-label="মেনু"><x-icon name="menu" /></button>
            </div>
        </div>
        <div x-show="open" x-cloak x-transition class="border-t border-leaf-100 bg-white lg:hidden">
            <div class="container-page space-y-1 py-3">
                <form action="{{ route('products.index') }}" class="pb-2 md:hidden"><input type="search" name="q" placeholder="পণ্য খুঁজুন..." class="input" aria-label="পণ্য খুঁজুন"></form>
                @foreach ($nav as [$route, $label])
                    <a href="{{ route($route) }}" class="block rounded-xl px-3 py-2 font-semibold hover:bg-leaf-50">{{ $label }}</a>
                @endforeach
                <a href="{{ route('wishlist.index') }}" class="block rounded-xl px-3 py-2 font-semibold hover:bg-leaf-50 sm:hidden">পছন্দের তালিকা</a>
            </div>
        </div>
    </header>

    <main class="flex-1">{{ $slot }}</main>

    <footer class="relative mt-24 bg-leaf-900 text-leaf-100 no-print">
        <svg class="absolute inset-x-0 bottom-full block h-12 w-full text-leaf-900" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 80V46C240 4 480 4 720 36s480 44 720-6v50Z"/></svg>
        <x-leaves :count="7" opacity=".18" />
        <div class="container-page relative grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <x-logo dark class="h-24" />
                <p class="mt-4 text-sm leading-relaxed text-leaf-200/80">{{ setting('footer_text', 'খামার থেকে সরাসরি আপনার ঘরে — খাঁটি মধু ও প্রাকৃতিক খাবার।') }}</p>
            </div>
            <div>
                <p class="mb-3 font-semibold text-white">দ্রুত লিংক</p>
                <ul class="space-y-2 text-sm">
                    @foreach ($nav as [$route, $label])<li><a class="hover:text-sun-300" href="{{ route($route) }}">{{ $label }}</a></li>@endforeach
                </ul>
            </div>
            <div>
                <p class="mb-3 font-semibold text-white">পণ্যের বিভাগ</p>
                <ul class="space-y-2 text-sm">
                    @foreach (\App\Models\Category::active()->take(6)->get() as $category)
                        <li><a class="hover:text-sun-300" href="{{ route('products.index', ['category' => $category->slug]) }}">{{ $category->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="mb-3 font-semibold text-white">যোগাযোগ</p>
                <ul class="space-y-3 text-sm">
                    <li class="flex gap-2"><x-icon name="phone" class="size-4" /> {{ setting('phone', '০১৭০০-০০০০০০') }}</li>
                    <li class="flex gap-2"><x-icon name="mail" class="size-4" /> {{ setting('email', 'hello@imayra.test') }}</li>
                    <li class="flex gap-2"><x-icon name="pin" class="size-4" /> {{ setting('address', 'ঢাকা, বাংলাদেশ') }}</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 px-4 py-4 text-center text-xs text-leaf-200/60">© {{ bn(date('Y')) }} {{ $shop }} — সর্বস্বত্ব সংরক্ষিত</div>
    </footer>

    <button type="button" x-data="{ show: false }" x-show="show" x-cloak x-transition.scale
            @scroll.window.passive="show = window.scrollY > 600" @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="fixed bottom-5 right-5 z-40 grid size-12 place-items-center rounded-full bg-leaf-700 text-white shadow-lift transition hover:-translate-y-1 no-print" aria-label="উপরে যান">
        <x-icon name="arrow" class="size-5 -rotate-90" />
    </button>
</body>
</html>
