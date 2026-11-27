@php
    $phone = setting('phone', '০১৭০০-০০০০০০');
    $email = setting('email', 'hello@imayra.test');
    $address = setting('address', 'ঢাকা, বাংলাদেশ');
    // the shop phone may be typed with Bengali digits and dashes; tel: needs plain ones
    $dial = preg_replace('/[^0-9+]/', '', strtr($phone, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9))));
    $freeAbove = (float) setting('free_delivery_above', '0');

    // [icon, label, value, link, action text]
    $channels = [
        ['phone', 'ফোন করুন', $phone, "tel:$dial", 'কল করুন'],
        ['mail', 'ইমেইল করুন', $email, "mailto:$email", 'ইমেইল লিখুন'],
        ['pin', 'আমাদের ঠিকানা', $address, 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($address), 'ম্যাপে দেখুন'],
    ];

    // answers describe what the shop software actually does
    $faqs = [
        ['অ্যাকাউন্ট ছাড়া কি অর্ডার করা যায়?', 'হ্যাঁ। কার্টে পণ্য যোগ করে নাম, মোবাইল নম্বর ও ঠিকানা দিলেই অর্ডার করা যায়।'],
        ['টাকা কীভাবে পরিশোধ করব?', 'ক্যাশ অন ডেলিভারি, বিকাশ বা নগদ। বিকাশ বা নগদে দিলে চেকআউটে ট্রানজেকশন আইডি লিখতে হয়, আমরা তা যাচাই করি।'],
        ['আমার অর্ডার কোথায় আছে কীভাবে জানব?', '“অর্ডার ট্র্যাক” পাতায় অর্ডার নম্বর ও মোবাইল নম্বর দিলে বর্তমান অবস্থা দেখা যায়।'],
        ['ডেলিভারি চার্জ কত?', 'এলাকা অনুযায়ী চার্জ আলাদা, চেকআউটে এলাকা বেছে নিলে দেখাবে।'.($freeAbove > 0 ? ' '.money($freeAbove).' বা তার বেশি অর্ডারে ডেলিভারি ফ্রি।' : '')],
        ['অর্ডার কি বাতিল করা যায়?', 'অ্যাকাউন্টে লগইন করে করা অর্ডার নিশ্চিত হওয়ার আগে “আমার অর্ডার” থেকে বাতিল করা যায়। এরপর হলে আমাদের ফোন করুন।'],
    ];
