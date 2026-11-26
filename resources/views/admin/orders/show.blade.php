<x-layouts.admin :title="'অর্ডার '.$order->order_number">
    <x-slot:actions>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">← সব অর্ডার</a>
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-primary btn-sm"><x-icon name="print" class="size-4" /> ইনভয়েস</a>
    </x-slot:actions>

    @php
        $open = ! in_array($order->status, ['completed', 'cancelled'], true);
        $actionLabels = ['confirmed' => 'অর্ডার নিশ্চিত করুন', 'packing' => 'প্যাকেট তৈরি শুরু', 'out_for_delivery' => 'ডেলিভারিতে পাঠান', 'completed' => 'সম্পন্ন করুন', 'cancelled' => 'অর্ডার বাতিল করুন'];
    @endphp

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <section class="card overflow-hidden">
                <div class="flex flex-wrap items-center gap-2 px-5 py-4">
                    <h2 class="font-display text-lg text-leaf-900">পণ্যসমূহ</h2>
                    <x-status-badge :status="$order->status" />
                    <span class="ml-auto text-sm text-ink/50">{{ bn_date($order->created_at, true) }}</span>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>পণ্য</th><th>দাম</th><th>পরিমাণ</th><th class="text-right">মোট</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>{{ $item->product_name }}<span class="block text-xs text-ink/50">{{ $item->variant_label }}</span></td>
                                    <td class="whitespace-nowrap">{{ money($item->price) }}</td>
                                    <td>{{ bn($item->quantity) }}</td>
                                    <td class="whitespace-nowrap text-right">{{ money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="ml-auto max-w-xs space-y-1.5 p-5 text-sm">
                    <div class="flex justify-between gap-6"><dt>পণ্যের দাম</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if ($order->discount > 0)
                        <div class="flex justify-between gap-6 text-clay-600"><dt>ছাড় @if($order->coupon_code)({{ $order->coupon_code }})@endif</dt><dd>− {{ money($order->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-6"><dt>ডেলিভারি খরচ</dt><dd>{{ money($order->delivery_fee) }}</dd></div>
                    <div class="flex justify-between gap-6 border-t border-leaf-100 pt-2 text-base font-bold text-leaf-800"><dt>সর্বমোট</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
            </section>

            <section class="card card-body">
                <h2 class="font-display text-lg text-leaf-900">অবস্থার ইতিহাস</h2>
                <ol class="mt-4 space-y-4 border-l-2 border-leaf-100 pl-5">
                    @forelse ($order->histories as $history)
                        <li class="relative">
                            <span class="absolute -left-[27px] top-1.5 size-3 rounded-full ring-4 ring-white {{ $history->status === 'cancelled' ? 'bg-clay-500' : 'bg-leaf-500' }}"></span>
                            <p class="font-semibold">{{ $history->status_label }}</p>
                            @if ($history->note)<p class="break-words text-sm text-ink/70">{{ $history->note }}</p>@endif
                            <p class="text-xs text-ink/50">{{ bn_date($history->created_at, true) }}@if($history->user) · {{ $history->user->name }}@endif</p>
                        </li>
                    @empty
                        <li class="text-sm text-ink/50">কোনো ইতিহাস নেই।</li>
                    @endforelse
                </ol>
            </section>
        </div>

        <div class="min-w-0 space-y-6">
            <section class="card card-body">
                <h2 class="font-display text-lg text-leaf-900">পরবর্তী ধাপ</h2>
                @if ($order->nextStatuses())
                    @if ($order->payment_status === 'pending_verification')
                        <p class="mt-2 rounded-2xl bg-sun-100 px-4 py-2 text-sm text-sun-600">অনলাইন পেমেন্ট এখনো যাচাই হয়নি।</p>
                    @endif
                    @if (in_array('out_for_delivery', $order->nextStatuses(), true) && ! $order->delivery_user_id && ! $order->courier_name)
                        <p class="mt-2 rounded-2xl bg-sun-100 px-4 py-2 text-sm text-sun-600">ডেলিভারি কর্মী বা কুরিয়ার এখনো ঠিক করা হয়নি।</p>
                    @endif
                    <div class="mt-3 space-y-2">
                        @foreach ($order->nextStatuses() as $next)
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" @if($next === 'cancelled') data-confirm="অর্ডারটি বাতিল করবেন? পণ্যের মজুত ফেরত যাবে।" @elseif($next === 'completed') data-confirm="অর্ডারটি সম্পন্ন হিসেবে চিহ্নিত করবেন?" @endif>
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button class="btn w-full {{ $next === 'cancelled' ? 'btn-danger' : 'btn-primary' }}">{{ $actionLabels[$next] ?? $next }}</button>
                            </form>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 text-sm text-ink/60">এই অর্ডারে আর কোনো পদক্ষেপ বাকি নেই।</p>
                @endif
            </section>

            <section class="card card-body text-sm">
                <h2 class="font-display text-lg text-leaf-900">গ্রাহক</h2>
                <p class="mt-3 font-semibold">{{ $order->customer_name }}</p>
                <p><a class="text-leaf-700 underline" href="tel:{{ $order->phone }}">{{ $order->phone }}</a></p>
                @if ($order->email)<p class="break-all">{{ $order->email }}</p>@endif
                <p class="mt-2 whitespace-pre-line break-words">{{ $order->address }}</p>
                @if ($order->zone)<p class="text-ink/50">{{ $order->zone->name }}</p>@endif
                @if ($order->note)<p class="mt-3 break-words rounded-2xl bg-leaf-50 px-4 py-2"><strong>গ্রাহকের নোট:</strong> {{ $order->note }}</p>@endif
                <div class="mt-3">
                    @if ($order->user && $order->user->role === 'customer')
                        <a href="{{ route('admin.customers.show', $order->user) }}" class="btn btn-outline btn-sm">গ্রাহকের প্রোফাইল</a>
                    @elseif (! $order->user_id)
                        <span class="badge badge-gray">অতিথি অর্ডার</span>
                    @endif
                </div>
            </section>

            <section class="card card-body text-sm">
                <h2 class="font-display text-lg text-leaf-900">পেমেন্ট</h2>
                <div class="mt-3 flex items-center justify-between"><span>{{ $order->payment_method_label }}</span><x-status-badge :status="$order->payment_status" /></div>
                @if ($order->transaction_id)<p class="mt-2 break-all">ট্রানজেকশন আইডি: <strong>{{ $order->transaction_id }}</strong></p>@endif
                @if ($order->payment_method !== 'cod' && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
                    <form method="POST" action="{{ route('admin.orders.payment', $order) }}" class="mt-3" data-confirm="টাকা হিসাবে জমা হয়েছে নিশ্চিত হয়েছেন?">
                        @csrf @method('PATCH')
                        <button class="btn btn-accent w-full"><x-icon name="check" class="size-4" /> যাচাই করে পরিশোধিত করুন</button>
                    </form>
                @endif
                @if ($order->status === 'cancelled' && $order->payment_status !== 'unpaid')
                    <p class="mt-3 text-clay-600">বাতিল অর্ডারে টাকা নেওয়া হয়ে থাকলে গ্রাহককে ফেরত দিন।</p>
                @endif
            </section>

            <section class="card card-body text-sm">
                <h2 class="font-display text-lg text-leaf-900">ডেলিভারি</h2>
                @if ($open)
                    <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="mt-3 space-y-3">
                        @csrf @method('PATCH')
                        <x-field name="delivery_user_id" type="select" label="ডেলিভারি কর্মী" :value="$order->delivery_user_id" :options="$riders->pluck('name', 'id')->all()" placeholder="— নির্বাচন করুন —" />
                        <x-field name="courier_name" label="অথবা কুরিয়ারের নাম" :value="$order->courier_name" maxlength="100" />
                        <button class="btn btn-outline w-full">সংরক্ষণ করুন</button>
                    </form>
                @else
                    <p class="mt-3">{{ $order->deliveryPerson?->name ?? $order->courier_name ?? 'নির্ধারিত নেই' }}</p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
