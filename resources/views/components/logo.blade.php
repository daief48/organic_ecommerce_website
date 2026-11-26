{{-- Brand logo. Uses public/images/logo.* when installed, otherwise a temporary wordmark in the same style. class sets the image height. --}}
@props(['dark' => false])
@if ($url = logo_url())
    <img src="{{ $url }}" alt="{{ shop_name() }}" {{ $attributes->merge(['class' => 'w-auto object-contain transition duration-300 hover:scale-105 '.($dark ? 'rounded-2xl bg-white p-2' : '')]) }}>
@else
    <span class="inline-flex flex-col items-center leading-none">
        <span class="sway -mb-1 flex items-end {{ $dark ? 'text-sage' : 'text-leaf-700' }}">
            <x-leaf class="size-3 -scale-x-100" /><x-leaf class="size-4 -rotate-45" /><x-leaf class="size-3" />
        </span>
        <span class="font-brand text-[1.7rem] font-bold italic {{ $dark ? 'text-white' : 'text-leaf-700' }}">Imayra</span>
        <span class="mt-0.5 whitespace-nowrap border-t-2 pt-0.5 font-brand text-[11px] font-bold {{ $dark ? 'border-sage text-sage' : 'border-leaf-700 text-leaf-700' }}">Bee &amp; Honey Farm</span>
    </span>
@endif
