@php $filtered = request()->anyFilled(['q', 'category', 'level']); @endphp
<x-layouts.admin title="স্টক ব্যবস্থাপনা">
    <x-slot:actions>
        <a href="{{ route('admin.stock.history') }}" class="btn btn-outline btn-sm"><x-icon name="chart" class="size-4" /> মজুতের ইতিহাস</a>
    </x-slot:actions>

    <div class="catalog-stats">
        <x-catalog-stat label="মোট ভ্যারিয়েন্ট" :value="bn($totalCount)" icon="grid" :href="route('admin.stock.index')" :current="request('level') === null" />
        <x-catalog-stat label="মোট মজুত (ইউনিট)" :value="bn($unitCount)" icon="box" />
        <x-catalog-stat label="কম স্টক" :value="bn($lowCount)" icon="chart" tone="sun" :href="route('admin.stock.index', ['level' => 'low'])" :current="request('level') === 'low'" />
        <x-catalog-stat label="স্টক শেষ" :value="bn($outCount)" icon="close" tone="clay" :href="route('admin.stock.index', ['level' => 'out'])" :current="request('level') === 'out'" />
    </div>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_14rem_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="পণ্য বা ওজন দিয়ে খুঁজুন" aria-label="খুঁজুন">
        <select class="input" name="category" aria-label="ক্যাটাগরি">
            <option value="">সব ক্যাটাগরি</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <select class="input" name="level" aria-label="মজুতের অবস্থা">
            <option value="">সব মজুত</option>
            <option value="low" @selected(request('level') === 'low')>কম স্টক</option>
            <option value="out" @selected(request('level') === 'out')>স্টক শেষ</option>
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="catalog-listhead">
        <p>{{ bn($variants->total()) }}টি ভ্যারিয়েন্ট</p>
        @if ($filtered)<a href="{{ route('admin.stock.index') }}" class="catalog-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    <div x-data="{ open: false, action: '', name: '', current: '', mode: 'add' }" @keydown.escape.window="open = false">
        <div class="card overflow-hidden">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>পণ্য</th><th>ওজন/প্যাকেট</th><th>মজুত</th><th>সীমা</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                    <tbody>
                        @forelse ($variants as $variant)
                            <tr>
                                <td>
                                    <div class="flex min-w-52 items-center gap-3">
                                        <x-product-art :product="$variant->product" class="size-12 shrink-0" emojiClass="text-2xl" />
                                        <div class="min-w-0">
                                            <p class="font-semibold text-leaf-900">{{ $variant->product->name }}</p>
                                            <p class="text-xs text-ink/50">{{ $variant->product->category?->name }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ $variant->label }}
                                    @unless ($variant->is_active && $variant->product->is_active)<span class="badge badge-gray">নিষ্ক্রিয়</span>@endunless
                                </td>
                                <td><span class="catalog-stock {{ $variant->stock <= 0 ? 'catalog-tone-clay' : ($variant->isLowStock() ? 'catalog-tone-sun' : 'catalog-tone-leaf') }}">{{ bn($variant->stock) }}</span></td>
                                <td class="text-ink/60">{{ bn($variant->low_stock_threshold) }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($variant->stock <= 0)
                                        <span class="badge badge-dot badge-red">স্টক শেষ</span>
                                    @elseif ($variant->isLowStock())
                                        <span class="badge badge-dot badge-yellow">কম স্টক</span>
                                    @else
                                        <span class="badge badge-dot badge-green">পর্যাপ্ত</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="catalog-actions">
                                        <button type="button" class="btn btn-primary btn-sm whitespace-nowrap"
                                                data-action="{{ route('admin.stock.adjust', $variant) }}"
                                                data-name="{{ $variant->product->name }} — {{ $variant->label }}"
                                                data-current="{{ bn($variant->stock) }}"
                                                @click="$refs.form.reset(); action = $el.dataset.action; name = $el.dataset.name; current = $el.dataset.current; mode = 'add'; open = true">
                                            <x-icon name="edit" class="size-4" /> সমন্বয়
                                        </button>
                                        <a href="{{ route('admin.stock.history', ['variant' => $variant->id]) }}" class="btn btn-outline btn-sm">ইতিহাস</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-catalog-empty title="কোনো ভ্যারিয়েন্ট পাওয়া যায়নি।" icon="box">
                                        @if ($filtered)<a href="{{ route('admin.stock.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>@endif
                                    </x-catalog-empty>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="open" x-cloak x-transition.opacity data-no-reveal class="fixed inset-0 z-[55] grid place-items-center bg-leaf-900/50 p-4 backdrop-blur-sm" @click.self="open = false">
            <form x-ref="form" method="POST" :action="action" class="card max-h-full w-full max-w-md overflow-y-auto" role="dialog" aria-modal="true">
                @csrf
                <div class="hero-forest flex items-start justify-between gap-3 p-5 text-white">
                    <div class="min-w-0">
                        <h2 class="text-lg">মজুত সমন্বয়</h2>
                        <p class="mt-1 break-words text-sm font-semibold text-sun-300" x-text="name"></p>
                        <p class="mt-2 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-sm">বর্তমান মজুত: <span class="font-bold" x-text="current"></span></p>
                    </div>
                    <button type="button" class="grid size-9 shrink-0 place-items-center rounded-full bg-white/10 transition hover:bg-white/25" @click="open = false" aria-label="বন্ধ করুন"><x-icon name="close" class="size-4" /></button>
                </div>
                <div class="card-body space-y-4">
                    <label class="block"><span class="label">কাজের ধরন</span>
                        <select class="input" name="mode" x-model="mode">
                            <option value="add">মজুত যোগ করুন</option>
                            <option value="remove">মজুত বিয়োগ করুন</option>
                            <option value="set">গণনা অনুযায়ী মোট সংখ্যা বসান</option>
                        </select>
                    </label>
                    <label class="block"><span class="label" x-text="mode === 'set' ? 'নতুন মোট মজুত' : 'পরিমাণ'">পরিমাণ</span>
                        <input class="input" type="number" name="quantity" :min="mode === 'set' ? 0 : 1" max="1000000" required>
                    </label>
                    <label class="block"><span class="label">নোট (ঐচ্ছিক)</span>
                        <input class="input" name="note" maxlength="255" placeholder="যেমন: নতুন চালান, নষ্ট পণ্য">
                    </label>
                    <button class="btn btn-primary w-full"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
                </div>
            </form>
        </div>
    </div>
    {{ $variants->links() }}
</x-layouts.admin>
