<x-layouts.store title="অর্ডার সম্পন্ন">
    <div class="container-page max-w-3xl py-10 sm:py-14">
        <div class="card card-body text-center">
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-leaf-700 text-white ring-8 ring-leaf-100"><x-icon name="check" class="size-8" /></span>
            <h1 class="section-title mt-5">ধন্যবাদ, আপনার অর্ডার এসেছে!</h1>
            <p class="mt-2 text-sm text-ink/60">আমরা শিগগিরই যাচাই করে অর্ডারটি নিশ্চিত করব।</p>
            <p class="mt-5 text-xs font-semibold text-ink/50">অর্ডার নম্বর</p>
            <p class="mx-auto mt-1 w-fit select-all rounded-2xl border border-dashed border-leaf-300 bg-leaf-50 px-6 py-3 font-mono text-xl font-bold text-leaf-800">{{ $order->order_number }}</p>
            <p class="mt-3 text-xs text-ink/50">অর্ডার ট্র্যাক করতে এই নম্বর ও মোবাইল নম্বরটি লাগবে — সংরক্ষণ করে রাখুন।</p>
        </div>

        <div class="card card-body mt-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display text-xl text-leaf-900">অর্ডারের বিবরণ</h2>
                <div class="flex gap-2"><x-status-badge :status="$order->status" /><x-status-badge :status="$order->payment_status" /></div>
            </div>
            @include('shop.partials.order-items')
            <div class="mt-5 grid gap-4 rounded-2xl bg-leaf-50 p-4 text-sm sm:grid-cols-2">
                <div>
                    <p class="font-semibold text-leaf-900">ডেলিভারি ঠিকানা</p>
                    <p class="mt-1">{{ $order->customer_name }}<br>{{ $order->phone }}<br>{{ $order->address }}</p>
                </div>
                <div>
                    <p class="font-semibold text-leaf-900">পেমেন্ট</p>
                    <p class="mt-1">{{ $order->payment_method_label }}</p>
                    @if ($order->transaction_id)<p>ট্রানজ্যাকশন আইডি: {{ $order->transaction_id }}</p>@endif
                    @if ($order->zone)<p class="mt-1 text-ink/60">{{ $order->zone->name }}</p>@endif
                </div>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('track.index', ['order_number' => $order->order_number]) }}" class="btn btn-primary"><x-icon name="truck" class="size-4" /> অর্ডার ট্র্যাক করুন</a>
            <a href="{{ route('products.index') }}" class="btn btn-outline">আরও কেনাকাটা</a>
        </div>
    </div>
</x-layouts.store>
