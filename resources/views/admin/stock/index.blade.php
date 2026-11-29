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

    <div x-data="{
            open: false, action: '', name: '', current: '', stock: 0, photo: '', mode: 'add', qty: '', token: '', sending: false,
            show(el) {
                this.$refs.form.reset();
                this.action = el.dataset.action; this.name = el.dataset.name; this.current = el.dataset.current;
                this.stock = Number(el.dataset.stock); this.photo = el.dataset.photo; this.mode = 'add'; this.qty = ''; this.open = true;
                // one token per opened form (randomUUID needs https, getRandomValues does not)
                this.token = Array.from(crypto.getRandomValues(new Uint32Array(4)), n => n.toString(16)).join('-'); this.sending = false;
                this.$nextTick(() => this.$refs.qty.focus());
            },
            get result() {
                if (this.qty === '' || this.qty === null) return null;
                const n = Number(this.qty);
                return this.mode === 'set' ? n : this.mode === 'add' ? this.stock + n : this.stock - n;
            },
            bn(n) { return String(n).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]); },
         }" @keydown.escape.window="open = false" @pageshow.window="sending = false">

        @if ($variants->isEmpty())
            <div class="card">
                <x-catalog-empty title="কোনো ভ্যারিয়েন্ট পাওয়া যায়নি।" icon="box">
                    @if ($filtered)<a href="{{ route('admin.stock.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>@endif
                </x-catalog-empty>
            </div>
        @else
            <div class="stk-grid">
                @foreach ($variants->getCollection()->groupBy('product_id') as $group)
                    @php
                        $product = $group->first()->product;
                        $alert = $group->contains(fn ($v) => $v->stock <= 0) ? 'is-out' : ($group->contains(fn ($v) => $v->isLowStock()) ? 'is-low' : '');
                    @endphp
                    <article class="card stk-card {{ $alert }}">
                        <header class="stk-head">
                            <x-product-art :product="$product" class="size-16 shrink-0" emojiClass="text-3xl" />
                            <div class="min-w-0 flex-1">
                                <h3 class="font-bold leading-snug text-leaf-900">{{ $product->name }}</h3>
                                <p class="text-xs text-ink/50">{{ $product->category?->name }}</p>
                            </div>
                            <p class="stk-total"><b>{{ bn((int) $productTotals[$product->id]) }}</b><span>মোট</span></p>
                        </header>
                        <ul>
                            @foreach ($group as $variant)
                                @php
                                    $level = $variant->stock <= 0 ? 'is-out' : ($variant->isLowStock() ? 'is-low' : 'is-ok');
                                    // the bar is full at four times the warning limit
                                    $fill = min(100, round(max(0, $variant->stock) / max(1, $variant->low_stock_threshold * 4) * 100));
                                @endphp
                                <li class="stk-row {{ $level }}">
                                    <div class="min-w-0 flex-1">
                                        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                                            <span class="font-semibold">{{ $variant->label }}</span>
                                            <span class="stk-tag">{{ $variant->stock <= 0 ? 'স্টক শেষ' : ($variant->isLowStock() ? 'কম স্টক' : 'পর্যাপ্ত') }}</span>
                                            @unless ($variant->is_active && $variant->product->is_active)<span class="badge badge-gray">নিষ্ক্রিয়</span>@endunless
                                        </p>
                                        <span class="stk-bar" aria-hidden="true"><span style="width: {{ $fill }}%"></span></span>
                                        <p class="text-xs text-ink/50">সীমা {{ bn($variant->low_stock_threshold) }}</p>
                                    </div>
                                    <p class="stk-count">{{ bn($variant->stock) }}</p>
                                    <div class="stk-actions">
                                        <button type="button" class="btn btn-primary btn-sm whitespace-nowrap"
                                                data-action="{{ route('admin.stock.adjust', $variant) }}"
                                                data-name="{{ $variant->product->name }} — {{ $variant->label }}"
                                                data-current="{{ bn($variant->stock) }}"
                                                data-stock="{{ $variant->stock }}"
                                                data-photo="{{ $variant->product->image_url }}"
                                                @click="show($el)">
                                            <x-icon name="edit" class="size-4" /> সমন্বয়
                                        </button>
                                        <a href="{{ route('admin.stock.history', ['variant' => $variant->id]) }}" class="btn btn-outline btn-sm" aria-label="ইতিহাস: {{ $variant->label }}">ইতিহাস</a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        @endif

        <div x-show="open" x-cloak x-transition.opacity data-no-reveal class="fixed inset-0 z-[55] grid place-items-center bg-leaf-900/50 p-4 backdrop-blur-sm" @click.self="open = false">
            <form x-ref="form" method="POST" :action="action" @submit="sending ? $event.preventDefault() : (sending = true)" class="card max-h-full w-full max-w-md overflow-y-auto" role="dialog" aria-modal="true">
                @csrf
                <input type="hidden" name="submission" :value="token">
                <div class="hero-forest flex items-start gap-3 p-5 text-white">
                    <img x-show="photo" :src="photo || null" alt="" class="size-14 shrink-0 rounded-2xl object-cover">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg">মজুত সমন্বয়</h2>
                        <p class="break-words text-sm font-semibold text-sun-300" x-text="name"></p>
                    </div>
                    <button type="button" class="grid size-9 shrink-0 place-items-center rounded-full bg-white/10 transition hover:bg-white/25" @click="open = false" aria-label="বন্ধ করুন"><x-icon name="close" class="size-4" /></button>
                </div>
                <div class="card-body space-y-4">
                    <dl class="stk-preview">
                        <div><dt>বর্তমান মজুত:</dt><dd x-text="current"></dd></div>
                        <x-icon name="arrow" class="size-5 text-leaf-500" />
                        <div :class="result === null ? '' : (result < 0 ? 'is-bad' : 'is-new')"><dt>হবে</dt><dd x-text="result === null ? '—' : (result < 0 ? '−' : '') + bn(Math.abs(result))">—</dd></div>
                    </dl>
                    <p class="rounded-xl bg-clay-100 px-3 py-2 text-xs font-semibold text-clay-600" x-show="result !== null && result < 0" x-cloak role="alert">মজুতের চেয়ে বেশি বিয়োগ করা যাবে না।</p>

                    <fieldset class="min-w-0">
                        <legend class="label">কাজের ধরন</legend>
                        <div class="stk-modes">
                            @foreach (['add' => ['plus', 'মজুত যোগ করুন'], 'remove' => ['minus', 'মজুত বিয়োগ করুন'], 'set' => ['edit', 'গণনা অনুযায়ী মোট সংখ্যা বসান']] as $value => [$icon, $label])
                                <label class="stk-mode">
                                    <input type="radio" name="mode" value="{{ $value }}" class="sr-only" x-model="mode" @checked($value === 'add')>
                                    <span><x-icon :name="$icon" class="size-4.5" /> {{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div>
                        <label for="stk-qty" class="label" x-text="mode === 'set' ? 'নতুন মোট মজুত' : 'পরিমাণ'">পরিমাণ</label>
                        <input id="stk-qty" x-ref="qty" class="input !text-lg !font-bold" type="number" name="quantity" x-model="qty" :min="mode === 'set' ? 0 : 1" max="1000000" required>
                        <div class="mt-2 flex flex-wrap gap-2" x-show="mode !== 'set'">
                            @foreach ([5, 10, 25, 50] as $step)
                                <button type="button" class="stk-quick" @click="qty = Number(qty || 0) + {{ $step }}">+{{ bn($step) }}</button>
                            @endforeach
                        </div>
                    </div>
                    <label class="block"><span class="label">নোট (ঐচ্ছিক)</span>
                        <input class="input" name="note" maxlength="255" placeholder="যেমন: নতুন চালান, নষ্ট পণ্য">
                    </label>
                    <button class="btn btn-primary w-full" :disabled="sending || (result !== null && result < 0)"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
                </div>
            </form>
        </div>
    </div>
    {{ $variants->links() }}
</x-layouts.admin>
