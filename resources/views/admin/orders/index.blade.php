<x-layouts.admin title="অর্ডার ব্যবস্থাপনা">
    @php
        $query = array_filter(\Illuminate\Support\Arr::except($filters, 'status'));
        $current = $filters['status'] ?? null;
        $inProgress = ($counts['confirmed'] ?? 0) + ($counts['packing'] ?? 0) + ($counts['out_for_delivery'] ?? 0);
    @endphp

    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="নতুন অর্ডার" :value="bn($counts['pending'] ?? 0)" icon="bag" tone="sun" hint="নিশ্চিত করা বাকি"
            :href="route('admin.orders.index', $query + ['status' => 'pending'])" />
        <x-ops-stat label="প্রক্রিয়াধীন" :value="bn($inProgress)" icon="truck" tone="sky" hint="নিশ্চিত থেকে ডেলিভারি পর্যন্ত" />
        <x-ops-stat label="সম্পন্ন" :value="bn($counts['completed'] ?? 0)" icon="check" tone="leaf" hint="গ্রাহকের হাতে পৌঁছেছে"
            :href="route('admin.orders.index', $query + ['status' => 'completed'])" />
        <x-ops-stat label="পেমেন্ট যাচাই বাকি" :value="bn($unverifiedCount)" icon="shield" tone="clay" hint="সব অর্ডার মিলিয়ে, বাতিল বাদে" :href="route('admin.orders.index', ['payment' => 'unverified'])" />
    </div>

    @if ($refundCount)
        <a href="{{ route('admin.orders.index', ['payment' => 'refund']) }}" class="mb-4 flex items-center gap-3 rounded-2xl border border-clay-500 bg-clay-100 px-4 py-3 text-sm font-semibold text-clay-600 transition hover:-translate-y-0.5">
            <x-icon name="shield" class="size-5 shrink-0" /> <span class="min-w-0 flex-1">{{ bn($refundCount) }}টি বাতিল অর্ডারে টাকা ফেরতের সিদ্ধান্ত বাকি</span> <x-icon name="arrow" class="size-4 shrink-0" />
        </a>
    @endif

    <nav class="ops-tabs mb-4" aria-label="অর্ডারের অবস্থা">
        <a href="{{ route('admin.orders.index', $query) }}" class="ops-tab {{ $current ? '' : 'is-active' }}" @if(! $current) aria-current="page" @endif>সব <b>{{ bn($counts->sum()) }}</b></a>
        @foreach (\App\Models\Order::STATUSES as $key => $label)
            <a href="{{ route('admin.orders.index', $query + ['status' => $key]) }}" class="ops-tab {{ $current === $key ? 'is-active' : '' }}" @if($current === $key) aria-current="page" @endif>{{ $label }} <b>{{ bn($counts[$key] ?? 0) }}</b></a>
        @endforeach
    </nav>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] lg:items-end">
        @if ($current)<input type="hidden" name="status" value="{{ $current }}">@endif
        @if ($filters['payment'] ?? null)<input type="hidden" name="payment" value="{{ $filters['payment'] }}">@endif
        <x-field name="q" label="খুঁজুন" :value="$filters['q'] ?? ''" placeholder="অর্ডার নং, নাম বা ফোন" />
        <x-field name="from" type="date" label="শুরুর তারিখ" :value="$filters['from'] ?? ''" />
        <x-field name="to" type="date" label="শেষ তারিখ" :value="$filters['to'] ?? ''" />
        <div class="flex gap-2">
            <button class="btn btn-primary flex-1"><x-icon name="search" class="size-4" /> খুঁজুন</button>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">মুছুন</a>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="ops-head">
            <h2 class="admin-heading">{{ $current ? \App\Models\Order::STATUSES[$current] : 'সব অর্ডার' }}</h2>
            <span class="badge badge-green">{{ bn($orders->total()) }}টি অর্ডার</span>
        </div>
        <div class="table-wrap">
            <table class="table ord-table">
                <thead><tr><th>অর্ডার নং</th><th>গ্রাহক</th><th>মোট</th><th>পেমেন্ট</th><th>ঝুঁকি</th><th>অবস্থা</th><th></th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php $risk = $risks[$order->id]; @endphp
                        <tr class="ord-row ord-row-{{ $risk['level'] }}">
                            <td>
                                <a class="font-bold text-leaf-700 underline-offset-2 hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                                <span class="block whitespace-nowrap text-xs font-normal text-ink/50">{{ bn_date($order->created_at, true) }}</span>
                            </td>
                            <td>
                                <span class="ops-person">
                                    <span class="ops-avatar" aria-hidden="true">{{ mb_substr($order->customer_name, 0, 1) }}</span>
                                    <span class="min-w-0 leading-tight"><span class="block font-semibold">{{ $order->customer_name }}</span><a href="tel:{{ $order->phone }}" class="block text-xs text-ink/55 hover:text-leaf-700 hover:underline">{{ $order->phone }}</a></span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="block font-display text-base text-leaf-900">{{ money($order->total) }}</span>
                                <span class="block text-xs text-ink/50">{{ $order->payment_method_label }}</span>
                            </td>
                            <td>
                                <x-status-badge :status="$order->payment_status" />
                                @if ($order->refundIsPending())
                                    <span class="badge badge-red mt-1">ফেরত বাকি</span>
                                @elseif ($order->refund_status === 'refunded')
                                    <span class="badge badge-green mt-1">ফেরত দেওয়া</span>
                                @endif
                                @if ($order->status !== 'cancelled' && $order->payment_status !== 'paid' && $order->advanceIsPending())
                                    <span class="badge badge-yellow mt-1">অগ্রিম যাচাই বাকি</span>
                                @endif
                            </td>
                            <td>
                                <x-fraud-badge :level="$risk['level']" :label="$risk['label']" />
                                @if ($risk['reasons'])
                                    <span class="fraud-hint ord-clamp" title="{{ implode(', ', $risk['reasons']) }}">{{ $risk['reasons'][0] }}@if (count($risk['reasons']) > 1) · আরও {{ bn(count($risk['reasons']) - 1) }}টি কারণ @endif</span>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$order->status" />
                                @if ($order->call_status)
                                    <span class="fraud-hint"><x-icon name="phone" class="inline size-3" /> {{ $order->call_status_label }}</span>
                                @endif
                            </td>
                            <td class="text-right"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline btn-sm whitespace-nowrap">দেখুন <x-icon name="arrow" class="size-3.5" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-ops-empty icon="bag" title="কোনো অর্ডার পাওয়া যায়নি।">অন্য অবস্থা বা তারিখ বেছে দেখুন।</x-ops-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $orders->links() }}
</x-layouts.admin>
