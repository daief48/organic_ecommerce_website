{{-- summary tile: <x-catalog-stat label="..." :value="bn($n)" icon="box" tone="leaf|sun|clay|gray" :href="..." :current="..." /> --}}
@props(['label', 'value', 'icon' => 'box', 'tone' => 'leaf', 'href' => null, 'current' => false])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif @if ($current) aria-current="true" @endif class="card catalog-stat {{ $current ? 'is-current' : '' }}">
    <span class="catalog-stat-icon catalog-tone-{{ $tone }}"><x-icon :name="$icon" class="size-5" /></span>
    <span class="min-w-0">
        <span class="block text-xs font-semibold text-ink/55 sm:text-sm">{{ $label }}</span>
        <span class="block break-words text-2xl font-bold leading-snug text-leaf-900 sm:text-3xl">{{ $value }}</span>
    </span>
</{{ $tag }}>
