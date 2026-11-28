<x-layouts.admin :title="$order->order_number">
    @php $closed = in_array($order->status, ['completed', 'cancelled'], true); @endphp
    <div class="mx-auto max-w-2xl space-y-4">
        <a href="{{ route('delivery.index') }}" class="btn btn-outline account-tap">← আমার ডেলিভারি</a>

        <section class="card p-5">
            <div class="flex items-center gap-3">
                <x-account-status-icon :status="$order->status" class="size-12" />
                <div class="min-w-0 flex-1">
                    <h2 class="break-words text-xl text-leaf-900">{{ $order->customer_name }}</h2>
                    <x-status-badge :status="$order->status" />
                </div>
            </div>
            <div class="account-panel mt-4">
                <x-icon name="pin" class="text-leaf-600" />
                <div class="min-w-0">
                    <p class="whitespace-pre-line break-words text-lg leading-relaxed">{{ $order->address }}</p>
                    @if ($order->zone)<p class="text-sm text-ink/55">{{ $order->zone->name }}</p>@endif
                </div>
            </div>
            @if ($order->note)<p class="mt-3 break-words rounded-2xl border border-dashed border-sun-300 bg-sun-100/50 px-4 py-3 text-sm"><strong>গ্রাহকের নোট:</strong> {{ $order->note }}</p>@endif
            <a href="tel:{{ $order->phone }}" class="btn btn-accent btn-lg account-tap mt-4 w-full"><x-icon name="phone" /> {{ $order->phone }}</a>
        </section>

        <section class="hero-forest relative overflow-hidden rounded-3xl p-5 text-center text-white shadow-lift">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <div class="relative">
                <p class="text-sm font-semibold text-leaf-100/80">গ্রাহকের কাছ থেকে আদায় করুন</p>
                <p class="mt-1 font-display text-4xl leading-snug text-sun-300 sm:text-5xl sm:leading-snug">{{ money($order->amount_due) }}</p>
                <p class="mt-1 text-sm">{{ $order->payment_method_label }} · {{ $order->payment_status_label }}</p>
                @if ($order->advance_amount > 0)
                    <p class="mt-2 text-sm">সর্বমোট {{ money($order->total) }} · অগ্রিম {{ money($order->advance_amount) }} ({{ $order->advance_verified_at ? 'যাচাই হয়েছে' : 'যাচাই বাকি' }})</p>
                    @if ($order->advanceIsPending() && ! $closed)
                        <p class="mt-3 rounded-2xl bg-sun-100 px-4 py-3 text-sm font-semibold text-leaf-900">অগ্রিম পেমেন্ট যাচাই বাকি। টাকা নেওয়ার আগে অফিসে ফোন করে নিশ্চিত হোন।</p>
                    @endif
                @endif
                @if ($order->payment_status === 'pending_verification')
                    <p class="mt-3 rounded-2xl bg-sun-100 px-4 py-3 text-sm font-semibold text-leaf-900">অনলাইন পেমেন্ট যাচাই বাকি। টাকা নেওয়ার আগে অফিসে ফোন করে নিশ্চিত হোন।</p>
                @endif
            </div>
        </section>

        <section class="card p-5">
            <h2 class="admin-heading">পণ্যসমূহ</h2>
            <ul class="mt-2 divide-y divide-dashed divide-leaf-200">
                @foreach ($order->items as $item)
                    <li class="flex items-center justify-between gap-3 py-3"><span class="min-w-0 break-words">{{ $item->product_name }} ({{ $item->variant_label }})</span><span class="shrink-0 rounded-full bg-leaf-100 px-3 py-1 font-bold text-leaf-800">× {{ bn($item->quantity) }}</span></li>
                @endforeach
            </ul>
        </section>

        @if ($order->status === 'out_for_delivery')
            {{-- stays at the bottom of the screen until scrolled to its own place --}}
            <form method="POST" action="{{ route('delivery.status', $order) }}" data-confirm="পণ্য পৌঁছে দিয়েছেন ও টাকা বুঝে নিয়েছেন?" class="sticky bottom-3 z-20">
                @csrf @method('PATCH')
                <input type="hidden" name="action" value="complete">
                <button class="btn btn-primary btn-lg account-tap w-full !shadow-lift"><x-icon name="check" /> ডেলিভারি সম্পন্ন</button>
            </form>
        @elseif (! $closed)
            <p class="rounded-3xl border border-dashed border-leaf-300 bg-leaf-50 p-4 text-center text-sm font-semibold text-ink/60">অফিস থেকে ডেলিভারিতে পাঠানো হলে সম্পন্ন করার বাটন দেখা যাবে।</p>
        @endif

        @unless ($closed)
            <form method="POST" action="{{ route('delivery.status', $order) }}" class="card space-y-3 p-5">
                @csrf @method('PATCH')
                <input type="hidden" name="action" value="note">
                <x-field name="note" type="textarea" label="কোনো সমস্যা হয়েছে?" placeholder="যেমন: ফোন ধরছেন না, ঠিকানা পাওয়া যাচ্ছে না" maxlength="200" required />
                <button class="btn btn-outline account-tap w-full"><x-icon name="message" class="size-4" /> অফিসকে জানান</button>
            </form>
        @endunless

        @php $notes = $order->histories->filter(fn ($h) => str_starts_with((string) $h->note, 'ডেলিভারি সমস্যা')); @endphp
        @if ($notes->isNotEmpty())
            <section class="card p-5 text-sm">
                <h2 class="admin-heading">আপনার জানানো সমস্যা</h2>
                @foreach ($notes as $history)
                    <p class="mt-3 break-words rounded-2xl bg-clay-100/60 px-4 py-3">{{ $history->note }} <span class="block text-xs text-ink/55">{{ bn_date($history->created_at, true) }}</span></p>
                @endforeach
            </section>
        @endif
    </div>
</x-layouts.admin>
