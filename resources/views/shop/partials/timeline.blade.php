{{-- Order status timeline. Needs $order with histories. Staff notes are intentionally not shown. --}}
@php
    $statuses = \App\Models\Order::STATUSES;
    $reachedAt = $order->histories->keyBy('status')->map->created_at;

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
            $cancelled = $step === 'cancelled';
        @endphp
        <li class="relative flex gap-4 pb-6 last:pb-0" @if($i === $currentIndex) aria-current="step" @endif>
            @unless ($loop->last)
                <span class="absolute left-4 top-8 h-[calc(100%-2rem)] w-0.5 {{ $i < $currentIndex ? 'bg-leaf-500' : 'bg-leaf-100' }}"></span>
            @endunless
            <span class="grid size-8 shrink-0 place-items-center rounded-full text-xs font-bold {{ $cancelled ? 'bg-clay-600 text-white' : ($done ? 'bg-leaf-700 text-white' : 'border-2 border-leaf-200 bg-white text-ink/40') }} {{ $i === $currentIndex ? 'ring-4 '.($cancelled ? 'ring-clay-100' : 'ring-leaf-100') : '' }}">
                @if ($cancelled)<x-icon name="close" class="size-4" />@elseif ($done)<x-icon name="check" class="size-4" />@else{{ bn($i + 1) }}@endif
            </span>
            <div class="pt-1">
                <p class="text-sm font-semibold {{ $cancelled ? 'text-clay-600' : ($done ? 'text-leaf-900' : 'text-ink/40') }}">{{ $statuses[$step] ?? $step }}</p>
                @if ($done && isset($reachedAt[$step]))
                    <p class="text-xs text-ink/50">{{ bn_date($reachedAt[$step], true) }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
