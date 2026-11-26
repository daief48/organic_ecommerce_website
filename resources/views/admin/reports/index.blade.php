<x-layouts.admin title="রিপোর্ট ও হিসাব">
    @php $query = ['period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString()]; @endphp
    <form method="GET" action="{{ route('admin.reports.index') }}" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
        <x-field name="period" type="select" label="রিপোর্টের ধরন" :value="$period" :options="$periods" />
        <x-field name="from" type="date" label="শুরুর তারিখ" :value="$from->toDateString()" />
        <x-field name="to" type="date" label="শেষ তারিখ" :value="$to->toDateString()" />
        <button class="btn btn-primary">রিপোর্ট দেখুন</button>
    </form>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ([
            ['মোট বিক্রি', money($totalSales), 'সম্পন্ন অর্ডার থেকে'],
            ['মোট অর্ডার', bn($totalOrders), 'এই সময়ে দেওয়া হয়েছে'],
            ['সম্পন্ন অর্ডার', bn($completedOrders), 'এই সময়ে সম্পন্ন হয়েছে'],
            ['বাতিল অর্ডার', bn($cancelledOrders), 'এই সময়ে দেওয়া অর্ডারের মধ্যে'],
        ] as [$label, $value, $hint])
            <div class="card card-body">
                <p class="text-sm font-semibold text-ink/60">{{ $label }}</p>
                <p class="mt-2 text-2xl font-bold text-leaf-800 sm:text-3xl">{{ $value }}</p>
                <p class="mt-1 text-xs text-ink/50">{{ $hint }}</p>
            </div>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-ink/50">বিক্রি = সম্পন্ন অর্ডারের সর্বমোট (ডেলিভারি চার্জসহ, ছাড় বাদে), সম্পন্ন হওয়ার তারিখ অনুযায়ী। সপ্তাহ শনিবার থেকে শুক্রবার।</p>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card min-w-0 overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-5 py-4">
                <h2 class="font-display text-lg text-leaf-900">{{ $periods[$period] }} বিক্রি</h2>
                <a href="{{ route('admin.reports.export', $query + ['type' => 'sales']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
            </div>
            <div class="table-wrap max-h-[36rem] overflow-y-auto">
                <table class="table">
                    <thead><tr><th>সময়কাল</th><th>সম্পন্ন অর্ডার</th><th class="text-right">বিক্রি</th></tr></thead>
                    <tbody>
                        @foreach ($rows->reverse() as $row)
                            <tr>
                                <td>{{ bn_date($row->start) }}@if(! $row->start->isSameDay($row->end)) – {{ bn_date($row->end) }}@endif</td>
                                <td>{{ bn($row->orders) }}</td>
                                <td class="whitespace-nowrap text-right">{{ money($row->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="min-w-0 space-y-6">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <h2 class="font-display text-lg text-leaf-900">বেশি বিক্রি হওয়া পণ্য</h2>
                    <a href="{{ route('admin.reports.export', $query + ['type' => 'products']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>পণ্য</th><th>পরিমাণ</th><th class="text-right">পণ্যমূল্য</th></tr></thead>
                        <tbody>
                            @forelse ($bestSellers as $row)
                                <tr><td>{{ $row->product_name }}</td><td>{{ bn($row->quantity) }}</td><td class="whitespace-nowrap text-right">{{ money($row->amount) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-ink/50">এই সময়ে কোনো বিক্রি নেই।</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <h2 class="font-display text-lg text-leaf-900">কমে আসা স্টক</h2>
                    <a href="{{ route('admin.reports.export', $query + ['type' => 'stock']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>পণ্য</th><th>ওজন/প্যাক</th><th class="text-right">মজুত</th></tr></thead>
                        <tbody>
                            @forelse ($lowStock as $variant)
                                <tr>
                                    <td>{{ $variant->product->name }}</td>
                                    <td>{{ $variant->label }}</td>
                                    <td class="text-right"><span class="badge {{ $variant->stock > 0 ? 'badge-yellow' : 'badge-red' }}">{{ bn($variant->stock) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-ink/50">সব পণ্যের মজুত পর্যাপ্ত।</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
