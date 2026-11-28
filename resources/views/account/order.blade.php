@php
    $cancelled = $order->status === 'cancelled';
    $road = array_values(array_diff(array_keys(\App\Models\Order::STATUSES), ['cancelled']));
    $position = (int) array_search($order->status, $road, true);
@endphp
<x-layouts.store :title="'অর্ডার '.$order->order_number">
    <div class="container-page py-6 sm:py-10">
        <a href="{{ route('account.index') }}" class="btn btn-outline btn-sm no-print">← আমার অর্ডার</a>

        {{-- Where the order is now --}}
        <header class="rise relative mt-4 overflow-hidden rounded-[2rem] text-white shadow-lift {{ $cancelled ? 'bg-clay-600' : 'hero-forest' }}">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-leaves :count="5" />
            <div class="relative flex flex-wrap items-center gap-4 p-5 sm:p-7">
                <x-account-status-icon :status="$order->status" class="pop size-16 !bg-white !text-leaf-800" />
                <div class="min-w-0 flex-1">
                    <h1 class="font-display text-xl leading-snug sm:text-3xl sm:leading-snug">অর্ডার <span class="break-all font-mono text-sun-300">{{ $order->order_number }}</span></h1>
                    <p class="mt-1 text-sm text-white/75">{{ bn_date($order->created_at, true) }}</p>
                </div>
                <div class="flex w-full flex-wrap gap-2 sm:w-auto"><x-status-badge :status="$order->status" /><x-status-badge :status="$order->payment_status" /></div>
            </div>
            @unless ($cancelled)
                <div class="relative px-5 pb-5 sm:px-7" aria-hidden="true">
                    <div class="h-2 rounded-full bg-white/15">
                        <div class="grow-x h-full rounded-full bg-gradient-to-r from-sun-300 to-sun-400" style="width: {{ max(6, $position / (count($road) - 1) * 100) }}%"></div>
                    </div>
                </div>
            @endunless
        </header>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-6">
                <section class="card card-body">
                    <h2 class="account-heading"><span class="account-heading-icon"><x-icon name="bag" class="size-4" /></span> পণ্যসমূহ</h2>
                    <div class="mt-2">@include('shop.partials.order-items')</div>
                </section>
                <section class="card card-body text-sm">
                    <h2 class="account-heading"><span class="account-heading-icon"><x-icon name="truck" class="size-4" /></span> ডেলিভারি ও পেমেন্ট</h2>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="account-panel">
                            <x-icon name="pin" class="text-leaf-600" />
                            <div class="min-w-0 break-words">
                                <p class="font-semibold text-leaf-900">{{ $order->customer_name }} · {{ $order->phone }}</p>
                                <p class="mt-1">{{ $order->address }}</p>
                                @if ($order->zone)<p class="text-ink/60">{{ $order->zone->name }}</p>@endif
                            </div>
                        </div>
                        <div class="account-panel">
                            <x-icon name="shield" class="text-leaf-600" />
                            <div class="min-w-0 break-words">
                                <p>পেমেন্ট: <strong>{{ $order->payment_method_label }}</strong></p>
                                @if ($order->advance_amount > 0)<p class="mt-1">অগ্রিম পাঠানোর মাধ্যম: {{ \App\Models\Order::PAYMENT_METHODS[$order->advance_method] ?? $order->advance_method }}</p>@endif
                                @if ($order->transaction_id)<p class="mt-1">ট্রানজ্যাকশন আইডি: {{ $order->transaction_id }}</p>@endif
                                @if ($order->courier_name)<p class="mt-1">কুরিয়ার: {{ $order->courier_name }}</p>@endif
                            </div>
                        </div>
                    </div>
                    @if ($order->note)<p class="mt-3 break-words rounded-2xl border border-dashed border-sun-300 bg-sun-100/50 px-4 py-3">আপনার নোট: {{ $order->note }}</p>@endif
                </section>
            </div>

            <aside class="min-w-0 space-y-4">
                <div class="card card-body">
                    <h2 class="account-heading mb-5">অর্ডারের অবস্থা</h2>
                    @include('shop.partials.timeline')
                </div>
                @if ($order->canCustomerCancel())
                    <form method="POST" action="{{ route('account.orders.cancel', $order) }}" data-confirm="অর্ডারটি বাতিল করতে চান?" class="no-print">
                        @csrf
                        <button class="btn btn-danger btn-lg w-full"><x-icon name="close" class="size-4" /> অর্ডার বাতিল করুন</button>
                    </form>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.store>
