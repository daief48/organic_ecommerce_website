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
        $hasAdvance = (float) $order->advance_amount > 0;
        $advancePending = $order->advanceIsPending();
        $forward = array_values(array_diff($order->nextStatuses(), ['cancelled']));
        $canCancel = in_array('cancelled', $order->nextStatuses(), true);
        // the server refuses to confirm until money that was sent has been checked
        $confirmBlocked = $advancePending || $order->payment_status === 'pending_verification';
    @endphp

    {{-- Summary --}}
    <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6" data-reveal>
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
        <div class="relative flex flex-wrap items-center justify-between gap-4 lg:pr-16">
            <div class="flex min-w-0 items-center gap-4">
                <span class="ord-hero-avatar hidden sm:grid" aria-hidden="true">{{ mb_substr($order->customer_name, 0, 1) }}</span>
                <div class="min-w-0">
                    <p class="break-all font-display text-xl font-bold sm:text-2xl">{{ $order->order_number }}</p>
                    <p class="mt-0.5 text-sm text-leaf-100/75">{{ $order->customer_name }} · {{ bn_date($order->created_at, true) }}</p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        <x-status-badge :status="$order->status" />
                        <x-status-badge :status="$order->payment_status" />
                        <x-fraud-badge :level="$risk['level']" :label="$risk['label']" />
                    </div>
                </div>
            </div>
            <a href="tel:{{ $order->phone }}" class="btn btn-accent"><x-icon name="phone" class="size-4" /> কল করুন · {{ $order->phone }}</a>
        </div>
        <dl class="ord-figures relative mt-5">
            <div><dt>সর্বমোট</dt><dd class="text-shimmer">{{ money($order->total) }}</dd></div>
            <div><dt>আদায় বাকি</dt><dd>{{ money($order->amount_due) }}</dd></div>
            <div><dt>পণ্য</dt><dd>{{ bn($order->items->sum('quantity')) }}টি</dd></div>
            <div><dt>পেমেন্ট পদ্ধতি</dt><dd class="!text-base">{{ $order->payment_method_label }}</dd></div>
        </dl>
    </section>

    {{-- Progress --}}
    @if ($order->status === 'cancelled')
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-clay-100 px-5 py-4 text-sm font-semibold text-clay-600">
            <x-icon name="close" />
            <div class="min-w-0">
                <p>এই অর্ডারটি বাতিল করা হয়েছে।</p>
                @if ($order->cancel_reason_label)<p class="font-normal">বাতিলের কারণ: {{ $order->cancel_reason_label }}</p>@endif
            </div>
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

    <div class="grid items-start gap-5 xl:grid-cols-3">
        {{-- what staff have to do: first on a phone, right column on a wide screen --}}
        <div class="min-w-0 space-y-5 xl:order-2">
            <section class="card card-body ord-next">
                <h2 class="admin-heading">পরবর্তী ধাপ</h2>
                @if ($order->nextStatuses())
                    <div class="mt-3 space-y-2">
                        @if ($order->payment_status === 'pending_verification')
                            <p class="ord-note"><x-icon name="shield" class="size-4" /> অনলাইন পেমেন্ট এখনো যাচাই হয়নি।</p>
                        @endif
                        @if ($advancePending && in_array('confirmed', $forward, true))
                            <p class="ord-note"><x-icon name="shield" class="size-4" /> অগ্রিম পেমেন্ট যাচাই না করে অর্ডার নিশ্চিত করা যাবে না। নিচের পেমেন্ট অংশে যাচাই করুন।</p>
                        @endif
                        @if (in_array('out_for_delivery', $forward, true) && ! $order->delivery_user_id && ! $order->courier_name)
                            <p class="ord-note"><x-icon name="truck" class="size-4" /> ডেলিভারি কর্মী বা কুরিয়ার এখনো ঠিক করা হয়নি।</p>
                        @endif
                    </div>

                    @foreach ($forward as $next)
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-3" @if($next === 'completed') data-confirm="অর্ডারটি সম্পন্ন হিসেবে চিহ্নিত করবেন?" @endif>
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $next }}">
                            <button class="btn btn-primary btn-lg w-full" @disabled($next === 'confirmed' && $confirmBlocked)>
                                <x-icon :name="$stepIcons[$next] ?? 'check'" class="size-4.5" /> {{ $actionLabels[$next] ?? $next }}
                            </button>
                        </form>
                    @endforeach

                    @if ($canCancel)
                        <details class="ord-more mt-3" @if($errors->has('cancel_reason')) open @endif>
                            <summary class="is-danger"><x-icon name="close" class="size-4" /> অর্ডার বাতিল করতে চান?</summary>
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-3 space-y-3" data-confirm="অর্ডারটি বাতিল করবেন? পণ্যের মজুত ফেরত যাবে।">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="cancelled">
                                <x-field name="cancel_reason" type="select" label="বাতিলের কারণ" :options="\App\Models\Order::CANCEL_REASONS" placeholder="— কারণ নির্বাচন করুন —" required />
                                <button class="btn btn-danger w-full">{{ $actionLabels['cancelled'] }}</button>
                            </form>
                        </details>
                    @endif
                @else
                    <p class="mt-3 rounded-2xl bg-leaf-50 px-4 py-3 text-sm text-leaf-800">এই অর্ডারে আর কোনো পদক্ষেপ বাকি নেই।</p>
                @endif
            </section>

            <section class="card card-body text-sm">
                <h2 class="admin-heading">পেমেন্ট</h2>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-leaf-50 px-4 py-3"><span class="font-semibold">{{ $order->payment_method_label }}</span><x-status-badge :status="$order->payment_status" /></div>
                {{-- with an advance the TrxID belongs to it and is shown in its box --}}
                @if ($hasAdvance)
                    <x-fraud-advance :order="$order" class="mt-3" />
                @elseif ($order->transaction_id)
                    <p class="mt-3 break-all rounded-2xl border border-dashed border-leaf-200 px-4 py-2.5">ট্রানজেকশন আইডি: <strong>{{ $order->transaction_id }}</strong></p>
                @endif
                <p class="ops-total"><span>আদায় বাকি</span><span>{{ money($order->amount_due) }}</span></p>
                @if ($order->payment_method !== 'cod' && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
                    <form method="POST" action="{{ route('admin.orders.payment', $order) }}" class="mt-3" data-confirm="টাকা হিসাবে জমা হয়েছে নিশ্চিত হয়েছেন?">
                        @csrf @method('PATCH')
                        <button class="btn btn-accent w-full"><x-icon name="check" class="size-4" /> যাচাই করে পরিশোধিত করুন</button>
                    </form>
                @endif
                @if ($order->status === 'cancelled' && ($order->payment_status !== 'unpaid' || $hasAdvance))
                    <p class="mt-3 rounded-2xl bg-clay-100 px-4 py-2 text-clay-600">বাতিল অর্ডারে টাকা নেওয়া হয়ে থাকলে গ্রাহককে ফেরত দিন।</p>
                @endif
            </section>

            <x-fraud-call :order="$order" :open="$open" />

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

        {{-- what the order is --}}
        <div class="min-w-0 space-y-5 xl:order-1 xl:col-span-2">
            <section class="card card-body text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="admin-heading">গ্রাহক</h2>
                    @if ($order->user && $order->user->role === 'customer')
                        <a href="{{ route('admin.customers.show', $order->user) }}" class="btn btn-outline btn-sm"><x-icon name="user" class="size-4" /> গ্রাহকের প্রোফাইল</a>
                    @elseif (! $order->user_id)
                        <span class="badge badge-gray">অতিথি অর্ডার</span>
                    @endif
                </div>
                <ul class="ord-info mt-4">
                    <li>
                        <span class="ord-info-icon"><x-icon name="user" class="size-4.5" /></span>
                        <span class="min-w-0"><small>নাম</small><strong class="block break-words">{{ $order->customer_name }}</strong></span>
                    </li>
                    <li>
                        <span class="ord-info-icon"><x-icon name="phone" class="size-4.5" /></span>
                        <span class="min-w-0"><small>মোবাইল</small><a class="block font-bold text-leaf-700 underline" href="tel:{{ $order->phone }}">{{ $order->phone }}</a>
                            @if ($order->email)<span class="block break-all text-xs text-ink/55">{{ $order->email }}</span>@endif
                        </span>
                    </li>
                    <li class="sm:col-span-2">
                        <span class="ord-info-icon"><x-icon name="pin" class="size-4.5" /></span>
                        <span class="min-w-0"><small>ঠিকানা@if ($order->zone) · {{ $order->zone->name }}@endif</small><span class="block whitespace-pre-line break-words font-semibold">{{ $order->address }}</span></span>
                    </li>
                </ul>
                @if ($order->note)<p class="mt-3 break-words rounded-2xl border border-sun-300/60 bg-sun-100/60 px-4 py-2.5"><strong>গ্রাহকের নোট:</strong> {{ $order->note }}</p>@endif
            </section>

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

            <x-fraud-panel :order="$order" :risk="$risk" :past-orders="$pastOrders" />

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
    </div>
</x-layouts.admin>
