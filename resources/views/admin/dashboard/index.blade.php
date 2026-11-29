@php
    $user = auth()->user();
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'সুপ্রভাত' : ($hour < 16 ? 'শুভ দুপুর' : ($hour < 19 ? 'শুভ বিকাল' : 'শুভ সন্ধ্যা'));
    $max = max(1, $chart->max('amount'));
    $topMax = max(1, (int) $topProducts->max('quantity'));

    // status => [icon, tile colours]
    $pipeline = [
        'pending' => ['bag', 'bg-sun-100 text-sun-600'],
        'confirmed' => ['check', 'bg-sky-100 text-sky-700'],
        'packing' => ['box', 'bg-violet-100 text-violet-700'],
        'out_for_delivery' => ['truck', 'bg-orange-100 text-orange-700'],
        'completed' => ['shield', 'bg-leaf-100 text-leaf-700'],
        'cancelled' => ['close', 'bg-clay-100 text-clay-600'],
    ];
@endphp
<x-layouts.admin title="ব্যবসার সারসংক্ষেপ">
    {{-- Welcome --}}
    <section class="hero-forest relative overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-8" data-reveal>
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="6" />
        <x-bee class="sway pointer-events-none absolute right-6 top-5 hidden size-16 lg:block" />
        <div class="relative grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] lg:items-end">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-sage">{{ $greeting }}, {{ $user->name }} · {{ bn_date(now()) }}</p>
                <p class="mt-4 text-sm text-leaf-100/70">আজকের বিক্রি</p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <p class="font-display text-4xl font-bold sm:text-6xl"><span class="text-shimmer">{{ money($todaySales) }}</span></p>
                    @if ($yesterdaySales > 0)
                        @php $change = (int) round(($todaySales - $yesterdaySales) / $yesterdaySales * 100); @endphp
                        <span class="dash-trend {{ $change > 0 ? 'is-up' : ($change < 0 ? 'is-down' : '') }}">
                            <span aria-hidden="true">{{ $change > 0 ? '▲' : ($change < 0 ? '▼' : '=') }}</span>
                            গতকালের চেয়ে {{ bn(abs($change)) }}% {{ $change < 0 ? 'কম' : ($change > 0 ? 'বেশি' : 'পার্থক্য') }}
                        </span>
                    @endif
                </div>
                <div class="mt-5 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                    <a href="{{ route('admin.products.create') }}" class="btn btn-accent"><x-icon name="plus" class="size-4" /> নতুন পণ্য</a>
                    <a href="{{ route('admin.orders.index') }}" class="btn glass text-white hover:bg-white/20"><x-icon name="bag" class="size-4" /> অর্ডার</a>
                    <a href="{{ route('admin.stock.index') }}" class="btn glass text-white hover:bg-white/20"><x-icon name="box" class="size-4" /> স্টক</a>
                    @if ($user->hasRole('owner'))<a href="{{ route('admin.reports.index') }}" class="btn glass text-white hover:bg-white/20"><x-icon name="chart" class="size-4" /> রিপোর্ট</a>@endif
                </div>
            </div>
            <dl class="dash-today">
                <div><dt>গতকালের বিক্রি</dt><dd>{{ money($yesterdaySales) }}</dd></div>
                <div><dt>আজ নতুন অর্ডার</dt><dd>{{ bn($todayOrders) }}টি</dd></div>
                <div><dt>১৪ দিনের বিক্রি</dt><dd>{{ money($chart->sum('amount')) }}</dd></div>
            </dl>
        </div>
    </section>

    {{-- Things waiting for staff --}}
    <section class="card card-body mt-5">
        <h2 class="admin-heading">এখন যা করতে হবে</h2>
        <div class="dash-tasks mt-4">
            @foreach ([
                ['অর্ডার নিশ্চিত করা বাকি', $pendingOrders, 'bag', route('admin.orders.index', ['status' => 'pending'])],
                ['পেমেন্ট যাচাই বাকি', $unverifiedPayments, 'shield', route('admin.orders.index', ['payment' => 'unverified'])],
                ['ডেলিভারিতে পাঠানো বাকি', (int) ($statusCounts['packing'] ?? 0), 'truck', route('admin.orders.index', ['status' => 'packing'])],
                ['কম স্টকের পণ্য', $lowStock, 'box', route('admin.stock.index', ['level' => 'low'])],
                ['নতুন বার্তা', $unreadMessages, 'message', route('admin.messages.index', ['filter' => 'unread'])],
                ['মতামত অনুমোদন বাকি', $pendingReviews, 'star', route('admin.reviews.index', ['status' => 'pending'])],
            ] as [$label, $count, $icon, $link])
                <a href="{{ $link }}" class="dash-task {{ $count ? 'is-due' : 'is-clear' }}">
                    <span class="dash-task-icon" aria-hidden="true"><x-icon :name="$count ? $icon : 'check'" class="size-4.5" /></span>
                    <span class="dash-task-count">{{ bn($count) }}</span>
                    <span class="dash-task-label">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($refundsDue)
        <div class="mt-5">
        <a href="{{ route('admin.orders.index', ['payment' => 'refund']) }}" class="flex items-center gap-3 rounded-2xl border border-clay-500 bg-clay-100 px-4 py-3 text-sm font-semibold text-clay-600 transition hover:-translate-y-0.5">
            <x-icon name="shield" class="size-5 shrink-0" /> <span class="min-w-0 flex-1">{{ bn($refundsDue) }}টি বাতিল অর্ডারে টাকা ফেরতের সিদ্ধান্ত বাকি</span> <x-icon name="arrow" class="size-4 shrink-0" />
        </a>
        </div>
    @endif

    {{-- Key numbers --}}
    <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ([
            ['আজকের অর্ডার', bn($todayOrders), 'অপেক্ষমাণ: '.bn($pendingOrders), 'bag', route('admin.orders.index'), 'from-sun-400 to-sun-600'],
            ['মোট বিক্রি', money($totalSales), 'আজ: '.money($todaySales), 'chart', null, 'from-leaf-500 to-leaf-800'],
            ['নতুন গ্রাহক', bn($newCustomers), 'গত ৩০ দিনে নিবন্ধিত', 'users', route('admin.customers.index'), 'from-sky-500 to-sky-700'],
            ['কম স্টক', bn($lowStock), 'পুনরায় মজুত প্রয়োজন', 'box', route('admin.stock.index', ['level' => 'low']), 'from-clay-500 to-clay-600'],
        ] as [$label, $value, $hint, $icon, $link, $tone])
            <div class="card kpi group relative overflow-hidden p-4 sm:p-5 {{ $link ? 'hover:-translate-y-1 hover:shadow-lift' : '' }}">
                @if ($link)<a href="{{ $link }}" class="absolute inset-0 z-10 rounded-3xl" aria-label="{{ $label }}"></a>@endif
                <span class="kpi-glow bg-gradient-to-br {{ $tone }}" aria-hidden="true"></span>
                <div class="flex items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-soft transition duration-300 group-hover:-rotate-6 group-hover:scale-110 {{ $tone }}"><x-icon :name="$icon" class="size-5" /></span>
                    <p class="min-w-0 text-sm font-semibold leading-snug text-ink/55">{{ $label }}</p>
                </div>
                <p class="mt-3 break-words text-2xl font-bold text-leaf-900 sm:text-3xl">{{ $value }}</p>
                <p class="mt-1 text-xs text-ink/45">{{ $hint }}</p>
            </div>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-ink/50">বিক্রি বলতে শুধু সম্পন্ন অর্ডার (সম্পন্ন হওয়ার তারিখ অনুযায়ী, ডেলিভারি চার্জসহ) ধরা হয়েছে।</p>

    {{-- Where orders stand --}}
    <section class="card card-body mt-6">
        <h2 class="admin-heading">অর্ডারের অবস্থা</h2>
        <div class="dash-flow mt-4">
            @foreach ($pipeline as $status => [$icon, $tone])
                <a href="{{ route('admin.orders.index', ['status' => $status]) }}" class="dash-stage {{ $status === 'cancelled' ? 'is-cancelled' : '' }}">
                    <span class="grid size-10 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-4.5" /></span>
                    <span class="text-2xl font-bold leading-tight text-leaf-900">{{ bn($statusCounts[$status] ?? 0) }}</span>
                    <span class="text-xs leading-snug text-ink/60">{{ \App\Models\Order::STATUSES[$status] }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card card-body min-w-0 xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="admin-heading">গত ১৪ দিনের বিক্রি</h2>
                    <p class="text-xs text-ink/50">সম্পন্ন অর্ডার · সর্বোচ্চ দিন {{ money($chart->max('amount')) }}</p>
                </div>
                <p class="rounded-2xl bg-leaf-50 px-4 py-2 text-sm text-ink/60">মোট <span class="ml-1 text-lg font-bold text-leaf-800">{{ money($chart->sum('amount')) }}</span></p>
            </div>
            <div class="relative mt-14 h-52" role="group" aria-label="গত ১৪ দিনের দৈনিক বিক্রির বার চার্ট">
                @foreach (['top-0', 'top-1/4', 'top-1/2', 'top-3/4'] as $line)<div class="absolute inset-x-0 border-t border-dashed border-leaf-100 {{ $line }}"></div>@endforeach
                <div class="relative flex h-full items-end gap-0.5 border-b border-leaf-200 sm:gap-2">
                    @foreach ($chart as $day)
                        <div class="group relative flex h-full flex-1 items-end justify-center" tabindex="0" aria-label="{{ bn_date($day->date) }}: {{ money($day->amount) }}">
                            <div class="chart-bar w-full max-w-7 rounded-t-lg bg-gradient-to-t {{ $loop->last ? 'from-sun-600 to-sun-400' : 'from-leaf-700 to-leaf-400' }} transition group-hover:brightness-110 group-focus:brightness-110" style="height: {{ $day->amount > 0 ? max(2, round($day->amount / $max * 100, 2)) : 0 }}%; animation-delay: {{ $loop->index * 45 }}ms"></div>
                            <div class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-xl bg-leaf-900 px-3 py-2 text-xs text-white shadow-lift group-hover:block group-focus:block {{ $loop->index < 3 ? 'left-0' : ($loop->remaining < 3 ? 'right-0' : '') }}">
                                <span class="block font-bold">{{ money($day->amount) }}</span>
                                <span class="block text-leaf-200">{{ bn_date($day->date) }} · {{ bn($day->orders) }}টি অর্ডার</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-1.5 flex gap-0.5 text-center text-[10px] text-ink/50 sm:gap-2 sm:text-xs" aria-hidden="true">
                @foreach ($chart as $day)<span class="flex-1 {{ $loop->last ? 'font-bold text-leaf-900' : '' }}">{{ $loop->last ? 'আজ' : bn($day->date->format('j')) }}</span>@endforeach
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
            <h2 class="admin-heading">বেশি বিক্রি হওয়া পণ্য</h2>
            <p class="text-xs text-ink/50">গত ৩০ দিনের সম্পন্ন অর্ডার</p>
            <ol class="mt-4 space-y-4">
                @forelse ($topProducts as $product)
                    <li class="flex items-center gap-3 text-sm">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl font-bold {{ $loop->first ? 'bg-gradient-to-br from-sun-300 to-sun-400 text-leaf-900' : 'bg-leaf-50 text-leaf-700' }}">{{ bn($loop->iteration) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-2">
                                <span class="truncate font-semibold">{{ $product->product_name }}</span>
                                <span class="shrink-0 font-bold text-leaf-800">{{ money($product->amount) }}</span>
                            </span>
                            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-leaf-50"><span class="block h-full rounded-full bg-gradient-to-r from-leaf-400 to-leaf-700" style="width: {{ round($product->quantity / $topMax * 100) }}%"></span></span>
                            <span class="text-xs text-ink/50">{{ bn($product->quantity) }}টি বিক্রি</span>
                        </span>
                    </li>
                @empty
                    <li class="text-sm text-ink/50">এখনো কোনো সম্পন্ন অর্ডার নেই।</li>
                @endforelse
            </ol>
        </section>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card min-w-0 overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between gap-3 px-5 py-4">
                <h2 class="admin-heading">সাম্প্রতিক অর্ডার</h2>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">সব অর্ডার</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>অর্ডার নং</th><th>গ্রাহক</th><th>তারিখ</th><th>মোট</th><th>অবস্থা</th></tr></thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td><a class="font-semibold text-leaf-700 underline-offset-2 hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                <td><span class="inline-flex items-center gap-2"><span class="grid size-8 shrink-0 place-items-center rounded-full bg-leaf-100 text-xs font-bold text-leaf-800">{{ mb_substr($order->customer_name, 0, 1) }}</span>{{ $order->customer_name }}</span></td>
                                <td class="whitespace-nowrap">{{ bn_date($order->created_at) }}</td>
                                <td class="whitespace-nowrap font-semibold">{{ money($order->total) }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-ink/50">এখনো কোনো অর্ডার আসেনি।</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card card-body min-w-0">
            <div class="flex items-center justify-between gap-3">
                <h2 class="admin-heading">স্টক সতর্কতা</h2>
                <a href="{{ route('admin.stock.index') }}" class="btn btn-outline btn-sm">স্টক দেখুন</a>
            </div>
            <ul class="mt-4 space-y-3">
                @forelse ($lowStockItems as $variant)
                    <li class="flex items-center gap-3 rounded-2xl border border-leaf-100 p-3 text-sm">
                        @if ($variant->product->image_url)
                            <img src="{{ $variant->product->image_url }}" alt="" loading="lazy" class="dash-thumb">
                        @else
                            <span class="dash-thumb grid place-items-center text-leaf-600" aria-hidden="true"><x-icon name="box" class="size-4.5" /></span>
                        @endif
                        <span class="min-w-0 flex-1 leading-tight">
                            <span class="block truncate font-semibold">{{ $variant->product->name }}</span>
                            <span class="text-xs text-ink/50">{{ $variant->label }}</span>
                        </span>
                        <span class="badge {{ $variant->stock <= 0 ? 'badge-red' : 'badge-yellow' }}">বাকি {{ bn($variant->stock) }}</span>
                    </li>
                @empty
                    <li class="rounded-2xl bg-leaf-50 px-4 py-6 text-center text-sm text-leaf-700">সব পণ্যের মজুত পর্যাপ্ত 🌿</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.admin>
