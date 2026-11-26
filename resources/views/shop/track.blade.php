<x-layouts.store title="অর্ডার ট্র্যাক">
    <div class="container-page max-w-3xl py-8 sm:py-12">
        <div class="text-center">
            <p class="eyebrow">অর্ডার কোথায়?</p>
            <h1 class="section-title mt-1">অর্ডার ট্র্যাক করুন</h1>
            <p class="mt-2 text-sm text-ink/60">অর্ডার নম্বর ও অর্ডারে দেওয়া মোবাইল নম্বর লিখুন।</p>
        </div>

        <form method="GET" action="{{ route('track.index') }}" class="card card-body mt-8 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <label for="order_number" class="label">অর্ডার নম্বর</label>
                <input id="order_number" name="order_number" value="{{ $number }}" required maxlength="30" class="input uppercase" placeholder="IM1001ABCD">
            </div>
            <div>
                <label for="phone" class="label">মোবাইল নম্বর</label>
                <input id="phone" type="tel" name="phone" value="{{ $phone }}" required maxlength="20" class="input" placeholder="01XXXXXXXXX">
            </div>
            <button class="btn btn-primary"><x-icon name="search" class="size-4" /> খুঁজুন</button>
        </form>

        @if ($incomplete)
            <p class="error mt-4 text-center">অর্ডার নম্বর ও মোবাইল নম্বর দুটিই দিন।</p>
        @endif

        @if ($searched && ! $order)
            <div class="card card-body mt-6 text-center" role="alert">
                <p class="font-semibold text-clay-600">কোনো অর্ডার পাওয়া যায়নি।</p>
                <p class="mt-1 text-sm text-ink/60">অর্ডার নম্বর ও মোবাইল নম্বর মিলিয়ে আবার চেষ্টা করুন।</p>
            </div>
        @elseif ($order)
            <div class="card card-body mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-mono text-lg text-leaf-900">{{ $order->order_number }}</h2>
                        <p class="text-xs text-ink/50">{{ bn_date($order->created_at, true) }}</p>
                    </div>
                    <div class="flex gap-2"><x-status-badge :status="$order->status" /><x-status-badge :status="$order->payment_status" /></div>
                </div>
                @if ($order->courier_name)
                    <p class="mt-3 text-sm">কুরিয়ার: <strong>{{ $order->courier_name }}</strong></p>
                @endif
                <div class="mt-6">@include('shop.partials.timeline')</div>
            </div>
            <div class="card card-body mt-6">
                <h2 class="font-display text-xl text-leaf-900">পণ্যসমূহ</h2>
                @include('shop.partials.order-items')
            </div>
        @endif
    </div>
</x-layouts.store>
