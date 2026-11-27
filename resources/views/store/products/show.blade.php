@php
    $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    $season = $product->is_seasonal && $product->season_start_month && $product->season_end_month
        ? ($months[$product->season_start_month] ?? '').' – '.($months[$product->season_end_month] ?? '')
        : null;

    $blocked = match (true) {
        $product->isExpired() => 'এই পণ্যের মেয়াদ শেষ হয়ে গেছে, তাই এখন অর্ডার নেওয়া হচ্ছে না।',
        ! $product->isInSeason() => 'এখন এই পণ্যের মৌসুম নয়। মৌসুম: '.$season.'।',
        default => null,
    };

    $options = $product->activeVariants->map(fn ($v) => [
        'id' => $v->id,
        'label' => $v->label,
        'price' => money($v->price),
        'compare' => $v->discountPercent() ? money($v->compare_price) : '',
        'discount' => $v->discountPercent() ? bn($v->discountPercent()).'% ছাড়' : '',
        'stock' => $v->stock,
        'max' => max(0, min($v->stock, \App\Services\Cart::MAX_QTY)),
        'status' => $v->stock <= 0 ? 'স্টক শেষ' : ($v->isLowStock() ? 'মাত্র '.bn($v->stock).'টি বাকি' : 'স্টকে আছে'),
        'tone' => $v->stock <= 0 ? 'badge-red' : ($v->isLowStock() ? 'badge-yellow' : 'badge-green'),
    ])->values();

    $selected = $product->default_variant;
    $initial = $selected ? $options->firstWhere('id', $selected->id) : null;

    $facts = array_filter([
        ['📍', 'উৎপাদনস্থল', $product->origin],
        ['🌾', 'সংগ্রহের তারিখ', $product->harvest_date ? bn_date($product->harvest_date) : null],
        ['⏳', 'মেয়াদ', $product->expiry_date ? bn_date($product->expiry_date) : null],
        ['🫙', 'সংরক্ষণ পদ্ধতি', $product->storage_instructions],
        ['📅', 'মৌসুম', $season],
        ['📜', 'সনদ সম্পর্কিত তথ্য', $product->certificate_info],
    ], fn ($fact) => filled($fact[2]));

    $stars = $reviews->countBy('rating');
