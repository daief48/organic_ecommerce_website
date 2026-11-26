<x-layouts.admin :title="$order->order_number">
    <div class="mx-auto max-w-2xl space-y-4">
        <a href="{{ route('delivery.index') }}" class="btn btn-outline btn-sm">← আমার ডেলিভারি</a>

        <section class="card p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold">{{ $order->customer_name }}</h2>
                <x-status-badge :status="$order->status" />
            </div>
            <p class="mt-3 flex gap-2"><x-icon name="pin" class="text-leaf-600" /> <span class="min-w-0 whitespace-pre-line break-words">{{ $order->address }}</span></p>
            @if ($order->zone)<p class="ml-7 text-sm text-ink/50">{{ $order->zone->name }}</p>@endif
            @if ($order->note)<p class="mt-3 break-words rounded-2xl bg-leaf-50 px-4 py-2 text-sm"><strong>গ্রাহকের নোট:</strong> {{ $order->note }}</p>@endif
            <a href="tel:{{ $order->phone }}" class="btn btn-accent btn-lg mt-4 w-full"><x-icon name="phone" /> {{ $order->phone }}</a>
        </section>

        <section class="card !bg-leaf-50 p-5 text-center">
            <p class="text-sm font-semibold text-ink/60">গ্রাহকের কাছ থেকে আদায় করুন</p>
            <p class="mt-1 text-4xl font-bold text-leaf-800">{{ money($order->payment_status === 'paid' || $order->status === 'cancelled' ? 0 : $order->total) }}</p>
            <p class="mt-1 text-sm">{{ $order->payment_method_label }} · {{ $order->payment_status_label }}</p>
            @if ($order->payment_status === 'pending_verification')
                <p class="mt-3 rounded-2xl bg-sun-100 px-4 py-2 text-sm text-sun-600">অনলাইন পেমেন্ট যাচাই বাকি। টাকা নেওয়ার আগে অফিসে ফোন করে নিশ্চিত হোন।</p>
            @endif
        </section>

        <section class="card p-5">
            <h2 class="font-bold text-leaf-900">পণ্যসমূহ</h2>
            <ul class="mt-2 divide-y divide-leaf-100 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3 py-2"><span>{{ $item->product_name }} ({{ $item->variant_label }})</span><span class="shrink-0 font-semibold">× {{ bn($item->quantity) }}</span></li>
                @endforeach
            </ul>
        </section>

        @if ($order->status === 'out_for_delivery')
            <form method="POST" action="{{ route('delivery.status', $order) }}" data-confirm="পণ্য পৌঁছে দিয়েছেন ও টাকা বুঝে নিয়েছেন?">
                @csrf @method('PATCH')
                <input type="hidden" name="action" value="complete">
                <button class="btn btn-primary btn-lg w-full"><x-icon name="check" /> ডেলিভারি সম্পন্ন</button>
            </form>
        @elseif (! in_array($order->status, ['completed', 'cancelled'], true))
            <p class="card p-4 text-center text-sm text-ink/60">অফিস থেকে ডেলিভারিতে পাঠানো হলে সম্পন্ন করার বাটন দেখা যাবে।</p>
        @endif

        @unless (in_array($order->status, ['completed', 'cancelled'], true))
            <form method="POST" action="{{ route('delivery.status', $order) }}" class="card space-y-3 p-5">
                @csrf @method('PATCH')
                <input type="hidden" name="action" value="note">
                <x-field name="note" type="textarea" label="কোনো সমস্যা হয়েছে?" placeholder="যেমন: ফোন ধরছেন না, ঠিকানা পাওয়া যাচ্ছে না" maxlength="200" required />
                <button class="btn btn-outline w-full">অফিসকে জানান</button>
            </form>
        @endunless

        @php $notes = $order->histories->filter(fn ($h) => str_starts_with((string) $h->note, 'ডেলিভারি সমস্যা')); @endphp
        @if ($notes->isNotEmpty())
            <section class="card p-5 text-sm">
                <h2 class="font-bold text-leaf-900">আপনার জানানো সমস্যা</h2>
                @foreach ($notes as $history)
                    <p class="mt-2 break-words">{{ $history->note }} <span class="block text-xs text-ink/50">{{ bn_date($history->created_at, true) }}</span></p>
                @endforeach
            </section>
        @endif
    </div>
</x-layouts.admin>
