{{-- Ordered lines and totals. Needs $order with items. --}}
<ul class="divide-y divide-leaf-100">
    @foreach ($order->items as $item)
        <li class="flex items-start justify-between gap-3 py-3 text-sm">
            <div class="min-w-0">
                <p class="font-semibold text-leaf-900">{{ $item->product_name }}</p>
                <p class="text-xs text-ink/50">{{ $item->variant_label }} · {{ money($item->price) }} × {{ bn($item->quantity) }}</p>
            </div>
            <p class="whitespace-nowrap font-semibold">{{ money($item->line_total) }}</p>
        </li>
    @endforeach
</ul>
<dl class="mt-3 space-y-2 border-t border-leaf-100 pt-3 text-sm">
    <div class="flex justify-between"><dt class="text-ink/60">পণ্যের মোট</dt><dd>{{ money($order->subtotal) }}</dd></div>
    @if ($order->discount > 0)
        <div class="flex justify-between text-leaf-600"><dt>ছাড় @if($order->coupon_code)({{ $order->coupon_code }})@endif</dt><dd>− {{ money($order->discount) }}</dd></div>
    @endif
    <div class="flex justify-between"><dt class="text-ink/60">ডেলিভারি চার্জ</dt><dd>{{ $order->delivery_fee > 0 ? money($order->delivery_fee) : 'ফ্রি' }}</dd></div>
    <div class="flex justify-between border-t border-leaf-100 pt-2 text-base font-bold text-leaf-900"><dt>সর্বমোট</dt><dd>{{ money($order->total) }}</dd></div>
</dl>
