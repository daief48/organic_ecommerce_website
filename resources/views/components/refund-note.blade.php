{{-- customer facing: where their money stands after a cancel. Staff notes are never shown. --}}
@props(['order'])
@if ($order->status === 'cancelled' && $order->refundable_amount > 0)
    <div {{ $attributes->merge(['class' => 'mt-3 rounded-2xl border border-sun-300 bg-sun-100 px-4 py-3 text-sm']) }}>
        <p class="font-bold text-leaf-900">টাকা ফেরত</p>
        @if ($order->refund_status === 'refunded')
            <p class="mt-1"><strong>{{ money($order->refund_amount) }}</strong> {{ \App\Models\Order::REFUND_METHODS[$order->refund_method] ?? '' }}-এ ফেরত দেওয়া হয়েছে ({{ bn_date($order->refunded_at) }})।</p>
            @if ($order->refund_trx)<p class="break-all">ট্রানজ্যাকশন আইডি: <strong>{{ $order->refund_trx }}</strong></p>@endif
            @if ((float) $order->refund_amount < $order->refundable_amount)<p class="mt-1">বাকি টাকার বিষয়ে জানতে আমাদের সাথে যোগাযোগ করুন।</p>@endif
        @elseif ($order->refund_status === 'kept')
            <p class="mt-1">এই অর্ডারের টাকা ফেরত দেওয়া হচ্ছে না। বিস্তারিত জানতে আমাদের সাথে যোগাযোগ করুন।</p>
        @elseif ($order->refund_status === 'not_received')
            <p class="mt-1">আমাদের হিসাবে এই অর্ডারের কোনো টাকা পাওয়া যায়নি। টাকা পাঠিয়ে থাকলে ট্রানজ্যাকশন আইডিসহ যোগাযোগ করুন।</p>
        @else
            <p class="mt-1">আপনার পাঠানো টাকার বিষয়টি আমরা যাচাই করছি। প্রয়োজনে আমাদের সাথে যোগাযোগ করুন।</p>
        @endif
    </div>
@endif
