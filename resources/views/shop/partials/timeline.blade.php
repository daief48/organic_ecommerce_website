{{-- Order status timeline. Needs $order with histories. Staff notes are intentionally not shown. --}}
@php
    $statuses = \App\Models\Order::STATUSES;
    // first row per status: later rows (rider notes, payment checks) reuse the status
    $reachedAt = $order->histories->unique('status')->keyBy('status')->map->created_at;
    $icons = ['pending' => 'bag', 'confirmed' => 'check', 'packing' => 'box', 'out_for_delivery' => 'truck', 'completed' => 'home', 'cancelled' => 'close'];

    if ($order->status === 'cancelled') {
        $steps = $order->histories->pluck('status')->unique()->values()->all();
        $currentIndex = count($steps) - 1;
    } else {
        $steps = array_values(array_diff(array_keys($statuses), ['cancelled']));
        $currentIndex = array_search($order->status, $steps, true);
    }
@endphp
<ol>
    @foreach ($steps as $i => $step)
        @php
            $done = $i <= $currentIndex;
            $current = $i === $currentIndex;
            $cancelled = $step === 'cancelled';
            $state = $cancelled ? 'is-cancelled' : ($current && $step !== 'completed' ? 'is-current' : ($done ? 'is-done' : 'is-next'));
        @endphp
        <li class="account-step {{ $state }}" @if($current) aria-current="step" @endif>
            @unless ($loop->last)
                <span class="account-step-line {{ $i < $currentIndex ? 'is-filled' : '' }}" aria-hidden="true"></span>
            @endunless
            <span class="account-step-dot {{ $state === 'is-current' ? 'beacon' : '' }}">
                <x-icon :name="$cancelled ? 'close' : ($done && ! $current ? 'check' : ($icons[$step] ?? 'check'))" class="size-4" />
            </span>
            <div class="account-step-text">
                <p class="account-step-name">{{ $statuses[$step] ?? $step }}</p>
                @if ($done && isset($reachedAt[$step]))
                    <p class="text-xs text-ink/55">{{ bn_date($reachedAt[$step], true) }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
