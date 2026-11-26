<x-layouts.store :title="'অর্ডার '.$order->order_number">
    <div class="container-page py-8 sm:py-12">
        <a href="{{ route('account.index') }}" class="text-sm font-semibold text-leaf-600 hover:underline">← আমার অর্ডার</a>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="section-title">অর্ডার <span class="font-mono">{{ $order->order_number }}</span></h1>
                <p class="text-sm text-ink/50">{{ bn_date($order->created_at, true) }}</p>
            </div>
            <div class="flex gap-2"><x-status-badge :status="$order->status" /><x-status-badge :status="$order->payment_status" /></div>
        </div>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
            <div class="space-y-6">
                <section class="card card-body">
                    <h2 class="font-display text-xl text-leaf-900">পণ্যসমূহ</h2>
                    @include('shop.partials.order-items')
                </section>
                <section class="card card-body text-sm">
                    <h2 class="font-display text-xl text-leaf-900">ডেলিভারি ও পেমেন্ট</h2>
                    <p class="mt-3">{{ $order->customer_name }} · {{ $order->phone }}</p>
                    <p>{{ $order->address }}</p>
                    @if ($order->zone)<p class="text-ink/60">{{ $order->zone->name }}</p>@endif
                    <p class="mt-3">পেমেন্ট: <strong>{{ $order->payment_method_label }}</strong></p>
                    @if ($order->transaction_id)<p>ট্রানজ্যাকশন আইডি: {{ $order->transaction_id }}</p>@endif
                    @if ($order->courier_name)<p>কুরিয়ার: {{ $order->courier_name }}</p>@endif
                    @if ($order->note)<p class="mt-3 text-ink/60">আপনার নোট: {{ $order->note }}</p>@endif
                </section>
            </div>

            <aside class="space-y-4">
                <div class="card card-body">
                    <h2 class="mb-4 font-display text-xl text-leaf-900">অর্ডারের অবস্থা</h2>
                    @include('shop.partials.timeline')
                </div>
                @if ($order->canCustomerCancel())
                    <form method="POST" action="{{ route('account.orders.cancel', $order) }}" data-confirm="অর্ডারটি বাতিল করতে চান?">
                        @csrf
                        <button class="btn btn-danger w-full">অর্ডার বাতিল করুন</button>
                    </form>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.store>
