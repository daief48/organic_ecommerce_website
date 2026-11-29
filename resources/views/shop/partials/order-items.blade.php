{{-- Ordered lines and totals. Needs $order with items. --}}
<ul class="divide-y divide-dashed divide-leaf-200">
    @foreach ($order->items as $item)
        <li class="flex items-start gap-3 py-3 text-sm">
            <span class="hexagon grid h-10 w-9 shrink-0 place-items-center bg-leaf-100 text-leaf-700" aria-hidden="true"><x-icon name="leaf" class="size-4" /></span>
            <div class="min-w-0 flex-1 break-words">
                <p class="font-semibold text-leaf-900">{{ $item->product_name }}</p>
                <p class="text-xs text-ink/55">{{ $item->variant_label }} · {{ money($item->price) }} × {{ bn($item->quantity) }}</p>
            </div>
            <p class="whitespace-nowrap font-semibold text-leaf-900">{{ money($item->line_total) }}</p>
        </li>
    @endforeach
</ul>
<dl class="mt-3 space-y-2 border-t border-leaf-100 pt-3 text-sm">
    <div class="flex justify-between gap-3"><dt class="text-ink/60">পণ্যের মোট</dt><dd class="whitespace-nowrap font-semibold">{{ money($order->subtotal) }}</dd></div>
    @if ($order->discount > 0)
        <div class="flex justify-between gap-3 text-leaf-600"><dt class="min-w-0 break-words">ছাড় @if($order->coupon_code)({{ $order->coupon_code }})@endif</dt><dd class="whitespace-nowrap font-semibold">− {{ money($order->discount) }}</dd></div>
    @endif
    <div class="flex justify-between gap-3"><dt class="text-ink/60">ডেলিভারি চার্জ</dt><dd class="whitespace-nowrap font-semibold">{{ $order->delivery_fee > 0 ? money($order->delivery_fee) : 'ফ্রি' }}</dd></div>
    <div class="account-total"><dt>সর্বমোট</dt><dd class="whitespace-nowrap font-display text-xl">{{ money($order->total) }}</dd></div>
    @if ($order->advance_amount > 0)
        <div class="flex justify-between gap-3">
            <dt class="min-w-0">অগ্রিম <span class="badge {{ $order->advance_verified_at ? 'badge-green' : 'badge-yellow' }} ml-1">{{ $order->advance_verified_at ? 'যাচাই হয়েছে' : 'যাচাই বাকি' }}</span></dt>
            <dd class="whitespace-nowrap font-semibold">{{ money($order->advance_amount) }}</dd>
        </div>
        @unless ($order->status === 'cancelled')
            <div class="flex justify-between gap-3 font-bold text-leaf-900"><dt>বাকি দিতে হবে</dt><dd class="whitespace-nowrap">{{ money($order->amount_due) }}</dd></div>
        @endunless
    @endif
</dl>
<x-refund-note :order="$order" />
