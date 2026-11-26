{{-- Falling leaves for a relative, overflow-hidden parent. --}}
@props(['count' => 9, 'tone' => 'text-sage', 'opacity' => '.35'])
<div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
    @for ($i = 0; $i < $count; $i++)
        <span class="drift absolute top-0 opacity-0" style="left: {{ ($i * 37 + 6) % 96 }}%; --leaf-opacity: {{ $opacity }}; animation-duration: {{ 11 + ($i * 3) % 9 }}s; animation-delay: -{{ ($i * 23) % 17 }}s">
            <x-leaf class="{{ $tone }} {{ ['size-4', 'size-6', 'size-8'][$i % 3] }}" />
        </span>
    @endfor
</div>
