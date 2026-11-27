<x-layouts.admin :title="'অর্ডার '.$order->order_number">
    <x-slot:actions>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">← সব অর্ডার</a>
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-primary btn-sm"><x-icon name="print" class="size-4" /> ইনভয়েস</a>
    </x-slot:actions>

    @php
        $open = ! in_array($order->status, ['completed', 'cancelled'], true);
        $actionLabels = ['confirmed' => 'অর্ডার নিশ্চিত করুন', 'packing' => 'প্যাকেট তৈরি শুরু', 'out_for_delivery' => 'ডেলিভারিতে পাঠান', 'completed' => 'সম্পন্ন করুন', 'cancelled' => 'অর্ডার বাতিল করুন'];
        $stepIcons = ['pending' => 'bag', 'confirmed' => 'check', 'packing' => 'box', 'out_for_delivery' => 'truck', 'completed' => 'shield'];
        $stepIndex = array_search($order->status, array_keys($stepIcons), true);
    @endphp

    {{-- Summary --}}
    <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6" data-reveal>
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
        <div class="relative flex flex-wrap items-end justify-between gap-4 lg:pr-20">
            <div class="min-w-0">
                <p class="break-all font-display text-xl font-bold sm:text-2xl">{{ $order->order_number }}</p>
                <p class="mt-1 text-sm text-leaf-100/75">{{ bn_date($order->created_at, true) }} · {{ $order->customer_name }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-status-badge :status="$order->status" />
                    <x-status-badge :status="$order->payment_status" />
                </div>
            </div>
            <div class="sm:text-right">
                <p class="text-sm text-leaf-100/70">সর্বমোট</p>
                <p class="font-display text-3xl font-bold sm:text-4xl"><span class="text-shimmer">{{ money($order->total) }}</span></p>
                <p class="text-xs text-leaf-100/70">{{ $order->payment_method_label }}</p>
            </div>
        </div>
    </section>

    {{-- Progress --}}
    @if ($order->status === 'cancelled')
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-clay-100 px-5 py-4 text-sm font-semibold text-clay-600">
            <x-icon name="close" /> এই অর্ডারটি বাতিল করা হয়েছে।
        </div>
    @elseif ($stepIndex !== false)
        <section class="card card-body mb-5">
            <ol class="ops-steps" aria-label="অর্ডারের অগ্রগতি">
                @foreach ($stepIcons as $key => $icon)
                    @php $done = $loop->index < $stepIndex || $order->status === 'completed'; $now = ! $done && $loop->index === $stepIndex; @endphp
                    <li class="ops-step {{ $done ? 'is-done' : ($now ? 'is-now' : '') }}" @if($now) aria-current="step" @endif>
                        <span class="ops-step-dot {{ $now ? 'beacon' : '' }}"><x-icon :name="$done ? 'check' : $icon" class="size-4.5" /></span>
                        <span>{{ \App\Models\Order::STATUSES[$key] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <div class="grid gap-5 xl:grid-cols-3">
        <div class="min-w-0 space-y-5 xl:col-span-2">
            <section class="card overflow-hidden">
                <div class="ops-head">
                    <h2 class="admin-heading">পণ্যসমূহ</h2>
                    <span class="badge badge-green">{{ bn($order->items->sum('quantity')) }}টি</span>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>পণ্য</th><th>দাম</th><th>পরিমাণ</th><th class="text-right">মোট</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <span class="ops-person">
                                            <span class="ops-avatar" aria-hidden="true"><x-icon name="box" class="size-4.5" /></span>
                                            <span class="min-w-0 leading-tight"><span class="block font-semibold">{{ $item->product_name }}</span><span class="block text-xs text-ink/50">{{ $item->variant_label }}</span></span>
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap">{{ money($item->price) }}</td>
                                    <td>{{ bn($item->quantity) }}</td>
                                    <td class="whitespace-nowrap text-right font-semibold">{{ money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="ml-auto max-w-sm space-y-2 p-5 text-sm">
                    <div class="flex justify-between gap-6 px-4"><dt class="text-ink/60">পণ্যের দাম</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if ($order->discount > 0)
                        <div class="flex justify-between gap-6 px-4 text-clay-600"><dt>ছাড় @if($order->coupon_code)({{ $order->coupon_code }})@endif</dt><dd>− {{ money($order->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-6 px-4"><dt class="text-ink/60">ডেলিভারি খরচ</dt><dd>{{ money($order->delivery_fee) }}</dd></div>
                    <div class="ops-total"><dt>সর্বমোট</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
            </section>

            <section class="card card-body">
                <h2 class="admin-heading">অবস্থার ইতিহাস</h2>
                <ol class="ops-timeline mt-5">
                    @forelse ($order->histories as $history)
                        <li>
                            <span class="ops-timeline-dot {{ $history->status === 'cancelled' ? '!bg-clay-100 !text-clay-600' : '' }}"><x-icon :name="$history->status === 'cancelled' ? 'close' : 'check'" class="size-3.5" /></span>
                            <p class="font-semibold text-leaf-900">{{ $history->status_label }}</p>
                            @if ($history->note)<p class="mt-0.5 break-words text-sm text-ink/70">{{ $history->note }}</p>@endif
                            <p class="text-xs text-ink/50">{{ bn_date($history->created_at, true) }}@if($history->user) · {{ $history->user->name }}@endif</p>
                        </li>
                    @empty
                        <li class="text-sm text-ink/50">কোনো ইতিহাস নেই।</li>
                    @endforelse
                </ol>
            </section>
        </div>

        <div class="min-w-0 space-y-5">
            <section class="card card-body border-t-4 !border-t-sun-400">
                <h2 class="admin-heading">পরবর্তী ধাপ</h2>
                @if ($order->nextStatuses())
                    @if ($order->payment_status === 'pending_verification')
                        <p class="mt-3 rounded-2xl bg-sun-100 px-4 py-2 text-sm text-sun-600">অনলাইন পেমেন্ট এখনো যাচাই হয়নি।</p>
                    @endif
                    @if (in_array('out_for_delivery', $order->nextStatuses(), true) && ! $order->delivery_user_id && ! $order->courier_name)
                        <p class="mt-3 rounded-2xl bg-sun-100 px-4 py-2 text-sm text-sun-600">ডেলিভারি কর্মী বা কুরিয়ার এখনো ঠিক করা হয়নি।</p>
                    @endif
                    <div class="mt-3 space-y-2">
                        @foreach ($order->nextStatuses() as $next)
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" @if($next === 'cancelled') data-confirm="অর্ডারটি বাতিল করবেন? পণ্যের মজুত ফেরত যাবে।" @elseif($next === 'completed') data-confirm="অর্ডারটি সম্পন্ন হিসেবে চিহ্নিত করবেন?" @endif>
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button class="btn w-full {{ $next === 'cancelled' ? 'btn-danger' : 'btn-primary btn-lg' }}">{{ $actionLabels[$next] ?? $next }}</button>
                            </form>
                        @endforeach
                    </div>
                @else
                    <p class="mt-3 rounded-2xl bg-leaf-50 px-4 py-3 text-sm text-leaf-800">এই অর্ডারে আর কোনো পদক্ষেপ বাকি নেই।</p>
                @endif
            </section>

            <section class="card card-body text-sm">
                <h2 class="admin-heading">গ্রাহক</h2>
                <div class="ops-person mt-4">
                    <span class="ops-avatar" aria-hidden="true">{{ mb_substr($order->customer_name, 0, 1) }}</span>
                    <p class="min-w-0 break-words font-semibold">{{ $order->customer_name }}</p>
                </div>
                <ul class="mt-3 space-y-2">
                    <li class="flex items-center gap-2.5"><x-icon name="phone" class="size-4 text-leaf-600" /><a class="font-semibold text-leaf-700 underline" href="tel:{{ $order->phone }}">{{ $order->phone }}</a></li>
                    @if ($order->email)<li class="flex items-center gap-2.5"><x-icon name="mail" class="size-4 text-leaf-600" /><span class="min-w-0 break-all">{{ $order->email }}</span></li>@endif
                    <li class="flex items-start gap-2.5">
                        <x-icon name="pin" class="mt-0.5 size-4 text-leaf-600" />
                        <span class="min-w-0">
                            <span class="block whitespace-pre-line break-words">{{ $order->address }}</span>
                            @if ($order->zone)<span class="block text-ink/50">{{ $order->zone->name }}</span>@endif
                        </span>
                    </li>
                </ul>
                @if ($order->note)<p class="mt-3 break-words rounded-2xl border border-sun-300/60 bg-sun-100/60 px-4 py-2"><strong>গ্রাহকের নোট:</strong> {{ $order->note }}</p>@endif
                @if ($order->user && $order->user->role === 'customer')
                    <div class="mt-4"><a href="{{ route('admin.customers.show', $order->user) }}" class="btn btn-outline btn-sm"><x-icon name="user" class="size-4" /> গ্রাহকের প্রোফাইল</a></div>
                @elseif (! $order->user_id)
                    <div class="mt-4"><span class="badge badge-gray">অতিথি অর্ডার</span></div>
                @endif
            </section>

            <section class="card card-body text-sm">
                <h2 class="admin-heading">পেমেন্ট</h2>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-leaf-50 px-4 py-3"><span class="font-semibold">{{ $order->payment_method_label }}</span><x-status-badge :status="$order->payment_status" /></div>
                @if ($order->transaction_id)<p class="mt-3 break-all">ট্রানজেকশন আইডি: <strong>{{ $order->transaction_id }}</strong></p>@endif
                @if ($order->payment_method !== 'cod' && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
                    <form method="POST" action="{{ route('admin.orders.payment', $order) }}" class="mt-3" data-confirm="টাকা হিসাবে জমা হয়েছে নিশ্চিত হয়েছেন?">
                        @csrf @method('PATCH')
                        <button class="btn btn-accent w-full"><x-icon name="check" class="size-4" /> যাচাই করে পরিশোধিত করুন</button>
                    </form>
                @endif
                @if ($order->status === 'cancelled' && $order->payment_status !== 'unpaid')
                    <p class="mt-3 rounded-2xl bg-clay-100 px-4 py-2 text-clay-600">বাতিল অর্ডারে টাকা নেওয়া হয়ে থাকলে গ্রাহককে ফেরত দিন।</p>
                @endif
            </section>

            <section class="card card-body text-sm">
                <h2 class="admin-heading">ডেলিভারি</h2>
                @if ($open)
                    <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="mt-4 space-y-3">
                        @csrf @method('PATCH')
                        <x-field name="delivery_user_id" type="select" label="ডেলিভারি কর্মী" :value="$order->delivery_user_id" :options="$riders->pluck('name', 'id')->all()" placeholder="— নির্বাচন করুন —" />
                        <x-field name="courier_name" label="অথবা কুরিয়ারের নাম" :value="$order->courier_name" maxlength="100" />
                        <button class="btn btn-outline w-full">সংরক্ষণ করুন</button>
                    </form>
                @else
                    <p class="mt-4 flex items-center gap-2.5 rounded-2xl bg-leaf-50 px-4 py-3 font-semibold"><x-icon name="truck" class="size-4 text-leaf-600" /> {{ $order->deliveryPerson?->name ?? $order->courier_name ?? 'নির্ধারিত নেই' }}</p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
