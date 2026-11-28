<x-layouts.admin title="আমার ডেলিভারি">
    <div class="mx-auto max-w-2xl">
        <div class="grid grid-cols-2 gap-3">
            @foreach ([
                ['truck', 'বাকি ডেলিভারি', $activeCount, 'bg-sun-100 text-sun-600', 'bg-sun-400'],
                ['check', 'আজ সম্পন্ন', $completedToday, 'bg-leaf-100 text-leaf-700', 'bg-leaf-500'],
            ] as [$icon, $label, $count, $tone, $glow])
                <div class="card kpi relative overflow-hidden p-4">
                    <span class="kpi-glow {{ $glow }}" aria-hidden="true"></span>
                    <span class="grid size-10 place-items-center rounded-2xl {{ $tone }}"><x-icon :name="$icon" /></span>
                    <p class="mt-3 text-sm font-semibold text-ink/60">{{ $label }}</p>
                    <p class="font-display text-3xl leading-snug text-leaf-900">{{ bn($count) }}</p>
                </div>
            @endforeach
        </div>

        <nav class="account-tabs my-4">
            <a href="{{ route('delivery.index') }}" class="account-tab" @if (! $done) aria-current="page" @endif>চলমান</a>
            <a href="{{ route('delivery.index', ['tab' => 'done']) }}" class="account-tab" @if ($done) aria-current="page" @endif>শেষ হয়েছে</a>
        </nav>

        <div class="space-y-4">
            @forelse ($orders as $order)
                <article class="card overflow-hidden">
                    <div class="flex items-center gap-3 border-b border-leaf-100 bg-leaf-50/60 px-4 py-3">
                        <x-account-status-icon :status="$order->status" class="size-10" />
                        <span class="min-w-0 flex-1 break-all font-mono text-sm font-bold text-leaf-900">{{ $order->order_number }}</span>
                        <x-status-badge :status="$order->status" />
                    </div>
                    <div class="p-4">
                        <p class="break-words text-lg font-bold text-leaf-900">{{ $order->customer_name }}</p>
                        <p class="mt-1 flex gap-2"><x-icon name="pin" class="mt-0.5 text-leaf-600" /> <span class="min-w-0 break-words">{{ $order->address }}</span></p>
                        @unless ($done)
                            <p class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-sun-100/60 px-4 py-3 text-sm font-semibold text-ink/65">আদায় করতে হবে <span class="font-display text-2xl text-leaf-900">{{ money($order->amount_due) }}</span></p>
                            @if ($order->advance_amount > 0)<p class="mt-2 text-sm font-semibold {{ $order->advance_verified_at ? 'text-leaf-700' : 'text-sun-600' }}">অগ্রিম {{ money($order->advance_amount) }} — {{ $order->advance_verified_at ? 'যাচাই হয়েছে' : 'যাচাই বাকি' }}</p>@endif
                            @if ($order->payment_status === 'pending_verification')<p class="mt-2 text-sm font-semibold text-sun-600">অনলাইন পেমেন্ট যাচাই বাকি</p>@endif
                        @endunless
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <a href="tel:{{ $order->phone }}" class="btn btn-accent account-tap"><x-icon name="phone" class="size-4" /> কল করুন</a>
                            <a href="{{ route('delivery.show', $order) }}" class="btn btn-primary account-tap">বিস্তারিত <x-icon name="arrow" class="size-4" /></a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="card card-body py-12 text-center">
                    <span class="mx-auto grid size-20 place-items-center rounded-full bg-leaf-50"><x-bee class="sway size-12" /></span>
                    <p class="mt-4 font-semibold text-ink/60">{{ $done ? 'এখনো কোনো ডেলিভারি শেষ হয়নি।' : 'এখন আপনার জন্য কোনো অর্ডার নেই।' }}</p>
                </div>
            @endforelse
        </div>
        {{ $orders->links() }}
    </div>
</x-layouts.admin>
