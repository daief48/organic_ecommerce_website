@php
    $freeAbove = (float) setting('free_delivery_above', '0');

    $slides = $banners->isNotEmpty() ? $banners : collect([new \App\Models\Banner([
        'title' => 'মৌ খামার থেকে সরাসরি', 'highlight' => 'খাঁটি প্রাকৃতিক মধু',
        'subtitle' => 'মধু, ঘি ও প্রাকৃতিক খাবার এখন ঘরে বসেই অর্ডার করুন।', 'button_text' => 'পণ্য দেখুন', 'link' => '/products',
    ])]);

    // only site paths and http(s) links are used from the admin-entered value
    $safeLink = fn (?string $link) => $link && preg_match('~^(https?://|/(?!/))~i', $link)
        ? (str_starts_with($link, '/') ? url($link) : $link)
        : route('products.index');

    // free-licence photos (public/images/hero/sources.json), shown unless a banner has its own picture
    $photos = [['honey-jar', 'কাচের বয়ামে মধু'], ['bee-flower', 'ফুলে বসা মৌমাছি'], ['honey-spoon', 'চামচে তোলা মধু']];

    $trust = [
        ['leaf', 'তাজা ও প্রাকৃতিক', 'খামার ও কৃষকের কাছ থেকে বাছাই করা পণ্য', 'bg-leaf-100 text-leaf-700'],
        ['box', 'নিরাপদ প্যাকেজিং', 'যত্ন করে প্যাক করা, যাতে পথে নষ্ট না হয়', 'bg-sun-100 text-sun-600'],
        ['truck', 'হোম ডেলিভারি', $freeAbove > 0 ? money($freeAbove).' বা তার বেশি অর্ডারে ডেলিভারি ফ্রি' : 'আপনার দরজায় পৌঁছে দিই', 'bg-clay-100 text-clay-600'],
    ];
