<x-layouts.admin title="আমার ডেলিভারি">
    <div class="mx-auto max-w-2xl">
        <div class="grid grid-cols-2 gap-3">
            <div class="card p-4"><p class="text-sm text-ink/60">বাকি ডেলিভারি</p><p class="text-3xl font-bold text-leaf-800">{{ bn($activeCount) }}</p></div>
            <div class="card p-4"><p class="text-sm text-ink/60">আজ সম্পন্ন</p><p class="text-3xl font-bold text-leaf-800">{{ bn($completedToday) }}</p></div>
        </div>
        <div class="my-4 grid grid-cols-2 gap-2">
            <a href="{{ route('delivery.index') }}" class="btn {{ $done ? 'btn-outline' : 'btn-primary' }}">চলমান</a>
            <a href="{{ route('delivery.index', ['tab' => 'done']) }}" class="btn {{ $done ? 'btn-primary' : 'btn-outline' }}">শেষ হয়েছে</a>
        </div>

        <div class="space-y-3">
            @forelse ($orders as $order)
                <article class="card p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold">{{ $order->order_number }}</span>
                        <x-status-badge :status="$order->status" />
                    </div>
                    <p class="mt-2 font-semibold">{{ $order->customer_name }}</p>
                    <p class="mt-1 flex gap-2 text-sm"><x-icon name="pin" class="size-4 text-leaf-600" /> <span class="min-w-0 break-words">{{ $order->address }}</span></p>
                    @unless ($done)
                        <p class="mt-3 text-sm text-ink/60">আদায় করতে হবে <span class="ml-1 text-xl font-bold text-leaf-800">{{ money($order->payment_status === 'paid' ? 0 : $order->total) }}</span></p>
                        @if ($order->payment_status === 'pending_verification')<p class="text-xs text-sun-600">অনলাইন পেমেন্ট যাচাই বাকি</p>@endif
                    @endunless
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <a href="tel:{{ $order->phone }}" class="btn btn-accent"><x-icon name="phone" class="size-4" /> কল করুন</a>
                        <a href="{{ route('delivery.show', $order) }}" class="btn btn-outline">বিস্তারিত</a>
                    </div>
                </article>
            @empty
                <div class="card card-body text-center text-ink/50">{{ $done ? 'এখনো কোনো ডেলিভারি শেষ হয়নি।' : 'এখন আপনার জন্য কোনো অর্ডার নেই।' }}</div>
            @endforelse
        </div>
        {{ $orders->links() }}
    </div>
</x-layouts.admin>
