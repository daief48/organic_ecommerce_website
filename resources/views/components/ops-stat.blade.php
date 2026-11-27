{{-- summary tile: <x-ops-stat label="..." :value="bn(3)" icon="bag" tone="leaf|sun|sky|clay" hint="..." :href="..." :active="bool" /> --}}
@props(['label', 'value', 'icon' => 'chart', 'tone' => 'leaf', 'hint' => null, 'href' => null, 'active' => false])
@php
    $gradient = [
        'leaf' => 'from-leaf-500 to-leaf-800',
        'sun' => 'from-sun-400 to-sun-600',
        'sky' => 'from-sky-500 to-sky-700',
        'clay' => 'from-clay-500 to-clay-600',
    ][$tone];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif @if ($active) aria-current="true" @endif
    {{ $attributes->merge(['class' => 'card kpi group relative block min-w-0 overflow-hidden p-4 sm:p-5'.($href ? ' hover:-translate-y-0.5 hover:shadow-lift' : '').($active ? ' ring-2 ring-leaf-500' : '')]) }}>
    <span class="kpi-glow bg-gradient-to-br {{ $gradient }}" aria-hidden="true"></span>
    <span class="flex items-start justify-between gap-3">
        <span class="min-w-0">
            <span class="block text-xs font-semibold text-ink/55 sm:text-sm">{{ $label }}</span>
            <span class="mt-1 block break-words text-xl font-bold text-leaf-900 sm:text-2xl">{{ $value }}</span>
        </span>
        <span class="hidden size-10 shrink-0 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-soft transition duration-300 group-hover:-rotate-6 min-[400px]:grid {{ $gradient }}"><x-icon :name="$icon" class="size-5" /></span>
    </span>
    @if ($hint)<span class="mt-1 block text-xs text-ink/45">{{ $hint }}</span>@endif
</{{ $tag }}>
