@php
    $filtered = $filters['q'] !== '' || $filters['category'] !== '' || $filters['min'] !== null || $filters['max'] !== null || $filters['stock'] || $filters['offer'];
    $title = $current?->name ?? 'সব পণ্য';
@endphp
<x-layouts.store :title="$title">
    <section class="hero-forest relative overflow-hidden text-white">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="8" />
        <div class="rise container-page relative py-10 sm:py-14">
            <nav class="text-xs text-leaf-100/70" aria-label="ব্রেডক্রাম্ব">
                <a href="{{ route('home') }}" class="hover:text-sun-300">হোম</a> /
                <a href="{{ route('products.index') }}" class="hover:text-sun-300">পণ্য</a>@if ($current) / {{ $current->name }}@endif
            </nav>
            <h1 class="mt-2 font-display text-3xl leading-snug sm:text-4xl">@if ($current)<span aria-hidden="true">{{ $current->emoji }}</span> @endif{{ $title }}</h1>
            @if ($current?->description)<p class="mt-2 max-w-2xl text-sm text-leaf-100/75">{{ $current->description }}</p>@endif
        </div>
    </section>

    <div class="container-page grid grid-cols-1 items-start gap-6 py-8 lg:grid-cols-[17rem_minmax(0,1fr)]">
        {{-- Sidebar. The sort select outside belongs to this form through form="filters". --}}
        <div x-data="{ open: false }">
            <button type="button" class="btn btn-outline w-full lg:hidden" @click="open = !open" :aria-expanded="open">
                <x-icon name="settings" class="size-4" /> ফিল্টার <span x-text="open ? '▲' : '▼'">▼</span>
            </button>
            <form id="filters" method="GET" action="{{ route('products.index') }}" class="card card-body mt-3 hidden space-y-6 lg:mt-0 lg:block" :class="open && '!block'">
                <div>
                    <label for="q" class="label">খুঁজুন</label>
                    <input id="q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" class="input" placeholder="পণ্যের নাম...">
                </div>
                <fieldset>
                    <legend class="label">বিভাগ</legend>
                    <div class="space-y-1">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl px-2 py-1.5 text-sm hover:bg-leaf-50">
                            <input type="radio" name="category" value="" class="accent-leaf-700" @checked(! $current) onchange="this.form.requestSubmit()"> সব বিভাগ
                        </label>
                        @foreach ($categories as $category)
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl px-2 py-1.5 text-sm hover:bg-leaf-50">
                                <input type="radio" name="category" value="{{ $category->slug }}" class="accent-leaf-700" @checked($current?->id === $category->id) onchange="this.form.requestSubmit()">
                                <span class="flex-1">{{ $category->emoji }} {{ $category->name }}</span>
                                <span class="text-xs text-ink/40">{{ bn($category->products_count) }}</span>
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
                <div class="space-y-3">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium"><input type="checkbox" name="stock" value="1" class="checkbox" @checked($filters['stock'])> শুধু স্টকে আছে</label>
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium"><input type="checkbox" name="offer" value="1" class="checkbox" @checked($filters['offer'])> শুধু অফারের পণ্য</label>
                </div>
                <div class="flex flex-col gap-2">
                    <button class="btn btn-primary">ফিল্টার প্রয়োগ করুন</button>
                    @if ($filtered)<a href="{{ route('products.index') }}" class="btn btn-outline">সব মুছে ফেলুন</a>@endif
                </div>
            </form>
        </div>

        {{-- Results --}}
        <div class="min-w-0">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink/60">{{ bn($products->total()) }}টি পণ্য পাওয়া গেছে @if ($filters['q'] !== '')— “{{ $filters['q'] }}”@endif</p>
                <label class="flex items-center gap-2 text-sm font-semibold text-leaf-900">সাজান
                    <select name="sort" form="filters" class="input !w-auto" onchange="this.form.requestSubmit()">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            @if ($products->isEmpty())
                <div class="card card-body py-16 text-center">
                    <p class="text-6xl" aria-hidden="true">🐝</p>
                    <h2 class="mt-4 font-display text-2xl text-leaf-900">কোনো পণ্য পাওয়া যায়নি</h2>
                    <p class="mt-2 text-sm text-ink/60">অন্য কোনো শব্দ বা ফিল্টার দিয়ে চেষ্টা করে দেখুন।</p>
                    <div class="mt-6"><a href="{{ route('products.index') }}" class="btn btn-primary">সব পণ্য দেখুন</a></div>
                </div>
            @else
                <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.store>