@endphp
<x-layouts.store>
    <style>
    </style>

    {{-- Hero --}}
    <section class="hero-forest relative overflow-hidden text-white" x-data="{ slide: 0, total: {{ $slides->count() }}, timer: null,
                 play() { clearInterval(this.timer); if (this.total > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) this.timer = setInterval(() => this.slide = (this.slide + 1) % this.total, 6000) },
                 stop() { clearInterval(this.timer) } }"
             x-init="play()" @mouseenter="stop()" @mouseleave="play()">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="12" />
        <div class="bee-flight pointer-events-none absolute z-10 hidden sm:block" aria-hidden="true"><x-bee class="size-14" /></div>
        {{-- [position, size, seconds per round, delay, phone too] --}}
        @foreach ([['left-[4%] top-[8%]', 'size-9', 13, -2, true], ['left-[38%] top-[72%]', 'size-11', 16, -7, false], ['right-[6%] top-[6%]', 'size-8', 11, -4, true], ['right-[18%] top-[78%]', 'size-10', 19, -11, false], ['left-[47%] top-[30%]', 'size-7', 15, -9, false], ['left-[8%] top-[62%]', 'size-8', 17, -5, true]] as [$spot, $size, $seconds, $delay, $onPhone])
            <div class="bee-wander pointer-events-none absolute z-10 {{ $spot }} {{ $onPhone ? '' : 'hidden sm:block' }}" style="animation-duration: {{ $seconds }}s; animation-delay: {{ $delay }}s" aria-hidden="true"><x-bee :class="$size" /></div>
        @endforeach

        <div class="container-page relative grid grid-cols-1 pb-32 pt-10 sm:pt-16 lg:pb-40">
            @foreach ($slides->values() as $i => $banner)
                @php $heading = $i === 0 ? 'h1' : 'h2'; @endphp
                <div class="col-start-1 row-start-1 grid min-w-0 items-center gap-10 transition duration-700 lg:grid-cols-2 {{ $i > 0 ? 'invisible opacity-0' : '' }}"
                     :class="slide === {{ $i }} ? '!visible !opacity-100' : '!invisible !opacity-0 pointer-events-none'">
                    <div class="text-center lg:text-left">
                        <p class="rise glass inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-bold text-leaf-100"><x-leaf class="sway size-4 text-sage" /> {{ shop_name() }}</p>
                        <{{ $heading }} class="rise mt-5 font-display text-3xl leading-snug min-[400px]:text-4xl sm:text-5xl sm:leading-snug lg:text-6xl lg:leading-snug" style="animation-delay: .12s">
                            {{ $banner->title }}
                            @if ($banner->highlight)
                                <span class="text-shimmer block pb-1">{{ $banner->highlight }}</span>
                            @endif
                        </{{ $heading }}>
                        @if ($banner->subtitle)
                            <p class="rise mx-auto mt-4 max-w-xl text-base leading-relaxed text-leaf-100/80 sm:text-lg lg:mx-0" style="animation-delay: .24s">{{ $banner->subtitle }}</p>
                        @endif
                        <div class="rise mt-8 flex flex-wrap justify-center gap-3 lg:justify-start" style="animation-delay: .36s">
                            <a href="{{ $safeLink($banner->link) }}" class="btn btn-accent btn-lg">{{ $banner->button_text ?: 'পণ্য দেখুন' }} <x-icon name="arrow" class="size-4" /></a>
                            <a href="#categories" class="btn btn-lg glass text-white hover:bg-white/20">বিভাগ ঘুরে দেখুন</a>
                        </div>
                        <dl class="rise mt-10 flex justify-center gap-8 lg:justify-start" style="animation-delay: .48s">
                            @foreach ([[$productCount, 'টি পণ্য'], [$categories->count(), 'টি বিভাগ']] as [$number, $unit])
                                <div class="border-l-2 border-sage/50 pl-3 text-left">
                                    <dt class="font-display text-3xl text-sun-300"><span data-count="{{ $number }}">{{ bn($number) }}</span></dt>
                                    <dd class="text-xs text-leaf-100/70">{{ $unit }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <div class="rise relative mx-auto grid aspect-square w-full max-w-xs place-items-center sm:max-w-md" style="animation-delay: .2s">
                        <div class="spin-slow absolute inset-3 rounded-full border-2 border-dashed border-sage/30" aria-hidden="true">
                            @foreach (['left-1/2 top-0 -translate-x-1/2 -translate-y-1/2', 'left-1/2 bottom-0 -translate-x-1/2 translate-y-1/2', 'left-0 top-1/2 -translate-x-1/2 -translate-y-1/2', 'right-0 top-1/2 translate-x-1/2 -translate-y-1/2'] as $spot)
                                <x-leaf class="absolute {{ $spot }} size-7 text-leaf-300" />
                            @endforeach
                        </div>
                        <div class="absolute inset-11 rounded-full bg-gradient-to-br from-white via-leaf-50 to-sage shadow-lift"></div>
                        @if ($banner->image_url)
                            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="animate-float relative aspect-square w-3/4 rounded-full border-8 border-white object-cover shadow-lift">
                        @else
                            <div class="animate-float relative w-3/4">
                                <div class="relative aspect-square overflow-hidden rounded-full border-8 border-white bg-sun-100 shadow-lift">
                                    @foreach ($photos as $n => [$file, $alt])
                                        <img src="{{ asset("images/hero/$file.jpg") }}" alt="{{ $alt }}" class="hero-photo absolute inset-0 size-full object-cover" style="animation-delay: {{ $n * 5 }}s">
                                    @endforeach
                                </div>
                                <div class="absolute -bottom-5 left-1/2 -translate-x-1/2 rounded-2xl bg-white px-4 py-1.5 shadow-lift"><x-logo class="h-12 sm:h-16" /></div>
                            </div>
                        @endif
                        @foreach ([['tile-comb', 'left-0 top-[18%]', '0s'], ['tile-mustard', 'right-1 top-[8%]', '-1.5s'], ['tile-bee', 'right-0 bottom-[22%]', '-3s'], ['tile-dipper', 'left-3 bottom-[10%]', '-4.5s']] as [$tile, $position, $delay])
                            <img src="{{ asset("images/hero/$tile.jpg") }}" alt="" class="animate-float absolute {{ $position }} size-16 rounded-2xl border-4 border-white object-cover shadow-lift sm:size-20" style="animation-delay: {{ $delay }}">
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if ($slides->count() > 1)
                <div class="mt-8 flex justify-center gap-2 lg:justify-start">
                    @foreach ($slides->values() as $i => $banner)
                        <button type="button" class="h-2.5 rounded-full transition-all" :class="slide === {{ $i }} ? 'w-8 bg-sun-300' : 'w-2.5 bg-sage/50'" @click="slide = {{ $i }}" aria-label="ব্যানার {{ bn($i + 1) }}"></button>
                    @endforeach
                </div>
            @endif
        </div>

        <svg class="pointer-events-none absolute inset-x-0 -bottom-px block h-16 w-full text-cream lg:h-24" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true">
            <path fill="currentColor" fill-opacity=".2" d="M0 50C300 100 600 0 900 40s420 30 540 0v60H0Z"/>
            <path fill="currentColor" d="M0 72C280 30 560 100 860 70s440-40 580-10v40H0Z"/>
        </svg>
    </section>

    {{-- Trust cards --}}
    <section class="container-page relative z-10 -mt-14 lg:-mt-20">
        <div class="grid gap-3 md:grid-cols-3 md:gap-5">
            @foreach ($trust as [$icon, $title, $text, $tone])
                <div data-reveal class="trust-card group relative flex items-center gap-4 overflow-hidden rounded-3xl bg-white p-5 shadow-lift transition duration-300 hover:-translate-y-1.5 lg:p-7">
                    <span class="hexagon grid h-16 w-14 shrink-0 place-items-center transition duration-500 group-hover:rotate-[360deg] {{ $tone }}"><x-icon :name="$icon" class="size-7" /></span>
                    <div class="min-w-0">
                        <p class="font-display text-lg text-leaf-900">{{ $title }}</p>
                        <p class="text-sm text-ink/60">{{ $text }}</p>
                    </div>
                    <x-icon :name="$icon" class="absolute -bottom-4 -right-3 size-24 text-leaf-900/[.04] transition duration-500 group-hover:scale-125" />
                </div>
            @endforeach
        </div>
    </section>

    {{-- Moving ribbons: green one with photos, honey one below it running the other way --}}
    @php
        // [word, photo in public/images/ribbon, or icon]
        $ribbon = [['খাঁটি মধু', 'honey', null], ['গাওয়া ঘি', 'ghee', null], ['তাজা সবজি', 'veg', null], ['মৌসুমি ফল', 'fruit', null],
            ['দেশি চাল-ডাল', 'rice', null], ['মসলা ও বাদাম', 'nuts', null], ['নিরাপদ প্যাকেজিং', null, 'box'], ['হোম ডেলিভারি', null, 'truck']];
    @endphp
    <div class="marquee-wrap mt-10 overflow-hidden py-6" aria-hidden="true">
        <div class="ribbon ribbon-green relative -mx-[2%] -rotate-[1deg] py-3">
            <div class="marquee flex w-max">
                @for ($copy = 0; $copy < 2; $copy++)
                    <div class="flex shrink-0">
                        @foreach ($ribbon as [$word, $photo, $icon])
                            <span class="flex items-center whitespace-nowrap pr-3 sm:pr-5">
                                <span class="glass flex items-center gap-3 rounded-full py-1 pl-1 pr-5 text-white transition hover:bg-white/20">
                                    @if ($photo)
                                        <img src="{{ asset("images/ribbon/$photo.jpg") }}" alt="" class="size-10 rounded-full object-cover ring-2 ring-sun-300">
                                    @else
                                        <span class="grid size-10 place-items-center rounded-full bg-sun-400 text-leaf-900"><x-icon :name="$icon" class="size-5" /></span>
                                    @endif
                                    <span class="font-display text-base sm:text-lg">{{ $word }}</span>
                                </span>
                                <x-leaf class="ml-3 size-4 text-sage sm:ml-5" />
                            </span>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
        <div class="ribbon ribbon-honey relative -mx-[2%] mt-2 rotate-[0.5deg] py-2 lg:mt-8">
            <div class="marquee marquee-back flex w-max">
                @for ($copy = 0; $copy < 2; $copy++)
                    <div class="flex shrink-0">
                        @foreach (array_reverse($ribbon) as [$word])
                            <span class="flex items-center gap-8 whitespace-nowrap pr-8 text-sm font-bold text-leaf-900">{{ $word }} <x-leaf class="size-3.5 text-leaf-700" /></span>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- Categories --}}
    @if ($categories->isNotEmpty())
        <section id="categories" class="container-page scroll-mt-24 pt-16 lg:pt-20">
            <div class="text-center">
                <p class="eyebrow">বিভাগসমূহ</p>
                <h2 class="section-title mt-2">কী খুঁজছেন আজ?</h2>
            </div>
            <div class="mt-8 flex flex-wrap justify-center gap-3 sm:gap-4">
                @foreach ($categories as $category)
                    <a data-reveal href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="group relative flex w-[calc(50%-0.375rem)] flex-col items-center overflow-hidden rounded-[2rem] border border-white px-3 pb-4 pt-5 text-center shadow-soft transition duration-300 hover:-translate-y-2 hover:shadow-lift sm:w-40"
                       style="background-color: {{ $category->color }}">
                        <span class="grid size-24 place-items-center overflow-hidden rounded-full bg-white/80 text-4xl shadow-soft ring-4 ring-white transition duration-300 group-hover:ring-sun-300">
                            @if ($category->image_url)
                                <img src="{{ $category->image_url }}" alt="" class="size-full object-cover transition duration-500 group-hover:scale-125" loading="lazy">
                            @else
                                {{ $category->emoji }}
                            @endif
                        </span>
                        <span class="mb-2 mt-3 text-sm font-bold leading-snug text-leaf-900">{{ $category->name }}</span>
                        <span class="mt-auto inline-flex items-center gap-1 rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-leaf-800 transition group-hover:bg-leaf-700 group-hover:text-white">{{ bn($category->products_count) }}টি পণ্য <x-icon name="arrow" class="size-3" /></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="honeycomb-band mt-16 py-14 lg:mt-20 lg:py-20">
            <div class="container-page">
                <div class="text-center">
                    <p class="eyebrow">বাছাই করা</p>
                    <h2 class="section-title mt-2">বিশেষ পণ্য</h2>
                </div>
                <div class="mt-9 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                    @foreach ($featured as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-8 text-center">
                    <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg">সব পণ্য দেখুন ({{ bn($productCount) }}) <x-icon name="arrow" class="size-4" /></a>
                </div>
            </div>
        </section>
    @endif

    {{-- Offers --}}
    @if ($offers->isNotEmpty())
        <section class="hero-forest relative overflow-hidden py-14 lg:py-20">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-leaves :count="8" />
            <x-bee class="sway pointer-events-none absolute right-[8%] top-8 hidden size-14 md:block" />
            <div class="container-page relative">
                <div class="text-center">
                    <p class="eyebrow !text-sun-300">বিশেষ ছাড়</p>
                    <h2 class="section-title mt-2 !text-white">চলমান অফার</h2>
                </div>
                <div class="mt-9 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($offers as $offer)
                        <article data-reveal class="offer-card group relative flex flex-col rounded-[2rem] p-[2px] transition duration-300 hover:-translate-y-2">
                            <div class="flex flex-1 flex-col overflow-hidden rounded-[calc(2rem-2px)] bg-white">
                                <a href="{{ route('products.show', $offer->product) }}" class="relative block">
                                    <x-product-art :product="$offer->product" class="aspect-[4/3] !rounded-none" emojiClass="text-6xl" />
                                    <span class="seal absolute right-3 top-3 grid size-16 place-items-center rounded-full bg-clay-500 text-center font-bold leading-none text-white shadow-lift">
                                        <span><span class="block text-lg">{{ bn($offer->discountPercent()) }}%</span><span class="text-[11px]">ছাড়</span></span>
                                    </span>
                                </a>
                                <div class="flex flex-1 flex-col p-4">
                                    <h3 class="text-base leading-snug"><a href="{{ route('products.show', $offer->product) }}" class="hover:text-leaf-600">{{ $offer->product->name }}</a></h3>
                                    <p class="text-xs text-ink/50">{{ $offer->label }}</p>
                                    <p class="mt-3 flex flex-wrap items-baseline gap-2">
                                        <span class="text-2xl font-bold text-leaf-700">{{ money($offer->price) }}</span>
                                        <del class="text-sm text-ink/40">{{ money($offer->compare_price) }}</del>
                                    </p>
                                    <p class="mt-1 inline-flex self-start rounded-full bg-sun-100 px-3 py-1 text-xs font-bold text-sun-600">সাশ্রয় {{ money($offer->compare_price - $offer->price) }}</p>
                                    <form method="POST" action="{{ route('cart.add') }}" class="mt-auto pt-4">
                                        @csrf
                                        <input type="hidden" name="variant_id" value="{{ $offer->id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button class="btn btn-primary w-full"><x-icon name="cart" class="size-4" /> কার্টে যোগ</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-8 text-center">
                    <a href="{{ route('products.index', ['offer' => 1]) }}" class="btn btn-accent btn-lg">সব অফার <x-icon name="arrow" class="size-4" /></a>
                </div>
            </div>
        </section>
    @endif

    {{-- Popular --}}
    @if ($popular->isNotEmpty())
        <section class="container-page pt-16 lg:pt-20">
            <div class="text-center">
                <p class="eyebrow">সবার পছন্দ</p>
                <h2 class="section-title mt-2">জনপ্রিয় পণ্য</h2>
            </div>
            <div class="mt-10 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                @foreach ($popular as $product)
                    <div class="relative grid">
                        <span class="pointer-events-none absolute -top-4 left-1/2 z-10 grid h-11 w-10 -translate-x-1/2 place-items-center font-display text-lg shadow-soft hexagon {{ $loop->first ? 'bg-sun-400 text-leaf-900' : 'bg-leaf-700 text-white' }}" aria-hidden="true">{{ bn($loop->iteration) }}</span>
                        <x-product-card :product="$product" />
                    </div>
                @endforeach
            </div>
            <div class="mt-8 text-center">
                <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="btn btn-outline">আরও দেখুন <x-icon name="arrow" class="size-4" /></a>
            </div>
        </section>
    @endif

    {{-- How it works --}}
    <section class="container-page pt-16 lg:pt-20">
        <div class="text-center">
            <p class="eyebrow">সহজ অর্ডার</p>
            <h2 class="section-title mt-2">খামার থেকে আপনার ঘরে</h2>
        </div>
        <ol class="relative mt-12 grid gap-x-5 gap-y-12 sm:grid-cols-2 lg:grid-cols-4">
            <li class="step-path absolute inset-x-[12%] -top-px hidden lg:block" aria-hidden="true"></li>
            @foreach ([['cart', 'পছন্দ করুন', 'ওজন বা প্যাকেট বেছে কার্টে যোগ করুন'], ['phone', 'নিশ্চিতকরণ', 'আমরা অর্ডার যাচাই করে নিশ্চিত করি'], ['box', 'যত্নে প্যাকিং', 'নিরাপদভাবে প্যাকেট তৈরি করা হয়'], ['truck', 'ডেলিভারি', 'আপনার ঠিকানায় পৌঁছে যায়']] as $step => [$icon, $title, $text])
                <li data-reveal class="group relative rounded-3xl border border-leaf-100 bg-white px-5 pb-6 pt-14 text-center shadow-soft transition duration-300 hover:-translate-y-2 hover:border-leaf-300 hover:shadow-lift">
                    <span class="hexagon absolute -top-9 left-1/2 grid h-[4.75rem] w-[4.2rem] -translate-x-1/2 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 text-white transition duration-500 group-hover:from-sun-400 group-hover:to-sun-600">
                        <x-icon :name="$icon" class="size-7 transition duration-300 group-hover:scale-110" />
                    </span>
                    <span class="font-display text-5xl leading-none text-leaf-100 transition group-hover:text-sun-300" aria-hidden="true">{{ bn('0'.($step + 1)) }}</span>
                    <h3 class="mt-2 text-lg text-leaf-900">{{ $title }}</h3>
                    <p class="mx-auto mt-1 max-w-56 text-sm text-ink/60">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Reviews --}}
    @if ($reviews->isNotEmpty())
        <section class="honeycomb-band mt-16 py-14 lg:mt-20 lg:py-20">
            <div class="container-page">
                <div class="text-center">
                    <p class="eyebrow">গ্রাহকের কথা</p>
                    <h2 class="section-title mt-2">ক্রেতাদের মতামত</h2>
                    <div class="mt-3 inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-white px-5 py-2 text-sm shadow-soft">
                        <span class="font-display text-2xl text-leaf-800">{{ bn($rating) }}</span>
                        @include('store.partials.stars', ['rating' => $rating])
                        <span class="text-ink/60">({{ bn($reviewCount) }}টি মতামত)</span>
                    </div>
                </div>
                <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($reviews as $review)
                        <figure class="card card-body group relative flex flex-col overflow-hidden hover:-translate-y-1.5 hover:shadow-lift">
                            <span class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-leaf-500 via-sun-400 to-leaf-500" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute right-4 top-2 font-display text-8xl leading-none text-leaf-100 transition duration-300 group-hover:text-sun-300" aria-hidden="true">”</span>
                            @include('store.partials.stars', ['rating' => $review->rating])
                            @if ($review->comment)
                                <blockquote class="relative mt-4 flex-1 text-lg leading-relaxed text-ink/75">{{ $review->comment }}</blockquote>
                            @else
                                <div class="flex-1"></div>
                            @endif
                            <figcaption class="mt-5 flex items-center gap-3 border-t border-dashed border-leaf-200 pt-4">
                                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-gradient-to-br from-sun-300 to-sun-400 font-display text-lg text-leaf-900 ring-4 ring-sun-100">{{ mb_substr($review->user?->name ?? 'গ্রাহক', 0, 1) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold text-leaf-900">{{ $review->user?->name ?? 'গ্রাহক' }}</span>
                                    <a href="{{ route('products.show', $review->product) }}" class="block truncate text-xs text-leaf-500 hover:underline">{{ $review->product->name }}</a>
                                </span>
                                @if ($review->product->image_url)
                                    <img src="{{ $review->product->image_url }}" alt="" class="size-12 shrink-0 rounded-2xl object-cover" loading="lazy">
                                @endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Call to action --}}
    <section class="container-page pt-16 lg:pt-20">
        <div data-reveal class="hero-forest relative overflow-hidden rounded-[2.5rem] px-6 py-12 shadow-lift sm:px-12 sm:py-14">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-leaves :count="8" />
            <div class="relative grid items-center gap-10 lg:grid-cols-[1.4fr_1fr]">
                <div class="text-center lg:text-left">
                    <h2 class="font-display text-3xl leading-snug text-white sm:text-5xl sm:leading-snug">আজই অর্ডার করুন <span class="text-shimmer block">প্রকৃতির স্বাদ</span></h2>
                    <p class="mx-auto mt-3 max-w-xl text-leaf-100/80 lg:mx-0">পছন্দের পণ্য বেছে নিন, অথবা কিছু জানতে চাইলে আমাদের লিখুন।</p>
                    <div class="mt-7 flex flex-wrap justify-center gap-3 lg:justify-start">
                        <a href="{{ route('products.index') }}" class="btn btn-accent btn-lg"><x-icon name="bag" class="size-5" /> কেনাকাটা শুরু করুন</a>
                        <a href="{{ route('contact') }}" class="btn btn-lg glass text-white hover:bg-white/20"><x-icon name="message" class="size-5" /> যোগাযোগ করুন</a>
                    </div>
                </div>
                <div class="relative mx-auto h-56 w-full max-w-sm sm:h-72" aria-hidden="true">
                    <img src="{{ asset('images/hero/honey-spoon.jpg') }}" alt="" loading="lazy" class="animate-float absolute left-0 top-4 size-40 rounded-full border-4 border-white object-cover shadow-lift sm:size-52">
                    <img src="{{ asset('images/hero/bee-flower.jpg') }}" alt="" loading="lazy" class="animate-float absolute bottom-0 right-2 size-36 rounded-full border-4 border-white object-cover shadow-lift sm:size-44" style="animation-delay: -3s">
                    <x-bee class="sway absolute right-8 top-0 size-14" />
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
