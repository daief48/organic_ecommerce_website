{{-- advance of a cash on delivery order, with the button to verify it --}}
@props(['order'])
@php $pending = $order->advanceIsPending(); @endphp
<div {{ $attributes->merge(['class' => 'fraud-advance'.($pending ? ' is-pending' : '')]) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="font-semibold text-leaf-900">অগ্রিম পেমেন্ট</p>
        <span class="badge badge-dot {{ $pending ? 'badge-yellow' : 'badge-green' }}">{{ $pending ? 'যাচাই বাকি' : 'যাচাই হয়েছে' }}</span>
    </div>
    <dl class="mt-3 space-y-1.5">
        <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">পরিমাণ</dt><dd class="font-bold">{{ money($order->advance_amount) }}</dd></div>
        <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">মাধ্যম</dt><dd>{{ \App\Models\Order::PAYMENT_METHODS[$order->advance_method] ?? '—' }}</dd></div>
        <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">TrxID</dt><dd class="min-w-0 break-all font-bold">{{ $order->transaction_id ?? '—' }}</dd></div>
        @if ($order->advance_verified_at)
            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-ink/60">যাচাইয়ের সময়</dt><dd>{{ bn_date($order->advance_verified_at, true) }}</dd></div>
        @endif
    </dl>
    @if ($pending && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
        <p class="mt-3 text-xs text-ink/70">যাচাই করার আগে বিকাশ/নগদের স্টেটমেন্টের সাথে TrxID ও টাকার পরিমাণ মিলিয়ে নিন।</p>
        <form method="POST" action="{{ route('admin.orders.payment', $order) }}" class="mt-3" data-confirm="স্টেটমেন্টে TrxID ও অগ্রিমের টাকা মিলিয়ে দেখেছেন?">
            @csrf @method('PATCH')
            <button class="btn btn-accent w-full"><x-icon name="check" class="size-4" /> অগ্রিম যাচাই করুন</button>
        </form>
    @endif
</div>
