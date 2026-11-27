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
        .hexagon { clip-path: polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0 75%, 0 25%); }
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

    {{-- Trust strip --}}
    <section class="container-page relative z-10 -mt-14 lg:-mt-20">
        <div class="card grid divide-y divide-leaf-100 md:grid-cols-3 md:divide-x md:divide-y-0">
            @foreach ($trust as [$icon, $title, $text, $tone])
                <div class="flex items-center gap-4 p-5 lg:p-7">
                    <span class="pop grid size-14 shrink-0 place-items-center rounded-2xl {{ $tone }}"><x-icon :name="$icon" class="size-7" /></span>
                    <div>
                        <p class="font-bold text-leaf-900">{{ $title }}</p>
                        <p class="text-sm text-ink/60">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Moving ribbon --}}
    <div class="marquee-wrap mt-12 overflow-hidden bg-leaf-700 py-3 text-white shadow-soft" aria-hidden="true">
        <div class="marquee flex w-max">
            @for ($copy = 0; $copy < 2; $copy++)
                <div class="flex shrink-0">
                    @foreach (['খাঁটি মধু', 'গাওয়া ঘি', 'তাজা সবজি', 'মৌসুমি ফল', 'দেশি চাল-ডাল', 'মসলা ও বাদাম', 'নিরাপদ প্যাকেজিং', 'হোম ডেলিভারি'] as $word)
                        <span class="flex items-center gap-6 whitespace-nowrap pr-6 font-display text-lg">{{ $word }} <x-leaf class="size-4 text-sage" /></span>
                    @endforeach
                </div>
            @endfor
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
                       class="group flex w-[calc(50%-0.375rem)] flex-col items-center rounded-3xl border border-white p-4 text-center shadow-soft transition duration-300 hover:-translate-y-1.5 hover:shadow-lift sm:w-40"
                       style="background-color: {{ $category->color }}">
                        <span class="grid size-20 place-items-center overflow-hidden rounded-full bg-white/80 text-4xl transition duration-300 group-hover:rotate-6 group-hover:scale-110">
                            @if ($category->image_url)
                                <img src="{{ $category->image_url }}" alt="" class="size-full object-cover" loading="lazy">
                            @else
                                {{ $category->emoji }}
                            @endif
                        </span>
                        <span class="mt-3 text-sm font-bold leading-snug text-leaf-900">{{ $category->name }}</span>
                        <span class="mt-1 text-xs text-ink/55">{{ bn($category->products_count) }}টি পণ্য</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="container-page pt-16 lg:pt-20">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="eyebrow">বাছাই করা</p>
                    <h2 class="section-title mt-2">বিশেষ পণ্য</h2>
                </div>
                <a href="{{ route('products.index') }}" class="btn btn-outline btn-sm">সব পণ্য ({{ bn($productCount) }}) <x-icon name="arrow" class="size-3.5" /></a>
            </div>
            <div class="mt-7 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                @foreach ($featured as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Offers --}}
    @if ($offers->isNotEmpty())
        <section class="relative mt-16 overflow-hidden bg-leaf-900 py-14 lg:mt-20">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-leaves :count="8" />
            <div class="container-page relative">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="eyebrow !text-sun-300">বিশেষ ছাড়</p>
                        <h2 class="section-title mt-2 !text-white">চলমান অফার</h2>
                    </div>
                    <a href="{{ route('products.index', ['offer' => 1]) }}" class="btn btn-accent btn-sm">সব অফার <x-icon name="arrow" class="size-3.5" /></a>
                </div>
                <div class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($offers as $offer)
                        <article data-reveal class="group flex gap-4 rounded-3xl bg-white p-3 shadow-lift">
                            <a href="{{ route('products.show', $offer->product) }}" class="shrink-0">
                                <x-product-art :product="$offer->product" class="h-full w-24 sm:w-28" emojiClass="text-5xl" />
                            </a>
                            <div class="flex min-w-0 flex-1 flex-col items-start py-1">
                                <span class="badge bg-clay-500 text-white">{{ bn($offer->discountPercent()) }}% ছাড়</span>
                                <h3 class="mt-1.5 text-sm leading-snug"><a href="{{ route('products.show', $offer->product) }}" class="hover:text-leaf-600">{{ $offer->product->name }}</a></h3>
                                <p class="text-xs text-ink/50">{{ $offer->label }}</p>
                                <p class="mt-auto pt-1"><span class="text-lg font-bold text-leaf-700">{{ money($offer->price) }}</span> <del class="text-xs text-ink/40">{{ money($offer->compare_price) }}</del></p>
                                <form method="POST" action="{{ route('cart.add') }}" class="mt-1.5">
                                    @csrf
                                    <input type="hidden" name="variant_id" value="{{ $offer->id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button class="btn btn-primary btn-sm"><x-icon name="cart" class="size-3.5" /> কার্টে যোগ</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Popular --}}
    @if ($popular->isNotEmpty())
        <section class="container-page pt-16 lg:pt-20">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="eyebrow">সবার পছন্দ</p>
                    <h2 class="section-title mt-2">জনপ্রিয় পণ্য</h2>
                </div>
                <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="btn btn-outline btn-sm">আরও দেখুন <x-icon name="arrow" class="size-3.5" /></a>
            </div>
            <div class="mt-7 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                @foreach ($popular as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- How it works --}}
    <section class="container-page pt-16 lg:pt-20">
        <div class="text-center">
            <p class="eyebrow">সহজ অর্ডার</p>
            <h2 class="section-title mt-2">খামার থেকে আপনার ঘরে</h2>
        </div>
        <ol class="mt-9 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([['🛒', 'পছন্দ করুন', 'ওজন বা প্যাকেট বেছে কার্টে যোগ করুন'], ['📞', 'নিশ্চিতকরণ', 'আমরা অর্ডার যাচাই করে নিশ্চিত করি'], ['📦', 'যত্নে প্যাকিং', 'নিরাপদভাবে প্যাকেট তৈরি করা হয়'], ['🚚', 'ডেলিভারি', 'আপনার ঠিকানায় পৌঁছে যায়']] as $step => [$emoji, $title, $text])
                <li data-reveal class="group text-center">
                    <div class="relative mx-auto w-24">
                        <div class="hexagon grid h-28 w-24 place-items-center bg-leaf-100 text-4xl transition duration-500 group-hover:scale-110" aria-hidden="true">{{ $emoji }}</div>
                        <span class="absolute -right-1 top-1 grid size-8 place-items-center rounded-full bg-leaf-700 text-sm font-bold text-white shadow-soft">{{ bn($step + 1) }}</span>
                    </div>
                    <h3 class="mt-4 text-lg text-leaf-900">{{ $title }}</h3>
                    <p class="mx-auto mt-1 max-w-56 text-sm text-ink/60">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Reviews --}}
    @if ($reviews->isNotEmpty())
        <section class="container-page pt-16 lg:pt-20">
            <div class="text-center">
                <p class="eyebrow">গ্রাহকের কথা</p>
                <h2 class="section-title mt-2">ক্রেতাদের মতামত</h2>
                <p class="mt-2 flex flex-wrap items-center justify-center gap-2 text-sm text-ink/60">
                    @include('store.partials.stars', ['rating' => $rating])
                    <span>{{ bn($rating) }} / ৫ ({{ bn($reviewCount) }}টি মতামত)</span>
                </p>
            </div>
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($reviews as $review)
                    <figure class="card card-body flex flex-col">
                        @include('store.partials.stars', ['rating' => $review->rating])
                        @if ($review->comment)
                            <blockquote class="mt-3 flex-1 leading-relaxed text-ink/75">“{{ $review->comment }}”</blockquote>
                        @else
                            <div class="flex-1"></div>
                        @endif
                        <figcaption class="mt-5 flex items-center gap-3 border-t border-leaf-100 pt-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-sun-100 font-display text-lg text-sun-600">{{ mb_substr($review->user?->name ?? 'গ্রাহক', 0, 1) }}</span>
                            <span class="min-w-0">
                                <span class="block font-bold text-leaf-900">{{ $review->user?->name ?? 'গ্রাহক' }}</span>
                                <a href="{{ route('products.show', $review->product) }}" class="block truncate text-xs text-leaf-500 hover:underline">{{ $review->product->name }}</a>
                            </span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Call to action --}}
    <section class="container-page pt-16 lg:pt-20">
        <div class="hero-forest relative overflow-hidden rounded-[2.5rem] px-6 py-14 text-center shadow-lift sm:px-12 sm:py-16">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-leaves :count="8" />
            <span class="animate-float absolute left-4 top-3 text-3xl sm:left-14 sm:top-12 sm:text-6xl" aria-hidden="true">🐝</span>
            <span class="animate-float absolute bottom-3 right-4 text-3xl sm:bottom-10 sm:right-14 sm:text-6xl" style="animation-delay: -3s" aria-hidden="true">🍯</span>
            <div class="relative">
                <h2 class="font-display text-3xl leading-snug text-white sm:text-4xl">আজই অর্ডার করুন প্রকৃতির স্বাদ</h2>
                <p class="mx-auto mt-3 max-w-xl text-leaf-100/80">পছন্দের পণ্য বেছে নিন, অথবা কিছু জানতে চাইলে আমাদের লিখুন।</p>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('products.index') }}" class="btn btn-accent btn-lg"><x-icon name="bag" class="size-5" /> কেনাকাটা শুরু করুন</a>
                    <a href="{{ route('contact') }}" class="btn btn-outline btn-lg"><x-icon name="message" class="size-5" /> যোগাযোগ করুন</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
