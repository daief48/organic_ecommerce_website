{{-- order status or payment status --}}
@props(['status'])
@php
$class = ['pending' => 'badge-yellow', 'confirmed' => 'badge-blue', 'packing' => 'badge-blue', 'out_for_delivery' => 'badge-yellow', 'completed' => 'badge-green', 'cancelled' => 'badge-red',
          'unpaid' => 'badge-gray', 'pending_verification' => 'badge-yellow', 'paid' => 'badge-green'][$status] ?? 'badge-gray';
$label = \App\Models\Order::STATUSES[$status] ?? \App\Models\Order::PAYMENT_STATUSES[$status] ?? $status;
@endphp
<span {{ $attributes->merge(['class' => "badge badge-dot $class"]) }}>{{ $label }}</span>
