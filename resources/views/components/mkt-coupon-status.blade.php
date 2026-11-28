{{-- coupon state badge: <x-mkt-coupon-status :coupon="$coupon" />. The order of the checks matters. --}}
@props(['coupon'])
@php
    [$state, $tone, $label] = match (true) {
        ! $coupon->is_active => ['off', 'badge-gray', 'নিষ্ক্রিয়'],
        (bool) $coupon->ends_at?->lt(today()) => ['ended', 'badge-red', 'মেয়াদ শেষ'],
        $coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit => ['ended', 'badge-red', 'সীমা শেষ'],
        (bool) $coupon->starts_at?->gt(today()) => ['waiting', 'badge-yellow', 'অপেক্ষমাণ'],
        default => ['active', 'badge-green', 'সক্রিয়'],
    };
@endphp
<span {{ $attributes->merge(['class' => "badge badge-dot $tone mkt-state-$state"]) }}>{{ $label }}</span>
