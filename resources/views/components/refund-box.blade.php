{{-- staff only: money taken on a cancelled order, and what was done with it --}}
@props(['order'])
@php
    $received = $order->money_received;
    $limit = $order->refundable_amount;
@endphp
<div id="refund" {{ $attributes->merge(['class' => 'fraud-advance'.($order->refundIsPending() ? ' is-pending' : '')]) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="font-semibold text-leaf-900">টাকা ফেরত</p>
        @if ($order->refund_status)
            <span class="badge badge-dot {{ $order->refund_status === 'refunded' ? 'badge-green' : 'badge-gray' }}">{{ \App\Models\Order::REFUND_STATUSES[$order->refund_status] }}</span>
        @else
            <span class="badge badge-dot badge-yellow">সিদ্ধান্ত বাকি</span>
        @endif
    </div>

    @if ($order->refund_status)
        <dl class="mt-3 space-y-1.5">
            @if ($order->refund_status === 'refunded')
                <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">ফেরত দেওয়া</dt><dd class="font-bold">{{ money($order->refund_amount) }}</dd></div>
                <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">মাধ্যম</dt><dd>{{ \App\Models\Order::REFUND_METHODS[$order->refund_method] ?? '—' }}</dd></div>
                @if ($order->refund_trx)<div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">TrxID</dt><dd class="min-w-0 break-all font-bold">{{ $order->refund_trx }}</dd></div>@endif
            @endif
            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">লিখেছেন</dt><dd>{{ $order->refundUser?->name ?? '—' }} · {{ bn_date($order->refunded_at, true) }}</dd></div>
        </dl>
        @if ($order->refund_note)<p class="mt-2 break-words rounded-xl bg-leaf-50 px-3 py-2">{{ $order->refund_note }}</p>@endif
        @if (auth()->user()->role === 'owner')
            <form method="POST" action="{{ route('admin.orders.refund.destroy', $order) }}" class="mt-3" data-confirm="ফেরতের এই হিসাব মুছে আবার লিখবেন?">
                @csrf @method('DELETE')
                <button class="btn btn-outline btn-sm">ভুল হলে মুছে আবার লিখুন</button>
            </form>
        @endif
    @else
        <p class="mt-2">
            @if ($received > 0)
                এই অর্ডারে <strong>{{ money($received) }}</strong> নেওয়া হয়েছিল (যাচাই করা)।
            @else
                গ্রাহক <strong>{{ money($limit) }}</strong> পাঠানোর কথা জানিয়েছিলেন, কিন্তু যাচাই হয়নি। আগে স্টেটমেন্ট মিলিয়ে দেখুন।
            @endif
        </p>
        <p class="mt-1 break-all text-xs text-ink/60">{{ \App\Models\Order::PAYMENT_METHODS[$order->advance_method ?? $order->payment_method] ?? '' }} · TrxID: {{ $order->transaction_id ?? '—' }} · {{ $order->phone }}</p>
        <p class="mt-1 text-xs text-ink/60">আগে বিকাশ/নগদে টাকা পাঠান, তারপর এখানে লিখুন। সাইট নিজে টাকা পাঠায় না।</p>

        <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="mt-3 space-y-3" data-confirm="ফেরতের হিসাব সংরক্ষণ করবেন?"
              x-data="{ decision: @js(old('refund_status', 'refunded')), via: @js(old('refund_method', $order->advance_method ?? ($order->payment_method === 'cod' ? 'bkash' : $order->payment_method))) }">
            @csrf
            <fieldset class="min-w-0">
                <legend class="label">সিদ্ধান্ত</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Models\Order::REFUND_STATUSES as $key => $label)
                        @continue($key === 'not_received' && $received > 0)
                        <label class="ord-pill"><input type="radio" name="refund_status" value="{{ $key }}" class="sr-only" x-model="decision" @checked(old('refund_status', 'refunded') === $key)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('refund_status')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="space-y-3" x-show="decision === 'refunded'">
                <label class="block"><span class="label">ফেরতের পরিমাণ (৳)</span>
                    <input class="input" type="number" step="0.01" min="1" max="{{ $limit }}" name="refund_amount" value="{{ old('refund_amount', $limit) }}" :disabled="decision !== 'refunded'" :required="decision === 'refunded'">
                </label>
                @error('refund_amount')<p class="error">{{ $message }}</p>@enderror
                <label class="block"><span class="label">কীভাবে ফেরত দিলেন</span>
                    <select class="input" name="refund_method" x-model="via" :disabled="decision !== 'refunded'">
                        @foreach (\App\Models\Order::REFUND_METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </label>
                @error('refund_method')<p class="error">{{ $message }}</p>@enderror
                <label class="block" x-show="via !== 'cash'"><span class="label">ফেরতের ট্রানজ্যাকশন আইডি</span>
                    <input class="input uppercase" name="refund_trx" value="{{ old('refund_trx') }}" maxlength="60" autocomplete="off" :disabled="decision !== 'refunded' || via === 'cash'" :required="decision === 'refunded' && via !== 'cash'">
                </label>
                @error('refund_trx')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="block"><span class="label">নোট <span class="font-normal text-ink/50" x-text="decision === 'kept' ? '(কারণ লিখতেই হবে)' : '(কম ফেরত দিলে কারণ লিখুন)'"></span></span>
                <input class="input" name="refund_note" value="{{ old('refund_note') }}" maxlength="200" :required="decision === 'kept'">
            </label>
            @error('refund_note')<p class="error">{{ $message }}</p>@enderror
            <button class="btn btn-accent w-full"><x-icon name="check" class="size-4" /> হিসাব সংরক্ষণ করুন</button>
        </form>
    @endif
</div>
