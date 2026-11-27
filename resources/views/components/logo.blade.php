{{-- Brand logo. Uses public/images/logo.* when installed, otherwise a temporary wordmark in the same style.
     class sets the image height. compact = side-by-side wordmark that fits inside the header bar. --}}
@props(['dark' => false, 'compact' => false])
@if ($url = logo_url())
    <img src="{{ $url }}" alt="{{ shop_name() }}" {{ $attributes->merge(['class' => 'w-auto object-contain transition-all duration-300 hover:scale-105 '.($dark ? 'rounded-2xl bg-white p-2' : '')]) }}>
@elseif ($compact)
    <span class="flex items-center gap-2.5 leading-none">
        <span class="grid size-11 place-items-center rounded-full bg-leaf-100 ring-1 ring-sage">
            <span class="sway flex items-end text-leaf-700">
                <x-leaf class="size-2.5 -scale-x-100" /><x-leaf class="size-3.5 -rotate-45" /><x-leaf class="size-2.5" />
            </span>
        </span>
        <span class="flex flex-col items-start">
            <span class="font-brand text-[1.65rem] font-bold italic leading-none text-leaf-700">Imayra</span>
            <span class="mt-0.5 whitespace-nowrap border-t border-leaf-700 pt-0.5 font-brand text-[11px] font-bold leading-none text-leaf-700">Bee &amp; Honey Farm</span>
        </span>
    </span>
@else
    <span class="inline-flex flex-col items-center leading-none">
        <span class="sway -mb-1 flex items-end {{ $dark ? 'text-sage' : 'text-leaf-700' }}">
            <x-leaf class="size-3 -scale-x-100" /><x-leaf class="size-4 -rotate-45" /><x-leaf class="size-3" />
        </span>
        <span class="font-brand text-[1.7rem] font-bold italic {{ $dark ? 'text-white' : 'text-leaf-700' }}">Imayra</span>
        <span class="mt-0.5 whitespace-nowrap border-t-2 pt-0.5 font-brand text-[11px] font-bold {{ $dark ? 'border-sage text-sage' : 'border-leaf-700 text-leaf-700' }}">Bee &amp; Honey Farm</span>
    </span>
@endif
