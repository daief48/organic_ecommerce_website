{{-- Coloured tile that shows where an order is. Size it with class, e.g. "size-12" --}}
@props(['status'])
@php
    [$icon, $tone] = [
        'pending' => ['bag', 'bg-sun-100 text-sun-600'],
        'confirmed' => ['check', 'bg-leaf-100 text-leaf-700'],
        'packing' => ['box', 'bg-leaf-100 text-leaf-700'],
        'out_for_delivery' => ['truck', 'bg-sun-400 text-leaf-900'],
        'completed' => ['home', 'bg-leaf-700 text-white'],
        'cancelled' => ['close', 'bg-clay-100 text-clay-600'],
    ][$status] ?? ['bag', 'bg-leaf-100 text-leaf-700'];
@endphp
<span {{ $attributes->merge(['class' => "grid shrink-0 place-items-center rounded-2xl $tone"]) }} aria-hidden="true"><x-icon :name="$icon" class="!size-1/2" /></span>
