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
    <header x-data="{ open: false, find: false, scrolled: false }" @scroll.window.passive="scrolled = window.scrollY > (scrolled ? 20 : 90)"
            class="sticky top-0 z-40 border-b border-leaf-100 bg-white/90 backdrop-blur-lg transition-shadow duration-300" :class="scrolled && 'shadow-lift'">
        <div class="container-page flex h-20 items-center gap-2 transition-all duration-300 sm:h-24 sm:gap-3" :class="scrolled && '!h-16 sm:!h-20'">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $shop }}"><x-logo compact class="h-14 min-[360px]:h-16 sm:h-[5.25rem]" ::class="scrolled && '!h-12 sm:!h-[4.25rem]'" /></a>
            <nav class="ml-4 hidden items-center gap-1 lg:flex">
                @foreach ($nav as [$route, $label])
                    <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="nav-link whitespace-nowrap rounded-full px-3 py-2 text-sm font-semibold transition {{ request()->routeIs($route) ? 'bg-leaf-100 text-leaf-800' : 'text-ink/70 hover:text-leaf-700' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <x-search-box class="ml-auto hidden w-56 md:block lg:hidden xl:block" />
            <div class="ml-auto flex items-center gap-0.5 sm:gap-1 md:ml-0 lg:ml-auto xl:ml-0">
                <button type="button" class="grid size-9 place-items-center rounded-full hover:bg-leaf-100 sm:size-10 md:hidden lg:grid xl:hidden" aria-label="পণ্য খুঁজুন"
                        @click="find = !find; open = false; if (find) $nextTick(() => setTimeout(() => $refs.find.querySelector('input').focus(), 50))"><x-icon name="search" /></button>
                <a href="{{ route('wishlist.index') }}" class="hidden size-10 place-items-center rounded-full hover:bg-leaf-100 sm:grid" aria-label="পছন্দের তালিকা"><x-icon name="heart" /></a>
                <a href="{{ auth()->check() ? route(auth()->user()->homeRoute()) : route('login') }}" class="grid size-9 place-items-center rounded-full hover:bg-leaf-100 sm:size-10" aria-label="আমার অ্যাকাউন্ট"><x-icon name="user" /></a>
                <a href="{{ route('cart.index') }}" class="btn btn-primary !px-3 sm:!px-5">
                    <x-icon name="cart" class="size-4" /> <span class="hidden sm:inline">কার্ট</span>
                    <span class="pop rounded-full bg-sun-400 px-1.5 py-0.5 text-xs text-leaf-900">{{ bn($cartCount) }}</span>
                </a>
                <button type="button" class="grid size-9 place-items-center rounded-full hover:bg-leaf-100 sm:size-10 lg:hidden" @click="open = !open; find = false" aria-label="মেনু"><x-icon name="menu" /></button>
            </div>
        </div>
        <div x-ref="find" x-show="find" x-cloak x-transition.opacity class="border-t border-leaf-100 bg-white py-3 md:hidden lg:block xl:hidden">
            <div class="container-page"><x-search-box /></div>
        </div>
        <div x-show="open" x-cloak x-transition class="max-h-[70vh] overflow-y-auto border-t border-leaf-100 bg-white lg:hidden">
            <div class="container-page space-y-1 py-3">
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
        <div class="container-page relative grid grid-cols-2 gap-x-6 gap-y-8 py-10 sm:gap-10 sm:py-14 lg:grid-cols-4">
            <div class="col-span-2 sm:col-span-1">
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
            <div class="col-span-2 break-words sm:col-span-1">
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
