{{-- Two panel frame for login and registration. --}}
@props(['eyebrow', 'title'])
<div class="container-page max-w-5xl py-8 sm:py-14">
    <div class="rise grid overflow-hidden rounded-[2.5rem] bg-white shadow-lift lg:grid-cols-2">
        <div class="hero-forest relative hidden place-items-center overflow-hidden p-10 text-center text-white lg:grid">
            <div class="dot-grid absolute inset-0"></div>
            <x-leaves :count="10" />
            <div class="bee-flight absolute" aria-hidden="true"><x-bee /></div>
            <div class="relative">
                <x-logo dark class="mx-auto h-32" />
                <p class="mt-6 font-display text-2xl leading-relaxed">মৌ খামার থেকে<br><span class="text-shimmer">সরাসরি আপনার ঘরে</span></p>
            </div>
        </div>
        <div class="p-6 sm:p-10">
            <p class="eyebrow">{{ $eyebrow }}</p>
            <h1 class="section-title mt-1">{{ $title }}</h1>
            {{ $slot }}
        </div>
    </div>
</div>
