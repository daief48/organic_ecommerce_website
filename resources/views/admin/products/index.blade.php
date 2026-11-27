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

    <div class="catalog-listhead">
        <p>{{ bn($products->total()) }}টি পণ্য</p>
        @if ($filtered)<a href="{{ route('admin.products.index') }}" class="catalog-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>পণ্য</th><th>ক্যাটাগরি</th><th>দাম</th><th>মজুত</th><th>বিক্রি</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $active = $product->variants->where('is_active', true);
                            $low = $active->contains(fn ($v) => $v->isLowStock());
                        @endphp
                        <tr>
                            <td>
                                <div class="flex min-w-56 items-center gap-3">
                                    <x-product-art :product="$product" class="size-16 shrink-0" emojiClass="text-3xl" />
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-leaf-900 hover:text-leaf-600">{{ $product->name }}</a>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @if ($product->is_featured)<span class="badge badge-yellow"><x-icon name="star" class="size-3" /> বিশেষ</span>@endif
                                            @if ($product->is_seasonal)<span class="badge badge-blue">মৌসুমি</span>@endif
                                            @if ($product->isExpired())<span class="badge badge-red">মেয়াদোত্তীর্ণ</span>@endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category?->name }}</td>
                            <td class="whitespace-nowrap font-semibold">
                                @if ($active->isEmpty())
                                    —
                                @elseif ((float) $active->min('price') === (float) $active->max('price'))
                                    {{ money($active->min('price')) }}
                                @else
                                    {{ money($active->min('price')) }} – {{ money($active->max('price')) }}
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-dot {{ $active->sum('stock') <= 0 ? 'badge-red' : ($low ? 'badge-yellow' : 'badge-green') }}">{{ bn($active->sum('stock')) }}</span>
                                <p class="mt-1 whitespace-nowrap text-xs text-ink/50">{{ bn($active->count()) }}টি ভ্যারিয়েন্ট</p>
                            </td>
                            <td>{{ bn($product->sold_count ?? 0) }}</td>
                            <td><span class="badge {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">{{ $product->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span></td>
                            <td>
                                <div class="catalog-actions">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline btn-sm" aria-label="সম্পাদনা" title="সম্পাদনা"><x-icon name="edit" class="size-4" /></a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="পণ্যটি মুছে ফেলবেন? অর্ডার ইতিহাস থাকলে এটি নিষ্ক্রিয় হবে।">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-catalog-empty title="কোনো পণ্য পাওয়া যায়নি।" icon="box">
                                    @if ($filtered)
                                        <a href="{{ route('admin.products.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>
                                    @else
                                        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন পণ্য</a>
                                    @endif
                                </x-catalog-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $products->links() }}
</x-layouts.admin>
