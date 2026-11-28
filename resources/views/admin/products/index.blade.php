@php $filtered = request()->anyFilled(['q', 'category', 'status', 'flag']); @endphp
<x-layouts.admin title="পণ্য ব্যবস্থাপনা">
    <x-slot:actions>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন পণ্য</a>
    </x-slot:actions>

    <div class="catalog-stats">
        <x-catalog-stat label="মোট পণ্য" :value="bn($stats['total'])" icon="box" :href="route('admin.products.index')" :current="! $filtered" />
        <x-catalog-stat label="সক্রিয় পণ্য" :value="bn($stats['active'])" icon="check" :href="route('admin.products.index', ['status' => 'active'])" :current="request('status') === 'active'" />
        <x-catalog-stat label="কম স্টক" :value="bn($stats['low'])" icon="chart" tone="sun" :href="route('admin.products.index', ['flag' => 'low'])" :current="request('flag') === 'low'" />
        <x-catalog-stat label="মেয়াদোত্তীর্ণ" :value="bn($stats['expired'])" icon="shield" tone="clay" :href="route('admin.products.index', ['flag' => 'expired'])" :current="request('flag') === 'expired'" />
    </div>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_14rem_11rem_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="পণ্যের নাম, স্লাগ বা উৎস" aria-label="খুঁজুন">
        <select class="input" name="category" aria-label="ক্যাটাগরি">
            <option value="">সব ক্যাটাগরি</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            <option value="active" @selected(request('status') === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(request('status') === 'inactive')>নিষ্ক্রিয়</option>
        </select>
        <select class="input" name="flag" aria-label="বিশেষ ফিল্টার">
            <option value="">সব পণ্য</option>
            @foreach (['featured' => 'বিশেষ পণ্য', 'seasonal' => 'মৌসুমি', 'low' => 'কম স্টক', 'expired' => 'মেয়াদোত্তীর্ণ'] as $value => $label)
                <option value="{{ $value }}" @selected(request('flag') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    {{-- one tap category filter; keeps the other filters --}}
    <nav class="prod-chips" aria-label="ক্যাটাগরি অনুযায়ী দেখুন">
        <a href="{{ route('admin.products.index', request()->except('category', 'page')) }}" class="prod-chip {{ request('category') ? '' : 'is-active' }}">সব ক্যাটাগরি</a>
        @foreach ($categories as $id => $name)
            <a href="{{ route('admin.products.index', ['category' => $id] + request()->except('page')) }}" @class(['prod-chip', 'is-active' => (string) request('category') === (string) $id]) @if ((string) request('category') === (string) $id) aria-current="true" @endif>{{ $name }}</a>
        @endforeach
    </nav>

    <div class="catalog-listhead">
        <p>{{ bn($products->total()) }}টি পণ্য</p>
        @if ($filtered)<a href="{{ route('admin.products.index') }}" class="catalog-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    @if ($products->isEmpty())
        <div class="card">
            <x-catalog-empty title="কোনো পণ্য পাওয়া যায়নি।" icon="box">
                @if ($filtered)
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>
                @else
                    <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন পণ্য</a>
                @endif
            </x-catalog-empty>
        </div>
    @else
        <div class="prod-grid">
            @foreach ($products as $product)
                @php
                    $active = $product->variants->where('is_active', true);
                    $stock = $active->sum('stock');
                    $low = $active->contains(fn ($v) => $v->isLowStock());
                    $tone = $stock <= 0 ? 'is-out' : ($low ? 'is-low' : 'is-ok');
                @endphp
                <article @class(['card prod-card group', 'is-off' => ! $product->is_active])>
                    <div class="prod-photo">
                        <a href="{{ route('admin.products.edit', $product) }}" tabindex="-1" aria-hidden="true">
                            <x-product-art :product="$product" class="aspect-[4/3] w-full !rounded-none" emojiClass="text-6xl" />
                        </a>
                        <div class="prod-flags">
                            @if ($product->is_featured)<span class="badge badge-yellow"><x-icon name="star" class="size-3" /> বিশেষ</span>@endif
                            @if ($product->is_seasonal)<span class="badge badge-blue">মৌসুমি</span>@endif
                            @if ($product->isExpired())<span class="badge badge-red">মেয়াদোত্তীর্ণ</span>@endif
                        </div>
                        <span class="prod-state badge badge-dot {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">{{ $product->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                    </div>

                    <div class="prod-body">
                        <p class="text-xs font-semibold text-leaf-600">{{ $product->category?->name }}</p>
                        <h3 class="prod-name"><a href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a></h3>
                        <p class="mt-1 font-display text-lg text-leaf-900">
                            @if ($active->isEmpty())
                                —
                            @elseif ((float) $active->min('price') === (float) $active->max('price'))
                                {{ money($active->min('price')) }}
                            @else
                                {{ money($active->min('price')) }} – {{ money($active->max('price')) }}
                            @endif
                        </p>

                        <ul class="prod-variants" aria-label="ভ্যারিয়েন্ট অনুযায়ী মজুত">
                            @forelse ($active as $variant)
                                <li @class(['is-out' => $variant->stock <= 0, 'is-low' => $variant->stock > 0 && $variant->isLowStock()])>{{ $variant->label }} <b>{{ bn($variant->stock) }}</b></li>
                            @empty
                                <li class="is-out">সক্রিয় ভ্যারিয়েন্ট নেই</li>
                            @endforelse
                        </ul>

                        <dl class="prod-figures">
                            <div class="{{ $tone }}"><dt>{{ $stock <= 0 ? 'স্টক শেষ' : ($low ? 'কম স্টক' : 'মজুত') }}</dt><dd>{{ bn($stock) }}</dd></div>
                            <div><dt>বিক্রি</dt><dd>{{ bn($product->sold_count ?? 0) }}</dd></div>
                        </dl>
                    </div>

                    <div class="prod-actions">
                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-primary btn-sm flex-1"><x-icon name="edit" class="size-4" /> সম্পাদনা</a>
                        @if ($product->is_active && $product->category?->is_active)
                            <a href="{{ route('products.show', $product) }}" target="_blank" class="btn btn-outline btn-sm" aria-label="দোকানে দেখুন" title="দোকানে দেখুন"><x-icon name="eye" class="size-4" /></a>
                        @endif
                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="পণ্যটি মুছে ফেলবেন? অর্ডার ইতিহাস থাকলে এটি নিষ্ক্রিয় হবে।">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    {{ $products->links() }}
</x-layouts.admin>
