@php
    $freeAbove = (float) setting('free_delivery_above', '0');
    // free-licence photos from public/images; captions describe the picture, they do not claim it is our farm
    $photo = fn (string $name) => asset("images/hero/$name.jpg");
@endphp
<x-layouts.store title="আমাদের সম্পর্কে">
    {{-- Hero --}}
    <section class="hero-forest relative overflow-hidden text-white">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="10" />
        @foreach ([['left-[6%] top-[12%]', 'size-9', 13, -2], ['left-[46%] top-[70%]', 'size-8', 17, -6], ['right-[5%] top-[8%]', 'size-10', 15, -9]] as [$spot, $size, $seconds, $delay])
            <div class="bee-wander pointer-events-none absolute z-10 hidden sm:block {{ $spot }}" style="animation-duration: {{ $seconds }}s; animation-delay: {{ $delay }}s" aria-hidden="true"><x-bee :class="$size" /></div>
        @endforeach

        <div class="container-page relative grid items-center gap-12 pb-24 pt-12 lg:grid-cols-2 lg:pb-32 lg:pt-20">
            <div class="rise text-center lg:text-left">
                <p class="eyebrow !text-sun-300">আমাদের সম্পর্কে</p>
                <h1 class="mt-5 font-display text-3xl leading-snug sm:text-5xl sm:leading-snug">
                    মৌচাক থেকে আপনার ঘরে
                    <span class="text-shimmer block pb-1">{{ shop_name() }}</span>
                </h1>
                <p class="mx-auto mt-5 max-w-xl text-lg leading-relaxed text-leaf-100/80 lg:mx-0">মৌ খামার থেকে শুরু, আর লক্ষ্য একটাই — খাঁটি মধু ও প্রাকৃতিক খাবার সরাসরি আপনার ঘরে পৌঁছে দেওয়া।</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3 lg:justify-start">
                    <a href="{{ route('products.index') }}" class="btn btn-accent btn-lg">পণ্য দেখুন <x-icon name="arrow" class="size-4" /></a>
                    <a href="{{ route('contact') }}" class="btn btn-lg glass text-white hover:bg-white/20">যোগাযোগ করুন</a>
                </div>
            </div>

            <div class="rise relative mx-auto grid w-full max-w-md grid-cols-2 gap-4" style="animation-delay: .15s">
                <img src="{{ $photo('honey-jar') }}" alt="কাচের বয়ামে মধু" class="animate-float row-span-2 h-full w-full rounded-[10rem] border-4 border-white/90 object-cover shadow-lift">
                <img src="{{ $photo('bee-flower') }}" alt="ফুলে বসা মৌমাছি" class="animate-float aspect-square w-full rounded-[2.5rem] border-4 border-white/90 object-cover shadow-lift" style="animation-delay: -2s">
                <img src="{{ $photo('honey-spoon') }}" alt="চামচে তোলা মধু" class="animate-float aspect-square w-full rounded-[2.5rem] border-4 border-white/90 object-cover shadow-lift" style="animation-delay: -4s">
                <div class="absolute -bottom-5 left-1/2 -translate-x-1/2 rounded-2xl bg-white px-4 py-1.5 shadow-lift"><x-logo class="h-14" /></div>
            </div>
        </div>

        <svg class="pointer-events-none absolute inset-x-0 -bottom-px block h-14 w-full text-cream lg:h-20" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true">
            <path fill="currentColor" fill-opacity=".2" d="M0 50C300 100 600 0 900 40s420 30 540 0v60H0Z"/>
            <path fill="currentColor" d="M0 72C280 30 560 100 860 70s440-40 580-10v40H0Z"/>
        </svg>
    </section>

    {{-- Numbers taken from the shop itself --}}
    <section class="container-page relative z-10 -mt-10 lg:-mt-14">
        <dl class="mx-auto grid max-w-4xl grid-cols-3 divide-x divide-leaf-100 rounded-3xl bg-white py-5 shadow-lift sm:py-7">
            @foreach ([[$productCount, 'ধরনের পণ্য', 'box'], [$categoryCount, 'বিভাগ', 'grid'], [$zones->count(), 'ডেলিভারি এলাকা', 'truck']] as [$number, $label, $icon])
                <div class="flex flex-col items-center px-2 text-center">
                    <x-icon :name="$icon" class="size-6 text-sun-600" />
                    <dt class="mt-1 font-display text-3xl text-leaf-800 sm:text-4xl"><span data-count="{{ $number }}">{{ bn($number) }}</span></dt>
                    <dd class="text-xs text-ink/55 sm:text-sm">{{ $label }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Aim --}}
    <section class="container-page grid items-center gap-12 pt-16 lg:grid-cols-2 lg:pt-24">
        <div data-reveal class="relative mx-auto w-full max-w-md">
            <div class="absolute -left-4 -top-4 size-28 rounded-3xl bg-sun-300/60" aria-hidden="true"></div>
            <div class="absolute -bottom-4 -right-4 size-36 rounded-full bg-sage" aria-hidden="true"></div>
            <img src="{{ $photo('honey-spoon') }}" alt="বয়াম থেকে চামচে মধু" loading="lazy" class="relative aspect-square w-full rounded-[2.5rem] object-cover shadow-lift">
            <img src="{{ $photo('tile-comb') }}" alt="মৌচাক" loading="lazy" class="animate-float absolute -bottom-6 -left-3 size-28 rounded-3xl border-4 border-white object-cover shadow-lift sm:size-32">
        </div>
        <div data-reveal class="text-center lg:text-left">
            <p class="eyebrow">আমাদের লক্ষ্য</p>
            <h2 class="section-title mt-3">খাবার হোক খাঁটি, তথ্য হোক খোলা</h2>
            <p class="mt-4 leading-relaxed text-ink/70">কী খাচ্ছেন, কোথা থেকে এসেছে আর কীভাবে রাখবেন — এই তথ্যগুলো জেনে কেনার সুযোগ থাকা উচিত। তাই পণ্যের পাতায় আমরা উৎস ও সংরক্ষণ পদ্ধতি জানিয়ে দিই।</p>
            <ul class="mx-auto mt-6 max-w-md space-y-3 text-left lg:mx-0">
                @foreach (['ওজন বা প্যাকেট নিজের প্রয়োজন মতো বেছে নেওয়া যায়', 'অর্ডারের আগে ফোনে যাচাই ও নিশ্চিত করা হয়', 'ক্যাশ অন ডেলিভারি, বিকাশ বা নগদে পরিশোধ', 'অর্ডার নম্বর দিয়ে যেকোনো সময় অবস্থা দেখা যায়'] as $point)
                    <li class="flex items-start gap-3 rounded-2xl border border-leaf-100 bg-white px-4 py-3 shadow-soft transition hover:translate-x-1 hover:border-leaf-300">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-leaf-600 text-white"><x-icon name="check" class="size-3.5" /></span>
                        <span class="text-sm font-medium">{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Commitments --}}
    <section class="honeycomb-band mt-20 py-14 lg:py-20">
        <div class="container-page">
            <div class="text-center">
                <p class="eyebrow">আমাদের অঙ্গীকার</p>
                <h2 class="section-title mt-2">যা আমরা মেনে চলি</h2>
            </div>
            <div class="mt-14 grid gap-x-5 gap-y-12 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['leaf', 'প্রাকৃতিক পণ্য', 'বাছাই করা খামার ও উৎস থেকে পণ্য সংগ্রহ।'],
                    ['shield', 'স্বচ্ছ তথ্য', 'উৎপাদনস্থল, সংগ্রহের তারিখ ও সংরক্ষণ পদ্ধতি পণ্যের পাতায় জানানো হয়।'],
                    ['box', 'যত্নে প্যাকিং', 'পথে যেন নষ্ট না হয়, সেভাবে প্যাকেট করা হয়।'],
                    ['truck', 'ঘরে ডেলিভারি', 'অনলাইনে অর্ডার করুন, অবস্থা ট্র্যাক করুন।'],
                ] as [$icon, $title, $text])
                    <div data-reveal class="group relative rounded-3xl bg-white px-5 pb-6 pt-14 text-center shadow-soft transition duration-300 hover:-translate-y-2 hover:shadow-lift">
                        <span class="hexagon absolute -top-9 left-1/2 grid h-[4.75rem] w-[4.2rem] -translate-x-1/2 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 text-white transition duration-500 group-hover:from-sun-400 group-hover:to-sun-600"><x-icon :name="$icon" class="size-7" /></span>
                        <h3 class="text-lg text-leaf-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink/60">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How honey gets here --}}
    <section class="container-page pt-16 lg:pt-20">
        <div class="text-center">
            <p class="eyebrow">মধুর পথচলা</p>
            <h2 class="section-title mt-2">ফুল থেকে আপনার টেবিলে</h2>
        </div>
        <ol class="relative mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            <li class="step-path absolute inset-x-[12%] top-20 hidden lg:block" aria-hidden="true"></li>
            @foreach ([
                ['tile-mustard', 'ফুল', 'ফুলের নির্যাস থেকেই মধুর শুরু।'],
                ['tile-bee', 'মৌমাছি', 'মৌমাছি ফুলে ফুলে ঘুরে নির্যাস সংগ্রহ করে।'],
                ['tile-comb', 'মৌচাক', 'চাকের খোপে জমে তৈরি হয় মধু।'],
                ['tile-dipper', 'বয়াম', 'সংগ্রহের পর বয়ামে ভরে পাঠানো হয়।'],
            ] as $i => [$tile, $title, $text])
                <li data-reveal class="group relative text-center">
                    <div class="relative mx-auto size-40">
                        <img src="{{ $photo($tile) }}" alt="{{ $title }}" loading="lazy" class="size-40 rounded-full border-8 border-white object-cover shadow-lift transition duration-500 group-hover:rotate-6 group-hover:scale-105">
                        <span class="hexagon absolute -right-1 top-0 grid h-11 w-10 place-items-center bg-sun-400 font-display text-lg text-leaf-900">{{ bn($i + 1) }}</span>
                    </div>
                    <h3 class="mt-4 text-lg text-leaf-900">{{ $title }}</h3>
                    <p class="mx-auto mt-1 max-w-56 text-sm text-ink/60">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Delivery charges --}}
    @if ($zones->isNotEmpty())
        <section class="container-page pt-16 lg:pt-20">
            <div class="text-center">
                <p class="eyebrow">ডেলিভারি</p>
                <h2 class="section-title mt-2">ডেলিভারি চার্জ</h2>
            </div>
            <ul class="mt-8 flex flex-wrap justify-center gap-4">
                @foreach ($zones as $zone)
                    <li data-reveal class="group flex w-full flex-col items-center rounded-3xl border border-leaf-100 bg-white px-6 py-7 text-center shadow-soft transition duration-300 hover:-translate-y-2 hover:border-sun-400 hover:shadow-lift sm:w-64">
                        <span class="grid size-14 place-items-center rounded-full bg-leaf-100 text-leaf-700 transition group-hover:bg-sun-400 group-hover:text-leaf-900"><x-icon name="pin" class="size-6" /></span>
                        <span class="mt-3 font-semibold text-ink/70">{{ $zone->name }}</span>
                        <span class="mt-1 font-display text-4xl text-leaf-800">{{ money($zone->fee) }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($freeAbove > 0)
                <p class="mx-auto mt-6 flex max-w-xl items-center justify-center gap-3 rounded-full bg-gradient-to-r from-sun-300 to-sun-400 px-6 py-3 text-center text-sm font-bold text-leaf-900 shadow-soft">
                    <x-icon name="truck" class="size-5" /> {{ money($freeAbove) }} বা তার বেশি অর্ডারে ডেলিভারি ফ্রি
                </p>
            @endif
        </section>
    @endif

    {{-- Call to action --}}
    <section class="container-page pt-16 lg:pt-20">
        <div data-reveal class="hero-forest relative overflow-hidden rounded-[2.5rem] px-6 py-12 text-center text-white shadow-lift sm:py-14">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-leaves :count="7" />
            <x-bee class="sway absolute right-6 top-5 hidden size-14 sm:block" />
            <div class="relative">
                <h2 class="font-display text-3xl leading-snug sm:text-4xl">প্রশ্ন আছে? <span class="text-shimmer">আমাদের জানান</span></h2>
                <p class="mx-auto mt-3 max-w-xl text-leaf-100/80">পণ্য, অর্ডার বা ডেলিভারি নিয়ে যেকোনো কিছু জানতে লিখুন বা ফোন করুন।</p>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('contact') }}" class="btn btn-accent btn-lg"><x-icon name="message" class="size-5" /> বার্তা পাঠান</a>
                    <a href="{{ route('products.index') }}" class="btn btn-lg glass text-white hover:bg-white/20"><x-icon name="bag" class="size-5" /> কেনাকাটা করুন</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