@endphp
<x-layouts.store :title="$product->name">
    <div class="container-page py-5 sm:py-8">
        <nav class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink/50" aria-label="ব্রেডক্রাম্ব">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1 hover:text-leaf-700"><x-icon name="home" class="size-3.5" /> হোম</a> /
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-leaf-700">{{ $product->category->name }}</a> /
            <span class="font-semibold text-leaf-800">{{ $product->name }}</span>
        </nav>

        <div class="mt-4 grid grid-cols-1 items-start gap-8 lg:grid-cols-2 lg:gap-12">
            <div class="lg:sticky lg:top-28">
                <div class="shop-gallery rise group relative">
                    <x-product-art :product="$product" class="aspect-square !rounded-[1.6rem]" emojiClass="text-[8rem] sm:text-[12rem]" />
                    <span class="hexagon pointer-events-none absolute -left-2 -top-3 h-14 w-12 bg-sun-400 sm:-left-4 sm:h-16 sm:w-14" aria-hidden="true"></span>
                    <x-leaf class="sway pointer-events-none absolute -bottom-3 -right-1 size-14 text-leaf-500 sm:-right-3 sm:size-20" />
                    <x-bee class="sway pointer-events-none absolute right-4 top-4 size-11" />
                </div>
            </div>

            <div class="min-w-0">
                <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="badge badge-green">{{ $product->category->emoji }} {{ $product->category->name }}</a>
                <h1 class="mt-3 break-words font-display text-3xl leading-snug text-leaf-900 sm:text-4xl sm:leading-snug">{{ $product->name }}</h1>
                <a href="#reviews" class="mt-2 inline-flex flex-wrap items-center gap-2 rounded-full bg-white px-4 py-1.5 text-sm text-ink/60 shadow-soft hover:text-leaf-700">
                    @include('store.partials.stars', ['rating' => $average])
                    <span>{{ $reviews->isEmpty() ? 'এখনো মতামত নেই' : bn($average).' ('.bn($reviews->count()).'টি মতামত)' }}</span>
                </a>
                @if ($product->short_description)<p class="mt-4 leading-relaxed text-ink/70">{{ $product->short_description }}</p>@endif

                @if ($blocked)
                    <div class="mt-5 rounded-2xl border border-clay-100 bg-clay-100/60 px-4 py-3 text-sm font-medium text-clay-600" role="alert">{{ $blocked }}</div>
                @endif

                @if ($initial)
                    {{-- not a .card: the scroll reveal transform would trap the fixed phone buy bar inside it --}}
                    <form method="POST" action="{{ route('cart.add') }}" class="shop-buybox mt-6"
                          x-data="{ options: {{ \Illuminate\Support\Js::from($options) }}, id: '{{ $selected->id }}', qty: 1, bar: false,
                                    get v() { return this.options.find(o => String(o.id) === String(this.id)) },
                                    step(by) { this.qty = Math.min(Math.max((parseInt(this.qty) || 1) + by, 1), Math.max(this.v.max, 1)) } }"
                          @if (! $blocked) @scroll.window.passive="bar = $refs.actions.getBoundingClientRect().bottom < 80 && window.scrollY + window.innerHeight < document.documentElement.scrollHeight - 240" @endif>
                        @csrf
                        <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-gradient-to-r from-leaf-50 to-sun-100/60 px-4 py-3">
                            <span class="font-display text-3xl text-leaf-700 sm:text-4xl" x-text="v.price">{{ $initial['price'] }}</span>
                            <del class="text-lg text-ink/40" x-show="v.compare" x-text="v.compare" @style(['display: none' => ! $initial['compare']])>{{ $initial['compare'] }}</del>
                            <span class="badge bg-clay-500 text-white" x-show="v.discount" x-text="v.discount" @style(['display: none' => ! $initial['discount']])>{{ $initial['discount'] }}</span>
                            @unless ($blocked)
                                <span class="badge badge-dot ml-auto {{ $initial['tone'] }}" :class="v.tone" x-text="v.status">{{ $initial['status'] }}</span>
                            @endunless
                        </div>

                        <fieldset class="mt-5">
                            <legend class="label">ওজন / প্যাকেট বেছে নিন</legend>
                            <div class="shop-weights">
                                @foreach ($product->activeVariants as $variant)
                                    <label class="choice shop-weight">
                                        <input type="radio" name="variant_id" value="{{ $variant->id }}" class="sr-only" x-model="id" @change="qty = 1" @checked($variant->id === $selected->id)>
                                        <span class="choice-tick" aria-hidden="true"><x-icon name="check" class="size-3.5" /></span>
                                        <span class="block text-sm font-bold text-leaf-900">{{ $variant->label }}</span>
                                        <span class="block text-xs font-semibold {{ $variant->stock > 0 ? 'text-ink/55' : 'text-clay-600' }}">{{ $variant->stock > 0 ? money($variant->price) : 'স্টক শেষ' }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        @if (! $blocked)
                            <div x-ref="actions">
                                <div class="mt-5 flex flex-wrap items-center gap-3">
                                    <div class="flex items-center rounded-full border-2 border-leaf-100 bg-white">
                                        <button type="button" class="grid size-11 place-items-center rounded-full text-leaf-800 hover:bg-leaf-100" @click="step(-1)" aria-label="পরিমাণ কমান"><x-icon name="minus" class="size-4" /></button>
                                        <input type="number" name="quantity" value="1" min="1" max="{{ max($initial['max'], 1) }}" :max="Math.max(v.max, 1)" x-model="qty" class="w-14 border-0 bg-transparent text-center font-bold outline-none" aria-label="পরিমাণ">
                                        <button type="button" class="grid size-11 place-items-center rounded-full text-leaf-800 hover:bg-leaf-100" @click="step(1)" aria-label="পরিমাণ বাড়ান"><x-icon name="plus" class="size-4" /></button>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-lg min-w-52 flex-1 whitespace-nowrap" :disabled="v.stock <= 0" @disabled($initial['stock'] <= 0)>
                                        <x-icon name="cart" class="size-5" /> <span x-text="v.stock > 0 ? 'কার্টে যোগ করুন' : 'স্টক শেষ'">{{ $initial['stock'] > 0 ? 'কার্টে যোগ করুন' : 'স্টক শেষ' }}</span>
                                    </button>
                                </div>
                                <button type="submit" name="buy_now" value="1" class="btn btn-accent btn-lg mt-3 w-full" x-show="v.stock > 0" @style(['display: none' => $initial['stock'] <= 0])>এখনই কিনুন</button>
                            </div>

                            {{-- phones: appears once the buttons above have scrolled away, submits this same form --}}
                            <div class="no-print fixed inset-x-2 bottom-2 z-50 flex items-center gap-2 rounded-full bg-white p-2 pl-4 shadow-lift ring-1 ring-leaf-200 lg:hidden" x-show="bar" x-cloak x-transition>
                                <p class="min-w-0 flex-1 leading-tight">
                                    <span class="block truncate text-[11px] font-semibold text-ink/50" x-text="v.label">{{ $initial['label'] }}</span>
                                    <span class="block whitespace-nowrap font-display text-lg text-leaf-800" x-text="v.price">{{ $initial['price'] }}</span>
                                </p>
                                <button type="submit" class="btn btn-primary !px-3.5" :disabled="v.stock <= 0" aria-label="কার্টে যোগ করুন">
                                    <x-icon name="cart" class="size-4" /> <span class="whitespace-nowrap" x-text="v.stock > 0 ? 'কার্টে' : 'স্টক শেষ'">কার্টে</span>
                                </button>
                                <button type="submit" name="buy_now" value="1" class="btn btn-accent whitespace-nowrap !px-3.5" x-show="v.stock > 0">এখনই কিনুন</button>
                            </div>
                        @else
                            <button type="button" class="btn btn-primary btn-lg mt-5 w-full" disabled>এখন অর্ডার করা যাচ্ছে না</button>
                        @endif
                    </form>
                @else
                    <div class="card card-body mt-6 text-center text-sm text-ink/60">এই পণ্যটি এখন বিক্রির জন্য নেই।</div>
                @endif

                <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="mt-4">
                    @csrf
                    <button class="btn btn-outline w-full sm:w-auto {{ $wished ? '!text-clay-600' : '' }}">
                        <x-icon name="heart" class="size-4 {{ $wished ? 'fill-current' : '' }}" />
                        {{ $wished ? 'পছন্দের তালিকা থেকে সরান' : 'পছন্দের তালিকায় রাখুন' }}
                    </button>
                </form>

                <ul class="mt-6 grid grid-cols-3 gap-2 text-center text-xs font-semibold text-leaf-900 sm:gap-3">
                    @foreach ([['leaf', 'তাজা পণ্য'], ['box', 'নিরাপদ প্যাকেজিং'], ['truck', 'হোম ডেলিভারি']] as [$icon, $text])
                        <li class="flex flex-col items-center gap-2 rounded-3xl border border-leaf-100 bg-white px-1.5 py-3 shadow-soft">
                            <span class="hexagon grid h-11 w-10 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 text-white"><x-icon :name="$icon" class="size-5" /></span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <section class="honeycomb-band mt-8 py-12 lg:py-16">
        <div class="container-page grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
            <div class="card overflow-hidden">
                <span class="block h-1.5 bg-gradient-to-r from-leaf-500 via-sun-400 to-leaf-500" aria-hidden="true"></span>
                <div class="card-body">
                    <h2 class="flex items-center gap-3 font-display text-2xl text-leaf-900">
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-leaf-100 text-leaf-700"><x-icon name="box" class="size-5" /></span>
                        পণ্যের বিবরণ
                    </h2>
                    <p class="mt-4 whitespace-pre-line break-words leading-relaxed text-ink/70">{{ $product->description ?: ($product->short_description ?: 'বিবরণ শিগগিরই যোগ করা হবে।') }}</p>
                </div>
            </div>

            <div class="card overflow-hidden">
                <span class="block h-1.5 bg-gradient-to-r from-sun-400 via-leaf-500 to-sun-400" aria-hidden="true"></span>
                <div class="card-body">
                    <h2 class="flex items-center gap-3 font-display text-2xl text-leaf-900">
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-sun-100 text-sun-600"><x-icon name="leaf" class="size-5" /></span>
                        অর্গানিক তথ্য
                    </h2>
                    @if ($facts)
                        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($facts as [$emoji, $label, $value])
                                <div class="flex gap-3 rounded-2xl border border-leaf-100 bg-leaf-50/60 p-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-white shadow-soft" aria-hidden="true">{{ $emoji }}</span>
                                    <div class="min-w-0">
                                        <dt class="text-xs font-semibold text-ink/50">{{ $label }}</dt>
                                        <dd class="break-words text-sm font-semibold text-leaf-900">{{ $value }}</dd>
                                    </div>
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p class="mt-4 text-sm text-ink/60">তথ্য শিগগিরই যোগ করা হবে।</p>
                    @endif
                    @if ($product->certificate_url)
                        <a href="{{ $product->certificate_url }}" target="_blank" rel="noopener" class="mt-4 inline-block">
                            <img src="{{ $product->certificate_url }}" alt="{{ $product->name }} — সনদ" class="max-h-48 rounded-2xl border border-leaf-100 shadow-soft" loading="lazy">
                            <span class="mt-1 block text-xs font-semibold text-leaf-600">সনদটি বড় করে দেখুন</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section id="reviews" class="container-page scroll-mt-24 pt-14 lg:pt-16">
        <div class="text-center">
            <p class="eyebrow">গ্রাহকের কথা</p>
            <h2 class="section-title mt-2">ক্রেতাদের মতামত</h2>
        </div>
        <div class="mt-8 grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <div class="min-w-0 space-y-4">
                @if ($reviews->isNotEmpty())
                    <div class="card card-body flex flex-col items-center gap-5 sm:flex-row sm:gap-8">
                        <div class="shrink-0 text-center">
                            <p class="font-display text-6xl leading-tight text-leaf-900">{{ bn(number_format($average, 1)) }}</p>
                            @include('store.partials.stars', ['rating' => $average])
                            <p class="mt-1 text-sm text-ink/60">{{ bn($reviews->count()) }}টি মতামতের গড়</p>
                        </div>
                        <ul class="w-full min-w-0 flex-1 space-y-1.5">
                            @for ($i = 5; $i >= 1; $i--)
                                <li class="flex items-center gap-2 text-xs font-semibold text-ink/55">
                                    <span class="flex w-8 items-center gap-1">{{ bn($i) }} <x-icon name="star" class="size-3 fill-current text-sun-400" /></span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-leaf-50">
                                        <span class="grow-x block h-full rounded-full bg-gradient-to-r from-leaf-500 to-sun-400" style="width: {{ round($stars->get($i, 0) / $reviews->count() * 100) }}%"></span>
                                    </span>
                                    <span class="w-7 text-right">{{ bn($stars->get($i, 0)) }}</span>
                                </li>
                            @endfor
                        </ul>
                    </div>
                @endif
                @forelse ($reviews as $review)
                    <article class="card card-body relative overflow-hidden">
                        <span class="pointer-events-none absolute right-4 top-2 font-display text-7xl leading-none text-leaf-100" aria-hidden="true">”</span>
                        <div class="relative flex items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-sun-300 to-sun-400 font-display text-lg text-leaf-900 ring-4 ring-sun-100" aria-hidden="true">{{ mb_substr($review->user?->name ?? 'গ্রাহক', 0, 1) }}</span>
                            <div class="min-w-0">
                                <p class="break-words font-bold text-leaf-900">{{ $review->user?->name ?? 'গ্রাহক' }}</p>
                                <p class="text-xs text-ink/50">{{ bn_date($review->created_at) }}</p>
                            </div>
                        </div>
                        <div class="mt-3">@include('store.partials.stars', ['rating' => $review->rating])</div>
                        @if ($review->comment)<p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-ink/70">{{ $review->comment }}</p>@endif
                    </article>
                @empty
                    <div class="card card-body py-10 text-center text-sm text-ink/60">
                        <x-bee class="sway mx-auto mb-3 size-12" />
                        এই পণ্যে এখনো কোনো মতামত নেই।
                    </div>
                @endforelse
            </div>

            <div class="card overflow-hidden lg:sticky lg:top-28">
                <div class="hero-forest flex items-center gap-3 px-5 py-4 text-white sm:px-6">
                    <x-icon name="message" class="size-5 text-sun-300" />
                    <h3 class="font-display text-lg">{{ ! $canReview ? 'মতামত দিতে চান?' : ($myReview ? 'আপনার মতামত পরিবর্তন করুন' : 'আপনার মতামত দিন') }}</h3>
                </div>
                <div class="card-body">
                    @if ($canReview)
                        @if ($myReview && ! $myReview->is_approved)
                            <p class="mb-4"><span class="badge badge-yellow">অনুমোদনের অপেক্ষায়</span></p>
                        @endif
                        <form method="POST" action="{{ route('reviews.store', $product) }}" class="space-y-4" x-data="{ rating: {{ (int) old('rating', $myReview?->rating ?? 5) }} }">
                            @csrf
                            <fieldset>
                                <legend class="label">রেটিং</legend>
                                <div class="flex gap-1">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <label class="cursor-pointer rounded-lg transition hover:scale-110 focus-within:ring-4 focus-within:ring-leaf-100">
                                            <input type="radio" name="rating" value="{{ $i }}" class="sr-only" x-model.number="rating" @checked((int) old('rating', $myReview?->rating ?? 5) === $i)>
                                            <span class="sr-only">{{ bn($i) }} তারা</span>
                                            <span :class="rating >= {{ $i }} ? 'text-sun-400' : 'text-leaf-200'"><x-icon name="star" class="size-8 fill-current" /></span>
                                        </label>
                                    @endfor
                                </div>
                                @error('rating')<p class="error">{{ $message }}</p>@enderror
                            </fieldset>
                            <x-field name="comment" type="textarea" label="মন্তব্য" :value="$myReview?->comment" placeholder="পণ্যটি কেমন লাগল?" maxlength="1000" />
                            <button class="btn btn-primary w-full">জমা দিন</button>
                            @if ($myReview)<p class="text-xs text-ink/50">পরিবর্তন করলে মতামতটি আবার অনুমোদনের জন্য যাবে।</p>@endif
                        </form>
                    @else
                        <p class="text-sm leading-relaxed text-ink/60">পণ্যটি কিনে অর্ডার সম্পন্ন হওয়া গ্রাহকেরাই কেবল মতামত দিতে পারেন।</p>
                        @guest<a href="{{ route('login') }}" class="btn btn-outline mt-4">লগইন করুন</a>@endguest
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="container-page pt-14 lg:pt-16">
            <div class="text-center">
                <p class="eyebrow">আরও পণ্য</p>
                <h2 class="section-title mt-2">আরও দেখতে পারেন</h2>
            </div>
            <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                @foreach ($related as $item)
                    <x-product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.store>