@endphp
<x-layouts.store title="যোগাযোগ">
    {{-- Hero --}}
    <section class="hero-forest relative overflow-hidden text-white">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="9" />
        @foreach ([['left-[8%] top-[18%]', 'size-10', 14, -3], ['right-[10%] top-[12%]', 'size-9', 17, -8], ['right-[22%] top-[58%]', 'size-7', 12, -5]] as [$spot, $size, $seconds, $delay])
            <div class="bee-wander pointer-events-none absolute z-10 hidden sm:block {{ $spot }}" style="animation-duration: {{ $seconds }}s; animation-delay: {{ $delay }}s" aria-hidden="true"><x-bee :class="$size" /></div>
        @endforeach
        <div class="rise container-page relative pb-28 pt-12 text-center sm:pt-16 lg:pb-36">
            <p class="eyebrow !text-sun-300">যোগাযোগ</p>
            <h1 class="mt-5 font-display text-3xl leading-snug sm:text-5xl sm:leading-snug">আমরা শুনতে <span class="text-shimmer">প্রস্তুত</span></h1>
            <p class="mx-auto mt-4 max-w-xl text-leaf-100/80 sm:text-lg">পণ্য, অর্ডার বা ডেলিভারি নিয়ে যেকোনো প্রশ্নে ফোন করুন কিংবা বার্তা পাঠান।</p>
        </div>
        <svg class="pointer-events-none absolute inset-x-0 -bottom-px block h-14 w-full text-cream lg:h-20" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true">
            <path fill="currentColor" fill-opacity=".2" d="M0 50C300 100 600 0 900 40s420 30 540 0v60H0Z"/>
            <path fill="currentColor" d="M0 72C280 30 560 100 860 70s440-40 580-10v40H0Z"/>
        </svg>
    </section>

    {{-- Ways to reach us --}}
    <section class="container-page relative z-10 -mt-16 lg:-mt-24">
        <div class="mx-auto grid max-w-5xl gap-4 md:grid-cols-3 md:gap-5">
            @foreach ($channels as [$icon, $label, $value, $link, $action])
                <a data-reveal href="{{ $link }}" @if ($icon === 'pin') target="_blank" rel="noopener noreferrer" @endif
                   class="trust-card group relative flex flex-col items-center overflow-hidden rounded-3xl bg-white px-5 py-7 text-center shadow-lift transition duration-300 hover:-translate-y-2">
                    <span class="hexagon grid h-[4.5rem] w-16 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 text-white transition duration-500 group-hover:from-sun-400 group-hover:to-sun-600"><x-icon :name="$icon" class="size-7" /></span>
                    <span class="mt-4 text-sm font-semibold text-ink/55">{{ $label }}</span>
                    <span class="mt-1 max-w-full break-words text-lg font-bold text-leaf-900">{{ $value }}</span>
                    <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-leaf-50 px-4 py-1.5 text-xs font-bold text-leaf-700 transition group-hover:bg-leaf-700 group-hover:text-white">{{ $action }} <x-icon name="arrow" class="size-3" /></span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Message form --}}
    <section class="container-page pt-16 lg:pt-20">
        <div class="mx-auto grid max-w-5xl overflow-hidden rounded-[2.5rem] bg-white shadow-lift lg:grid-cols-[22rem_minmax(0,1fr)]">
            <aside class="hero-forest relative flex flex-col items-center justify-center gap-6 overflow-hidden px-6 py-10 text-center text-white">
                <div class="dot-grid pointer-events-none absolute inset-0"></div>
                <x-leaves :count="5" />
                <div class="relative">
                    <img src="{{ asset('images/hero/honey-jar.jpg') }}" alt="কাচের বয়ামে মধু" class="animate-float size-44 rounded-full border-4 border-white object-cover shadow-lift lg:size-52">
                    <img src="{{ asset('images/hero/tile-comb.jpg') }}" alt="" class="animate-float absolute -bottom-2 -right-4 size-20 rounded-2xl border-4 border-white object-cover shadow-lift" style="animation-delay: -3s">
                    <x-bee class="sway absolute -left-6 -top-3 size-14" />
                </div>
                <div class="relative">
                    <p class="font-display text-2xl leading-snug">আগে অর্ডার করেছেন?</p>
                    <p class="mt-1 text-sm text-leaf-100/75">অর্ডার নম্বর দিয়ে অবস্থা দেখে নিন।</p>
                    <a href="{{ route('track.index') }}" class="btn btn-accent mt-4"><x-icon name="truck" class="size-4" /> অর্ডার ট্র্যাক করুন</a>
                </div>
            </aside>

            <form method="POST" action="{{ route('contact.send') }}" class="space-y-5 p-6 sm:p-10">
                @csrf
                <div>
                    <h2 class="font-display text-2xl text-leaf-900 sm:text-3xl">আমাদের লিখুন</h2>
                    <p class="mt-1 text-sm text-ink/60"><span class="text-clay-500">*</span> চিহ্নিত ঘরগুলো পূরণ করতে হবে।</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="name" label="আপনার নাম" :value="auth()->user()?->name" placeholder="পুরো নাম" required maxlength="100" />
                    <x-field name="phone" label="মোবাইল নম্বর" type="tel" :value="auth()->user()?->phone" placeholder="01XXXXXXXXX" required maxlength="20" />
                </div>
                <x-field name="email" label="ইমেইল (ঐচ্ছিক)" type="email" :value="auth()->user()?->email" placeholder="you@example.com" maxlength="150" />
                <div x-data="{ length: 0 }" x-init="length = $el.querySelector('textarea').value.length" @input="length = $event.target.value.length">
                    <x-field name="message" label="বার্তা" type="textarea" rows="6" placeholder="কী জানতে চান লিখুন..." required maxlength="2000" />
                    <p class="mt-1 text-right text-xs text-ink/45" x-show="length" x-cloak><span x-text="length"></span> / 2000</p>
                </div>
                <button class="btn btn-primary btn-lg w-full"><x-icon name="message" class="size-5" /> বার্তা পাঠান</button>
            </form>
        </div>
    </section>

    {{-- Common questions --}}
    <section class="honeycomb-band mt-20 py-14 lg:py-20">
        <div class="container-page">
            <div class="text-center">
                <p class="eyebrow">জিজ্ঞাসা</p>
                <h2 class="section-title mt-2">সাধারণ প্রশ্ন</h2>
            </div>
            <div class="mx-auto mt-9 max-w-3xl space-y-3" x-data="{ open: 0 }">
                @foreach ($faqs as $i => [$question, $answer])
                    <div class="overflow-hidden rounded-2xl border bg-white shadow-soft transition" :class="open === {{ $i }} ? 'border-leaf-400' : 'border-leaf-100'">
                        <h3>
                            <button type="button" class="flex w-full items-center gap-4 px-5 py-4 text-left font-bold text-leaf-900" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}">
                                <span class="flex-1">{{ $question }}</span>
                                <span class="grid size-8 shrink-0 place-items-center rounded-full transition duration-300" :class="open === {{ $i }} ? 'rotate-45 bg-sun-400 text-leaf-900' : 'bg-leaf-100 text-leaf-700'"><x-icon name="plus" class="size-4" /></span>
                            </button>
                        </h3>
                        <div class="grid transition-all duration-300" :class="open === {{ $i }} ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'">
                            <div class="overflow-hidden"><p class="px-5 pb-5 text-sm leading-relaxed text-ink/70">{{ $answer }}</p></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.store>
