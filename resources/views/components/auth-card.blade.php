{{-- Full-bleed two panel frame for login and registration. --}}
@props(['eyebrow', 'title', 'subtitle' => null])
<section class="hero-forest relative overflow-hidden py-8 sm:py-10">
    <div class="dot-grid pointer-events-none absolute inset-0"></div>
    <x-leaves :count="12" />
    <div class="auth-glow pointer-events-none absolute -left-24 top-10 size-80" aria-hidden="true"></div>
    <div class="auth-glow pointer-events-none absolute -bottom-24 -right-16 size-96" style="animation-delay: -4s" aria-hidden="true"></div>
    @foreach ([['left-[5%] top-[14%]', 'size-10', 14, -2], ['right-[6%] top-[10%]', 'size-9', 17, -7], ['left-[10%] bottom-[12%]', 'size-8', 12, -5], ['right-[12%] bottom-[18%]', 'size-11', 19, -11]] as [$spot, $size, $seconds, $delay])
        <div class="bee-wander pointer-events-none absolute z-10 hidden xl:block {{ $spot }}" style="animation-duration: {{ $seconds }}s; animation-delay: {{ $delay }}s" aria-hidden="true"><x-bee :class="$size" /></div>
    @endforeach

    <div class="container-page relative max-w-5xl">
        <div class="auth-frame rise rounded-[2.25rem] p-[2px] sm:rounded-[2.75rem]">
            <div class="grid overflow-hidden rounded-[calc(2.25rem-2px)] bg-white sm:rounded-[calc(2.75rem-2px)] lg:grid-cols-[1fr_1.1fr]">

                {{-- Photo side --}}
                <div class="relative hidden overflow-hidden text-white lg:flex lg:flex-col lg:justify-between">
                    <img src="{{ asset('images/hero/honey-jar.jpg') }}" alt="" class="auth-zoom absolute inset-0 size-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-leaf-900 via-leaf-900/80 to-leaf-900/40"></div>
                    <div class="relative p-8">
                        <span class="inline-block rounded-2xl bg-white px-4 py-2 shadow-lift"><x-logo class="h-20" /></span>
                    </div>
                    <div class="relative p-8">
                        <p class="font-display text-3xl leading-relaxed">মৌ খামার থেকে<br><span class="text-shimmer">সরাসরি আপনার ঘরে</span></p>
                        <ul class="mt-6 space-y-3 text-sm">
                            @foreach ([['truck', 'অর্ডারের অবস্থা এক জায়গায় দেখুন'], ['bag', 'আগের সব অর্ডারের ইতিহাস রাখুন'], ['heart', 'পছন্দের পণ্য জমিয়ে রাখুন']] as [$icon, $text])
                                <li class="glass flex items-center gap-3 rounded-2xl px-4 py-3 transition hover:translate-x-1">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-sun-400 text-leaf-900"><x-icon :name="$icon" class="size-4.5" /></span>
                                    {{ $text }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- Form side --}}
                <div class="relative min-w-0 overflow-hidden">
                    <div class="honeycomb-band auth-fade absolute inset-0" aria-hidden="true"></div>
                    <div class="relative px-5 py-7 sm:px-12 sm:py-8">
                        <div class="text-center">
                            <span class="pop hexagon mx-auto grid h-14 w-12 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 text-white"><x-icon name="user" class="size-6" /></span>
                            <p class="eyebrow mt-2">{{ $eyebrow }}</p>
                            <h1 class="section-title mt-1 !text-2xl sm:!text-3xl">{{ $title }}</h1>
                            @if ($subtitle)<p class="mt-1 text-sm text-ink/60">{{ $subtitle }}</p>@endif
                        </div>
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
