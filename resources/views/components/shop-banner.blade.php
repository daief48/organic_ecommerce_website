{{-- Banner of the product list and wishlist pages. Slot: optional breadcrumb above the title. --}}
@props(['title', 'eyebrow' => null, 'emoji' => null, 'text' => null, 'image' => null])
<section class="hero-forest relative overflow-hidden text-white">
    <div class="dot-grid pointer-events-none absolute inset-0"></div>
    <x-leaves :count="8" />
    <div class="bee-wander pointer-events-none absolute right-[30%] top-[16%] hidden md:block" aria-hidden="true"><x-bee class="size-9" /></div>
    <div class="rise container-page relative flex items-center justify-between gap-8 pb-14 pt-8 sm:pb-16 sm:pt-12">
        <div class="min-w-0">
            {{ $slot }}
            @if ($eyebrow)<p class="eyebrow mt-3 !text-sun-300">{{ $eyebrow }}</p>@endif
            <h1 class="mt-3 break-words font-display text-3xl leading-snug sm:text-5xl sm:leading-snug">@if ($emoji)<span aria-hidden="true">{{ $emoji }}</span> @endif{{ $title }}</h1>
            @if ($text)<p class="mt-2 max-w-2xl text-sm leading-relaxed text-leaf-100/80 sm:text-base">{{ $text }}</p>@endif
        </div>
        <div class="relative hidden shrink-0 md:block" aria-hidden="true">
            <span class="hexagon absolute -left-8 -top-3 h-16 w-14 bg-sun-400/90"></span>
            <img src="{{ $image ?: asset('images/hero/honey-jar.jpg') }}" alt="" class="animate-float size-40 rounded-full border-4 border-white/80 object-cover shadow-lift lg:size-48">
            <span class="hexagon absolute -bottom-2 -right-3 h-10 w-9 bg-leaf-400/80"></span>
        </div>
    </div>
    <svg class="pointer-events-none absolute inset-x-0 -bottom-px block h-8 w-full text-cream" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true">
        <path fill="currentColor" d="M0 72C280 30 560 100 860 70s440-40 580-10v40H0Z"/>
    </svg>
</section>
