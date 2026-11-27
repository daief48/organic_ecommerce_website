{{-- Banner of the cart, checkout and success pages with the three order steps. current: 1 cart, 2 checkout, 3 done --}}
@props(['title', 'eyebrow', 'current' => 1])
<section class="hero-forest relative overflow-hidden text-white">
    <div class="dot-grid pointer-events-none absolute inset-0"></div>
    <x-leaves :count="7" />
    <div class="bee-wander pointer-events-none absolute right-[10%] top-[18%] hidden sm:block" aria-hidden="true"><x-bee class="size-9" /></div>
    <div class="rise container-page relative pb-16 pt-8 text-center sm:pt-10">
        <p class="eyebrow !text-sun-300">{{ $eyebrow }}</p>
        <h1 class="mt-3 font-display text-3xl leading-snug sm:text-4xl">{{ $title }}</h1>
        <ol class="mx-auto mt-6 flex max-w-lg items-start" aria-label="অর্ডারের ধাপ">
            @foreach ([['cart', 'কার্ট'], ['edit', 'তথ্য ও পেমেন্ট'], ['check', 'সম্পন্ন']] as $i => [$icon, $label])
                @php
                    $step = $i + 1;
                    // on the last page the final step counts as done too
                    $done = $step < $current || (int) $current === 3;
                @endphp
                <li class="relative flex flex-1 flex-col items-center gap-1.5" @if ($step === $current) aria-current="step" @endif>
                    @if ($i)<span class="absolute right-1/2 top-5 h-0.5 w-full {{ $step <= $current ? 'bg-sun-400' : 'bg-white/20' }}" aria-hidden="true"></span>@endif
                    <span class="relative grid size-10 place-items-center rounded-full {{ $done ? 'bg-sun-400 text-leaf-900'.($step === (int) $current ? ' beacon' : '') : ($step === $current ? 'beacon bg-white text-leaf-800' : 'bg-leaf-800 text-sage ring-1 ring-white/20') }}">
                        <x-icon :name="$done ? 'check' : $icon" class="size-4.5" />
                    </span>
                    <span class="text-xs font-semibold {{ $step <= $current ? 'text-white' : 'text-sage/70' }}">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    </div>
    <svg class="pointer-events-none absolute inset-x-0 -bottom-px block h-8 w-full text-cream" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true">
        <path fill="currentColor" d="M0 72C280 30 560 100 860 70s440-40 580-10v40H0Z"/>
    </svg>
</section>
