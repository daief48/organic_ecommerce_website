<x-layouts.store title="আমাদের সম্পর্কে">
    <section class="hero-forest relative overflow-hidden text-white">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="8" />
        <div class="rise container-page relative grid items-center gap-8 py-14 lg:grid-cols-[1.4fr_1fr] lg:py-20">
            <div>
                <p class="eyebrow !text-sun-300">আমাদের সম্পর্কে</p>
                <h1 class="mt-3 font-display text-3xl leading-snug sm:text-5xl sm:leading-snug">{{ shop_name() }}</h1>
                <p class="mt-5 max-w-2xl text-lg leading-relaxed text-leaf-100/80">মৌ খামার থেকে শুরু, আর লক্ষ্য একটাই — খাঁটি মধু ও প্রাকৃতিক খাবার সরাসরি আপনার ঘরে পৌঁছে দেওয়া।</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('products.index') }}" class="btn btn-accent btn-lg">পণ্য দেখুন</a>
                    <a href="{{ route('contact') }}" class="btn btn-outline btn-lg">যোগাযোগ করুন</a>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4" aria-hidden="true">
                @foreach (['🐝', '🍯', '🌼', '🥬'] as $i => $emoji)
                    <div class="animate-float grid aspect-square place-items-center rounded-[2rem] bg-white/80 text-6xl shadow-lift sm:text-7xl" style="animation-delay: -{{ $i * 1.5 }}s">{{ $emoji }}</div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="container-page pt-14">
        <div class="text-center">
            <p class="eyebrow">আমাদের অঙ্গীকার</p>
            <h2 class="section-title mt-2">যা আমরা মেনে চলি</h2>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['leaf', 'প্রাকৃতিক পণ্য', 'বাছাই করা খামার ও উৎস থেকে পণ্য সংগ্রহ।'],
                ['shield', 'স্বচ্ছ তথ্য', 'উৎপাদনস্থল, সংগ্রহের তারিখ ও সংরক্ষণ পদ্ধতি পণ্যের পাতায় জানানো হয়।'],
                ['box', 'যত্নে প্যাকিং', 'পথে যেন নষ্ট না হয়, সেভাবে প্যাকেট করা হয়।'],
                ['truck', 'ঘরে ডেলিভারি', 'অনলাইনে অর্ডার করুন, অবস্থা ট্র্যাক করুন।'],
            ] as [$icon, $title, $text])
                <div class="card card-body text-center">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-leaf-100 text-leaf-700"><x-icon :name="$icon" class="size-7" /></span>
                    <h3 class="mt-4 text-lg text-leaf-900">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink/60">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    @if ($zones->isNotEmpty())
        <section class="container-page pt-14">
            <div class="card card-body mx-auto max-w-2xl">
                <h2 class="section-title text-center">ডেলিভারি চার্জ</h2>
                <ul class="mt-4 divide-y divide-leaf-100">
                    @foreach ($zones as $zone)
                        <li class="flex justify-between gap-4 py-3"><span>{{ $zone->name }}</span><span class="font-bold text-leaf-700">{{ money($zone->fee) }}</span></li>
                    @endforeach
                </ul>
                @if ((float) setting('free_delivery_above', '0') > 0)
                    <p class="mt-3 rounded-2xl bg-sun-100 px-4 py-3 text-center text-sm font-semibold text-sun-600">{{ money(setting('free_delivery_above')) }} বা তার বেশি অর্ডারে ডেলিভারি ফ্রি</p>
                @endif
            </div>
        </section>
    @endif
</x-layouts.store>
