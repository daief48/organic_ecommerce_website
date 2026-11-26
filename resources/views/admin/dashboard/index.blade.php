<x-layouts.admin title="ব্যবসার সারসংক্ষেপ">
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ([
            ['আজকের অর্ডার', bn($todayOrders), 'অপেক্ষমাণ: '.bn($pendingOrders), 'bag', route('admin.orders.index')],
            ['মোট বিক্রি', money($totalSales), 'আজ: '.money($todaySales), 'chart', null],
            ['নতুন গ্রাহক', bn($newCustomers), 'গত ৩০ দিনে নিবন্ধিত', 'users', route('admin.customers.index')],
            ['কম স্টক', bn($lowStock), 'পুনরায় মজুত প্রয়োজন', 'box', route('admin.stock.index')],
        ] as [$label, $value, $hint, $icon, $link])
            <div class="card card-body relative {{ $link ? 'transition hover:-translate-y-0.5 hover:shadow-lift' : '' }}">
                @if ($link)<a href="{{ $link }}" class="absolute inset-0 rounded-3xl" aria-label="{{ $label }}"></a>@endif
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm font-semibold text-ink/60">{{ $label }}</p>
                    <span class="hidden size-9 place-items-center rounded-2xl bg-leaf-100 text-leaf-700 sm:grid"><x-icon :name="$icon" class="size-4.5" /></span>
                </div>
                <p class="mt-2 text-2xl font-bold text-leaf-800 sm:text-3xl">{{ $value }}</p>
                <p class="mt-1 text-xs text-ink/50">{{ $hint }}</p>
            </div>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-ink/50">বিক্রি বলতে শুধু সম্পন্ন অর্ডার (সম্পন্ন হওয়ার তারিখ অনুযায়ী, ডেলিভারি চার্জসহ) ধরা হয়েছে।</p>

    @if ($unverifiedPayments || $unreadMessages)
        <div class="mt-4 flex flex-wrap gap-2">
            @if ($unverifiedPayments)<a href="{{ route('admin.orders.index') }}" class="badge badge-yellow">{{ bn($unverifiedPayments) }}টি পেমেন্ট যাচাই বাকি</a>@endif
            @if ($unreadMessages)<a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="badge badge-blue">{{ bn($unreadMessages) }}টি নতুন বার্তা</a>@endif
        </div>
    @endif

    @php $max = max(1, $chart->max('amount')); @endphp
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card card-body min-w-0 xl:col-span-2">
            <h2 class="font-display text-lg text-leaf-900">গত ১৪ দিনের বিক্রি</h2>
            <p class="text-xs text-ink/50">সম্পন্ন অর্ডার · মোট {{ money($chart->sum('amount')) }} · সর্বোচ্চ দিন {{ money($chart->max('amount')) }}</p>
            <div class="relative mt-14 h-48" role="group" aria-label="গত ১৪ দিনের দৈনিক বিক্রির বার চার্ট">
                <div class="absolute inset-x-0 top-0 border-t border-leaf-100"></div>
                <div class="absolute inset-x-0 top-1/2 border-t border-leaf-100"></div>
                <div class="relative flex h-full items-end gap-0.5 border-b border-leaf-200 sm:gap-2">
                    @foreach ($chart as $day)
                        <div class="group relative flex h-full flex-1 items-end justify-center" tabindex="0" aria-label="{{ bn_date($day->date) }}: {{ money($day->amount) }}">
                            <div class="w-full max-w-6 rounded-t bg-leaf-500 transition group-hover:bg-leaf-700 group-focus:bg-leaf-700" style="height: {{ $day->amount > 0 ? max(2, round($day->amount / $max * 100, 2)) : 0 }}%"></div>
                            <div class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-xl bg-leaf-900 px-3 py-2 text-xs text-white shadow-lift group-hover:block group-focus:block {{ $loop->index < 3 ? 'left-0' : ($loop->remaining < 3 ? 'right-0' : '') }}">
                                <span class="block font-bold">{{ money($day->amount) }}</span>
                                <span class="block text-leaf-200">{{ bn_date($day->date) }} · {{ bn($day->orders) }}টি অর্ডার</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-1.5 flex gap-0.5 text-center text-[10px] text-ink/50 sm:gap-2 sm:text-xs" aria-hidden="true">
                @foreach ($chart as $day)<span class="flex-1">{{ bn($day->date->format('j')) }}</span>@endforeach
            </div>
            <div class="mt-1 flex justify-between text-[11px] text-ink/40">
                <span>{{ bn_date($chart->first()->date) }}</span><span>{{ bn_date($chart->last()->date) }}</span>
            </div>
            <details class="mt-3 text-sm">
                <summary class="cursor-pointer font-semibold text-leaf-700">টেবিল আকারে দেখুন</summary>
                <div class="table-wrap mt-2">
                    <table class="table">
                        <thead><tr><th>তারিখ</th><th>সম্পন্ন অর্ডার</th><th>বিক্রি</th></tr></thead>
                        <tbody>
                            @foreach ($chart as $day)
                                <tr><td>{{ bn_date($day->date) }}</td><td>{{ bn($day->orders) }}</td><td>{{ money($day->amount) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <section class="card card-body min-w-0">
            <h2 class="font-display text-lg text-leaf-900">বেশি বিক্রি হওয়া পণ্য</h2>
            <p class="text-xs text-ink/50">গত ৩০ দিনের সম্পন্ন অর্ডার</p>
            <ol class="mt-4 space-y-3">
                @forelse ($topProducts as $product)
                    <li class="flex items-center gap-3 text-sm">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-sun-100 font-bold text-sun-600">{{ bn($loop->iteration) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold">{{ $product->product_name }}</span>
                            <span class="text-xs text-ink/50">{{ bn($product->quantity) }}টি বিক্রি</span>
                        </span>
                        <span class="font-semibold text-leaf-800">{{ money($product->amount) }}</span>
                    </li>
                @empty
                    <li class="text-sm text-ink/50">এখনো কোনো সম্পন্ন অর্ডার নেই।</li>
                @endforelse
            </ol>
        </section>
    </div>

    <section class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-5 py-4">
            <h2 class="font-display text-lg text-leaf-900">সাম্প্রতিক অর্ডার</h2>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">সব অর্ডার</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>অর্ডার নং</th><th>গ্রাহক</th><th>তারিখ</th><th>মোট</th><th>অবস্থা</th></tr></thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td><a class="font-semibold text-leaf-700 underline-offset-2 hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                            <td>{{ $order->customer_name }}</td>
                            <td class="whitespace-nowrap">{{ bn_date($order->created_at) }}</td>
                            <td class="whitespace-nowrap">{{ money($order->total) }}</td>
                            <td><x-status-badge :status="$order->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-ink/50">এখনো কোনো অর্ডার আসেনি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.admin>
