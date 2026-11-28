<x-layouts.admin :title="$customer->name">
    <x-slot:actions><a href="{{ route('admin.customers.index') }}" class="btn btn-outline btn-sm">← সব গ্রাহক</a></x-slot:actions>

    {{-- Summary --}}
    <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6" data-reveal>
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
        <div class="relative flex flex-wrap items-center justify-between gap-4 lg:pr-16">
            <div class="flex min-w-0 items-center gap-4">
                <span class="people-hero-avatar hidden min-[400px]:grid" aria-hidden="true">{{ mb_substr($customer->name, 0, 1) }}</span>
                <div class="min-w-0">
                    <p class="break-words font-display text-xl sm:text-2xl">{{ $customer->name }}</p>
                    <p class="mt-0.5 text-sm text-leaf-100/75">যোগদান: {{ bn_date($customer->created_at) }}</p>
                    @if (! $customer->is_active || $isBlocked)
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            @unless($customer->is_active)<span class="badge badge-red">বন্ধ</span>@endunless
                            @if ($isBlocked)<a href="{{ route('admin.blocked.index', ['q' => $customer->phone]) }}" class="badge badge-yellow"><x-icon name="lock" class="size-3" /> নম্বর ব্লক করা</a>@endif
                        </div>
                    @endif
                </div>
            </div>
            @if ($customer->phone)<a href="tel:{{ $customer->phone }}" class="btn btn-accent"><x-icon name="phone" class="size-4" /> কল করুন · {{ $customer->phone }}</a>@endif
        </div>
        <dl class="people-figures relative mt-5">
            <div><dt>মোট অর্ডার</dt><dd>{{ bn($totalOrders) }}</dd></div>
            <div><dt>সম্পন্ন অর্ডার</dt><dd>{{ bn($completedOrders) }}</dd></div>
            <div><dt>মোট খরচ (সম্পন্ন)</dt><dd class="text-shimmer">{{ money($spent) }}</dd></div>
            <div><dt>সর্বশেষ অর্ডার</dt><dd class="!text-base">{{ bn_date($lastOrderAt) }}</dd></div>
        </dl>
    </section>

    <div class="grid items-start gap-5 xl:grid-cols-3">
        <section class="card card-body min-w-0 text-sm">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="user" /></span>
                <div class="min-w-0">
                    <h2 class="font-bold text-leaf-900">যোগাযোগের তথ্য</h2>
                    <p class="text-xs text-ink/50">অ্যাকাউন্টে দেওয়া তথ্য</p>
                </div>
            </div>
            <ul class="people-info mt-4">
                <li>
                    <span class="people-info-icon"><x-icon name="phone" class="size-4.5" /></span>
                    <span class="min-w-0"><small>মোবাইল</small>
                        @if ($customer->phone)<a class="block break-all font-bold text-leaf-700 underline" href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a>@else<span class="block">—</span>@endif
                    </span>
                </li>
                @if ($customer->email)
                    <li>
                        <span class="people-info-icon"><x-icon name="mail" class="size-4.5" /></span>
                        <span class="min-w-0"><small>ইমেইল</small><span class="block break-all font-semibold">{{ $customer->email }}</span></span>
                    </li>
                @endif
                @if ($customer->address)
                    <li>
                        <span class="people-info-icon"><x-icon name="pin" class="size-4.5" /></span>
                        <span class="min-w-0"><small>ঠিকানা</small><span class="block break-words font-semibold">{{ $customer->address }}</span></span>
                    </li>
                @endif
            </ul>
        </section>

        <section class="card min-w-0 overflow-hidden xl:col-span-2">
            <div class="ops-head">
                <div class="ops-section-title min-w-0">
                    <span class="ops-section-icon"><x-icon name="bag" /></span>
                    <div class="min-w-0">
                        <h2 class="font-bold text-leaf-900">অর্ডারের ইতিহাস</h2>
                        <p class="text-xs text-ink/50">নতুন অর্ডার আগে। বিস্তারিত দেখতে অর্ডারে চাপুন।</p>
                    </div>
                </div>
                <span class="badge badge-green">{{ bn($orders->total()) }}টি অর্ডার</span>
            </div>
            @if ($orders->isEmpty())
                <x-ops-empty icon="bag" title="এখনো কোনো অর্ডার নেই।" />
            @else
                <ul class="people-orders">
                    @foreach ($orders as $order)
                        <li>
                            <a class="people-order" href="{{ route('admin.orders.show', $order) }}">
                                <span class="people-order-main">
                                    <span class="ops-avatar" aria-hidden="true"><x-icon name="box" class="size-4.5" /></span>
                                    <span class="min-w-0 leading-snug">
                                        <span class="block break-all font-bold text-leaf-700">{{ $order->order_number }}</span>
                                        <span class="block text-xs text-ink/55">{{ bn_date($order->created_at) }}</span>
                                    </span>
                                </span>
                                <span class="people-order-badges">
                                    <x-status-badge :status="$order->status" />
                                    <x-status-badge :status="$order->payment_status" />
                                </span>
                                <span class="people-order-total">{{ money($order->total) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    {{ $orders->links() }}
</x-layouts.admin>
