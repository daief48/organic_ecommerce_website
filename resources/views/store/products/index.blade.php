@php
    $filtered = $filters['q'] !== '' || $filters['category'] !== '' || $filters['min'] !== null || $filters['max'] !== null || $filters['stock'] || $filters['offer'];
    $title = $current?->name ?? 'সব পণ্য';

    // filters inside the panel, for the count on the phone button
    $active = count(array_filter([
        $filters['q'] !== '',
        $filters['category'] !== '',
        $filters['min'] !== null || $filters['max'] !== null,
        $filters['stock'],
        $filters['offer'],
    ]));

    // category chips keep the other filters and the sort order
    $keep = array_filter([
        'q' => $filters['q'],
        'min' => $filters['min'],
        'max' => $filters['max'],
        'stock' => $filters['stock'] ? 1 : null,
        'offer' => $filters['offer'] ? 1 : null,
        'sort' => $filters['sort'] === 'new' ? null : $filters['sort'],
    ], fn ($value) => $value !== null && $value !== '');
@endphp
<x-layouts.store :title="$title">
    <x-shop-banner :title="$title" :emoji="$current?->emoji" :text="$current?->description" :image="$current?->image_url">
        <nav class="text-xs text-leaf-100/70" aria-label="ব্রেডক্রাম্ব">
            <a href="{{ route('home') }}" class="hover:text-sun-300">হোম</a> /
            <a href="{{ route('products.index') }}" class="hover:text-sun-300">পণ্য</a>@if ($current) / {{ $current->name }}@endif
        </nav>
    </x-shop-banner>

    @if ($categories->isNotEmpty())
        <nav class="container-page pt-4" aria-label="বিভাগ">
            <ul class="shop-chips">
                <li>
                    <a href="{{ route('products.index', $keep) }}" class="shop-chip" @if (! $current) aria-current="true" @endif>
                        <span class="shop-chip-icon" aria-hidden="true"><x-icon name="grid" class="size-4" /></span> সব বিভাগ
                    </a>
                </li>
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('products.index', ['category' => $category->slug] + $keep) }}" class="shop-chip" @if ($current?->id === $category->id) aria-current="true" @endif>
                            <span class="shop-chip-icon" aria-hidden="true">{{ $category->emoji }}</span>
                            {{ $category->name }}
                            <span class="shop-chip-count">{{ bn($category->products_count) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    <div class="container-page grid grid-cols-1 items-start gap-5 pb-8 pt-4 lg:grid-cols-[17rem_minmax(0,1fr)] lg:gap-6">
        {{-- Sidebar. The sort select outside belongs to this form through form="filters". --}}
        <div x-data="{ open: false }">
            <button type="button" class="btn btn-outline btn-lg w-full lg:hidden" @click="open = !open" :aria-expanded="open">
                <x-icon name="settings" class="size-4" /> ফিল্টার
                @if ($active)<span class="rounded-full bg-sun-400 px-2 py-0.5 text-xs text-leaf-900">{{ bn($active) }}</span>@endif
                <span x-text="open ? '▲' : '▼'" aria-hidden="true">▼</span>
            </button>
            <form id="filters" method="GET" action="{{ route('products.index') }}" class="card mt-3 hidden overflow-hidden lg:mt-0 lg:block" :class="open && '!block'">
                <div class="hero-forest hidden items-center gap-3 px-5 py-4 text-white lg:flex">
                    <x-icon name="settings" class="size-5 text-sun-300" />
                    <p class="flex-1 font-display text-lg">ফিল্টার</p>
                    @if ($active)<span class="rounded-full bg-white/15 px-2.5 py-1 text-xs font-bold">{{ bn($active) }}</span>@endif
                </div>
                <div class="card-body space-y-6">
                    <div>
                        <label for="q" class="label">খুঁজুন</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-leaf-500" />
                            <input id="q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" class="input !pl-10" placeholder="পণ্যের নাম...">
                        </div>
                    </div>
                    <fieldset>
                        <legend class="label">বিভাগ</legend>
                        <div class="space-y-1">
                            <label class="shop-radio">
                                <input type="radio" name="category" value="" class="accent-leaf-700" @checked(! $current) onchange="this.form.requestSubmit()"> সব বিভাগ
                            </label>
                            @foreach ($categories as $category)
                                <label class="shop-radio">
                                    <input type="radio" name="category" value="{{ $category->slug }}" class="accent-leaf-700" @checked($current?->id === $category->id) onchange="this.form.requestSubmit()">
                                    <span class="min-w-0 flex-1">{{ $category->emoji }} {{ $category->name }}</span>
                                    <span class="rounded-full bg-leaf-50 px-2 text-xs font-semibold text-leaf-600">{{ bn($category->products_count) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend class="label">দামের সীমা (৳)</legend>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min" min="0" step="any" value="{{ $filters['min'] }}" class="input min-w-0 !px-3" placeholder="সর্বনিম্ন" aria-label="সর্বনিম্ন দাম">
                            <span class="text-ink/40">–</span>
                            <input type="number" name="max" min="0" step="any" value="{{ $filters['max'] }}" class="input min-w-0 !px-3" placeholder="সর্বোচ্চ" aria-label="সর্বোচ্চ দাম">
                        </div>
                    </fieldset>
                    <div class="space-y-2">
                        <label class="shop-toggle"><input type="checkbox" name="stock" value="1" class="checkbox" @checked($filters['stock'])> শুধু স্টকে আছে</label>
                        <label class="shop-toggle"><input type="checkbox" name="offer" value="1" class="checkbox" @checked($filters['offer'])> শুধু অফারের পণ্য</label>
                    </div>
                    <div class="flex flex-col gap-2">
                        <button class="btn btn-primary">ফিল্টার প্রয়োগ করুন</button>
                        @if ($filtered)<a href="{{ route('products.index') }}" class="btn btn-outline">সব মুছে ফেলুন</a>@endif
                    </div>
                </div>
            </form>
        </div>

        {{-- Results --}}
        <div class="min-w-0">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-leaf-100 bg-white px-4 py-3 shadow-soft">
                <p class="flex min-w-0 items-center gap-2 text-sm font-semibold text-leaf-900">
                    <x-leaf class="size-4 shrink-0 text-leaf-500" />
                    <span class="min-w-0 break-words">{{ bn($products->total()) }}টি পণ্য পাওয়া গেছে @if ($filters['q'] !== '')— “{{ $filters['q'] }}”@endif</span>
                </p>
                <label class="flex items-center gap-2 text-sm font-semibold text-leaf-900">সাজান
                    <select name="sort" form="filters" class="input !w-auto" onchange="this.form.requestSubmit()">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            @if ($products->isEmpty())
                <div class="card card-body honeycomb-band !bg-leaf-50 py-16 text-center">
                    <span class="mx-auto grid size-28 place-items-center rounded-full bg-white shadow-lift ring-8 ring-sun-100" aria-hidden="true"><x-bee class="sway size-16" /></span>
                    <h2 class="mt-7 font-display text-2xl text-leaf-900">কোনো পণ্য পাওয়া যায়নি</h2>
                    <p class="mt-2 text-sm text-ink/60">অন্য কোনো শব্দ বা ফিল্টার দিয়ে চেষ্টা করে দেখুন।</p>
                    <div class="mt-6"><a href="{{ route('products.index') }}" class="btn btn-primary btn-lg">সব পণ্য দেখুন <x-icon name="arrow" class="size-4" /></a></div>
                </div>
            @else
                <div class="grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.store>
