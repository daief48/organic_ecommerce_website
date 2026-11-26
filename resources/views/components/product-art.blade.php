{{-- Product picture: uploaded image, or a gradient tile with the emoji. Size it with class, e.g. "aspect-square" --}}
@props(['product', 'emojiClass' => 'text-7xl'])
@php $color = $product->category?->color ?: '#e2eee3'; @endphp
<div {{ $attributes->merge(['class' => 'relative grid place-items-center overflow-hidden rounded-2xl']) }}
     style="background: radial-gradient(circle at 30% 25%, #ffffffd9, transparent 60%), {{ $color }}">
    @if ($product->image_url)
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
    @else
        <span class="{{ $emojiClass }} drop-shadow-lg transition duration-500 group-hover:-rotate-6 group-hover:scale-110" role="img" aria-label="{{ $product->name }}">{{ $product->emoji }}</span>
    @endif
</div>
