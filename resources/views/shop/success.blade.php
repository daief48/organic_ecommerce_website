<x-layouts.store title="অর্ডার সম্পন্ন">
    <x-shop-header title="ধন্যবাদ, আপনার অর্ডার এসেছে!" eyebrow="অর্ডার সম্পন্ন" :current="3" />
    <div class="container-page max-w-3xl pt-4">
        <div class="card card-body relative overflow-hidden text-center">
            <span class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-leaf-500 via-sun-400 to-leaf-500" aria-hidden="true"></span>
            <x-leaf class="sway no-print pointer-events-none absolute -left-3 bottom-2 size-16 text-leaf-100" />
            <x-bee class="sway no-print pointer-events-none absolute right-4 top-5 size-10" />
            <span class="pop mx-auto mt-2 grid size-20 place-items-center rounded-full bg-leaf-700 text-white ring-8 ring-leaf-100"><x-icon name="check" class="size-10" /></span>
            <p class="mx-auto mt-6 max-w-md text-sm leading-relaxed text-ink/70">আমরা শিগগিরই যাচাই করে অর্ডারটি নিশ্চিত করব।</p>
            <p class="mt-5 text-xs font-semibold text-ink/50">অর্ডার নম্বর</p>
            <p class="relative mx-auto mt-1 w-fit max-w-full select-all break-all rounded-2xl border-2 border-dashed border-sun-400 bg-sun-100/50 px-5 py-3 font-mono text-xl font-bold text-leaf-800 sm:px-8 sm:text-2xl">{{ $order->order_number }}</p>
            <p class="relative mt-3 text-xs text-ink/50">অর্ডার ট্র্যাক করতে এই নম্বর ও মোবাইল নম্বরটি লাগবে — সংরক্ষণ করে রাখুন।</p>
            <div class="no-print relative mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('track.index', ['order_number' => $order->order_number]) }}" class="btn btn-primary btn-lg"><x-icon name="truck" class="size-5" /> অর্ডার ট্র্যাক করুন</a>
                <a href="{{ route('products.index') }}" class="btn btn-outline btn-lg">আরও কেনাকাটা</a>
            </div>
        </div>

        <div class="no-print mt-8">
            <h2 class="text-center font-display text-xl text-leaf-900">এরপর যা হবে</h2>
            <ol class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach ([['phone', 'নিশ্চিতকরণ', 'আমরা অর্ডার যাচাই করে নিশ্চিত করি'], ['box', 'যত্নে প্যাকিং', 'নিরাপদভাবে প্যাকেট তৈরি করা হয়'], ['truck', 'ডেলিভারি', 'আপনার ঠিকানায় পৌঁছে যায়']] as [$icon, $label, $text])
                    <li data-reveal class="flex items-center gap-4 rounded-3xl border border-leaf-100 bg-white p-4 shadow-soft sm:flex-col sm:gap-3 sm:text-center">
                        <span class="hexagon grid h-14 w-12 shrink-0 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 text-white"><x-icon :name="$icon" class="size-5" /></span>
                        <span class="min-w-0">
                            <span class="block font-bold text-leaf-900">{{ $label }}</span>
                            <span class="block text-sm text-ink/60">{{ $text }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="card mt-8 overflow-hidden">
            <div class="hero-forest flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-white sm:px-6">
                <h2 class="flex items-center gap-3 font-display text-xl"><x-icon name="bag" class="size-5 text-sun-300" /> অর্ডারের বিবরণ</h2>
                <div class="flex flex-wrap gap-2"><x-status-badge :status="$order->status" /><x-status-badge :status="$order->payment_status" /></div>
            </div>
            <div class="card-body">
                @include('shop.partials.order-items')
                <div class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="min-w-0 break-words rounded-2xl bg-leaf-50 p-4">
                        <p class="flex items-center gap-2 font-semibold text-leaf-900"><x-icon name="pin" class="size-4 text-leaf-600" /> ডেলিভারি ঠিকানা</p>
                        <p class="mt-2">{{ $order->customer_name }}<br>{{ $order->phone }}<br>{{ $order->address }}</p>
                    </div>
                    <div class="min-w-0 break-words rounded-2xl bg-sun-100/50 p-4">
                        <p class="flex items-center gap-2 font-semibold text-leaf-900"><x-icon name="shield" class="size-4 text-sun-600" /> পেমেন্ট</p>
                        <p class="mt-2">{{ $order->payment_method_label }}</p>
                        @if ($order->advance_amount > 0)<p>অগ্রিম পাঠানোর মাধ্যম: {{ \App\Models\Order::PAYMENT_METHODS[$order->advance_method] ?? $order->advance_method }}</p>@endif
                        @if ($order->transaction_id)<p>ট্রানজ্যাকশন আইডি: {{ $order->transaction_id }}</p>@endif
                        @if ($order->zone)<p class="mt-1 text-ink/60">{{ $order->zone->name }}</p>@endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.store>
