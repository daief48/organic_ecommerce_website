{{-- <x-layouts.admin title="..."><x-slot:actions>buttons</x-slot:actions> content </x-layouts.admin> --}}
@props(['title' => 'ড্যাশবোর্ড', 'actions' => null])
@php
    $user = auth()->user();
    $menu = [
        ['admin.dashboard', 'admin.dashboard', 'ড্যাশবোর্ড', 'home', ['owner', 'manager']],
        ['admin.orders.index', 'admin.orders.*', 'অর্ডার ব্যবস্থাপনা', 'bag', ['owner', 'manager']],
        ['admin.products.index', 'admin.products.*', 'পণ্য ব্যবস্থাপনা', 'box', ['owner', 'manager']],
        ['admin.categories.index', 'admin.categories.*', 'ক্যাটাগরি', 'grid', ['owner', 'manager']],
        ['admin.stock.index', 'admin.stock.*', 'স্টক ব্যবস্থাপনা', 'chart', ['owner', 'manager', 'stock']],
        ['admin.customers.index', 'admin.customers.*', 'গ্রাহক তালিকা', 'users', ['owner', 'manager']],
        ['admin.coupons.index', 'admin.coupons.*', 'কুপন ও ছাড়', 'tag', ['owner', 'manager']],
        ['admin.banners.index', 'admin.banners.*', 'ব্যানার', 'image', ['owner', 'manager']],
        ['admin.zones.index', 'admin.zones.*', 'ডেলিভারি এলাকা', 'truck', ['owner', 'manager']],
        ['admin.reviews.index', 'admin.reviews.*', 'গ্রাহকের মতামত', 'star', ['owner', 'manager']],
        ['admin.messages.index', 'admin.messages.*', 'বার্তা', 'message', ['owner', 'manager']],
        ['admin.reports.index', 'admin.reports.*', 'রিপোর্ট ও হিসাব', 'chart', ['owner']],
        ['admin.staff.index', 'admin.staff.*', 'কর্মী ব্যবস্থাপনা', 'user', ['owner']],
        ['admin.settings.edit', 'admin.settings.*', 'সেটিংস', 'settings', ['owner']],
        ['delivery.index', 'delivery.*', 'আমার ডেলিভারি', 'truck', ['delivery']],
    ];
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ shop_name() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ side: false }" class="min-h-screen">
    <x-flash />
    <div x-show="side" x-cloak @click="side = false" class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-gradient-to-b from-leaf-900 via-leaf-900 to-leaf-700 text-leaf-100 transition-transform lg:translate-x-0 no-print" :class="side && '!translate-x-0'">
        <a href="{{ route($user->homeRoute()) }}" class="flex justify-center px-5 py-5"><x-logo dark class="h-20" /></a>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
            @foreach ($menu as [$route, $pattern, $label, $icon, $roles])
                @if ($user->hasRole(...$roles))
                    <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-2xl px-4 py-2.5 text-sm font-semibold transition {{ request()->routeIs($pattern) ? 'bg-leaf-600 text-white shadow-lift' : 'text-leaf-200/80 hover:translate-x-1 hover:bg-white/10 hover:text-white' }}">
                        <x-icon :name="$icon" class="size-4.5" /> {{ $label }}
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-2xl px-4 py-2.5 text-sm font-semibold text-leaf-200/80 hover:bg-white/10"><x-icon name="arrow" class="size-4.5" /> দোকান দেখুন</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="flex w-full items-center gap-3 rounded-2xl px-4 py-2.5 text-sm font-semibold text-leaf-200/80 hover:bg-white/10"><x-icon name="logout" class="size-4.5" /> লগআউট</button>
            </form>
        </div>
    </aside>
    <div class="lg:pl-64 print:!pl-0">
        <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-leaf-100 bg-white/90 px-4 py-3 backdrop-blur sm:px-8 no-print">
            <button type="button" class="lg:hidden" @click="side = true" aria-label="মেনু"><x-icon name="menu" /></button>
            <h1 class="font-display text-lg text-leaf-900 sm:text-xl">{{ $title }}</h1>
            <div class="ml-auto flex items-center gap-3">
                <div class="hidden text-right text-sm leading-tight sm:block">
                    <p class="font-semibold">{{ $user->name }}</p>
                    <p class="text-xs text-ink/50">{{ $user->role_label }}</p>
                </div>
                <span class="grid size-10 place-items-center rounded-full bg-leaf-100 font-bold text-leaf-800">{{ mb_substr($user->name, 0, 1) }}</span>
            </div>
        </header>
        <main class="p-4 sm:p-8">
            @if ($actions)<div class="mb-5 flex flex-wrap items-center justify-end gap-2 no-print">{{ $actions }}</div>@endif
            @if ($errors->any())
                <div class="mb-5 rounded-2xl bg-clay-100 px-5 py-3 text-sm text-clay-600">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</body>
</html>
