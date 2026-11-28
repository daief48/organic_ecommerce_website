{{-- <x-layouts.admin title="..."><x-slot:actions>buttons</x-slot:actions> content </x-layouts.admin> --}}
@props(['title' => 'ড্যাশবোর্ড', 'actions' => null])
@php
    $user = auth()->user();
    $manages = $user->hasRole('owner', 'manager');
    $pendingCount = $manages ? \App\Models\Order::where('status', 'pending')->count() : 0;
    $unreadCount = $manages ? \App\Models\ContactMessage::where('is_read', false)->count() : 0;

    // [route, active pattern, label, icon, roles, counter]
    $groups = [
        'সারসংক্ষেপ' => [
            ['admin.dashboard', 'admin.dashboard', 'ড্যাশবোর্ড', 'home', ['owner', 'manager'], 0],
            ['delivery.index', 'delivery.*', 'আমার ডেলিভারি', 'truck', ['delivery'], 0],
        ],
        'বিক্রয়' => [
            ['admin.orders.index', 'admin.orders.*', 'অর্ডার ব্যবস্থাপনা', 'bag', ['owner', 'manager'], $pendingCount],
            ['admin.customers.index', 'admin.customers.*', 'গ্রাহক তালিকা', 'users', ['owner', 'manager'], 0],
            ['admin.blocked.index', 'admin.blocked.*', 'ব্লক করা নম্বর', 'lock', ['owner', 'manager'], 0],
            ['admin.coupons.index', 'admin.coupons.*', 'কুপন ও ছাড়', 'tag', ['owner', 'manager'], 0],
            ['admin.zones.index', 'admin.zones.*', 'ডেলিভারি এলাকা', 'truck', ['owner', 'manager'], 0],
        ],
        'পণ্য ও স্টক' => [
            ['admin.products.index', 'admin.products.*', 'পণ্য ব্যবস্থাপনা', 'box', ['owner', 'manager'], 0],
            ['admin.categories.index', 'admin.categories.*', 'ক্যাটাগরি', 'grid', ['owner', 'manager'], 0],
            ['admin.stock.index', 'admin.stock.*', 'স্টক ব্যবস্থাপনা', 'chart', ['owner', 'manager', 'stock'], 0],
        ],
        'ওয়েবসাইট' => [
            ['admin.banners.index', 'admin.banners.*', 'ব্যানার', 'image', ['owner', 'manager'], 0],
            ['admin.reviews.index', 'admin.reviews.*', 'গ্রাহকের মতামত', 'star', ['owner', 'manager'], 0],
            ['admin.messages.index', 'admin.messages.*', 'বার্তা', 'message', ['owner', 'manager'], $unreadCount],
        ],
        'পরিচালনা' => [
            ['admin.reports.index', 'admin.reports.*', 'রিপোর্ট ও হিসাব', 'chart', ['owner'], 0],
            ['admin.staff.index', 'admin.staff.*', 'কর্মী ব্যবস্থাপনা', 'user', ['owner'], 0],
            ['admin.settings.edit', 'admin.settings.*', 'সেটিংস', 'settings', ['owner'], 0],
        ],
    ];
    $initial = mb_substr($user->name, 0, 1);
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ shop_name() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ side: false }" @keydown.escape.window="side = false" class="admin min-h-screen">
    <x-flash />
    <div x-show="side" x-cloak x-transition.opacity @click="side = false" class="fixed inset-0 z-40 bg-leaf-900/50 backdrop-blur-sm lg:hidden"></div>

    <aside class="admin-side fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col text-leaf-100 transition-transform duration-300 lg:translate-x-0 no-print" :class="side && '!translate-x-0'">
        <div class="dot-grid pointer-events-none absolute inset-0 opacity-60"></div>
        <div class="relative flex items-center gap-2 px-4 pb-2 pt-4">
            <a href="{{ route($user->homeRoute()) }}" class="flex flex-1 justify-center rounded-2xl bg-white px-3 py-2 shadow-lift"><x-logo class="h-12" /></a>
            <button type="button" class="grid size-9 place-items-center rounded-full bg-white/10 lg:hidden" @click="side = false" aria-label="মেনু বন্ধ করুন"><x-icon name="close" class="size-4" /></button>
        </div>
        <nav class="admin-scroll relative flex-1 overflow-y-auto px-3 pb-3" x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ block: 'center' })">
            @foreach ($groups as $group => $items)
                @php $visible = array_filter($items, fn ($item) => $user->hasRole(...$item[4])); @endphp
                @continue(! $visible)
                <p class="px-3 pb-1 pt-3 text-[11px] font-bold tracking-wider text-sage/50">{{ $group }}</p>
                @foreach ($visible as [$route, $pattern, $label, $icon, $roles, $count])
                    @php $active = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="side-link {{ $active ? 'is-active' : '' }}">
                        <span class="side-icon"><x-icon :name="$icon" class="size-4" /></span>
                        <span class="flex-1">{{ $label }}</span>
                        @if ($count)<span class="rounded-full bg-sun-400 px-2 py-0.5 text-[11px] font-bold text-leaf-900">{{ bn($count) }}</span>@endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="relative m-3 mt-1 rounded-2xl bg-white/10 p-2.5">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-sun-400 font-bold text-leaf-900">{{ $initial }}</span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                    <p class="truncate text-xs text-sage/70">{{ $user->role_label }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="grid size-9 place-items-center rounded-xl text-sage transition hover:bg-clay-500 hover:text-white" aria-label="লগআউট" title="লগআউট"><x-icon name="logout" class="size-4.5" /></button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-72 print:!pl-0">
        <header class="sticky top-0 z-30 border-b border-leaf-100/70 bg-white/80 backdrop-blur-xl no-print">
            <div class="mx-auto flex max-w-[96rem] items-center gap-3 px-4 py-3 sm:px-8">
                <button type="button" class="admin-icon-btn lg:hidden" @click="side = true" aria-label="মেনু"><x-icon name="menu" /></button>
                <div class="min-w-0">
                    <p class="hidden text-xs font-medium text-ink/45 sm:block">{{ bn_date(now()) }}</p>
                    <h1 class="truncate font-display text-lg leading-snug text-leaf-900 sm:text-xl">{{ $title }}</h1>
                </div>
                <div class="ml-auto flex shrink-0 items-center gap-2">
                    <a href="{{ route('home') }}" class="btn btn-outline btn-sm hidden md:inline-flex">দোকান দেখুন <x-icon name="arrow" class="size-3.5" /></a>
                    <a href="{{ route('home') }}" class="admin-icon-btn md:hidden" aria-label="দোকান দেখুন"><x-icon name="home" class="size-4.5" /></a>
                    @if ($manages)
                        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="admin-icon-btn" aria-label="নতুন অর্ডার: {{ bn($pendingCount) }}" title="নতুন অর্ডার">
                            <x-icon name="bag" class="size-4.5" />
                            @if ($pendingCount)<span class="admin-dot">{{ bn($pendingCount) }}</span>@endif
                        </a>
                        <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="admin-icon-btn hidden sm:grid" aria-label="অপঠিত বার্তা: {{ bn($unreadCount) }}" title="অপঠিত বার্তা">
                            <x-icon name="message" class="size-4.5" />
                            @if ($unreadCount)<span class="admin-dot">{{ bn($unreadCount) }}</span>@endif
                        </a>
                    @endif
                    <span class="hidden size-10 place-items-center rounded-2xl bg-gradient-to-br from-leaf-500 to-leaf-800 font-bold text-white shadow-soft sm:grid" title="{{ $user->name }}">{{ $initial }}</span>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-[96rem] p-4 sm:p-8">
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
