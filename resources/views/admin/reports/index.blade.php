<x-layouts.admin title="রিপোর্ট ও হিসাব">
    @php
        $query = ['period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString()];
        $rowMax = max(1, (float) $rows->max('amount'));
        $sellerMax = max(1, (int) $bestSellers->max('quantity'));
    @endphp
    <form method="GET" action="{{ route('admin.reports.index') }}" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
        <x-field name="period" type="select" label="রিপোর্টের ধরন" :value="$period" :options="$periods" />
        <x-field name="from" type="date" label="শুরুর তারিখ" :value="$from->toDateString()" />
        <x-field name="to" type="date" label="শেষ তারিখ" :value="$to->toDateString()" />
        <button class="btn btn-primary"><x-icon name="chart" class="size-4" /> রিপোর্ট দেখুন</button>
    </form>

    <p class="mb-3 flex items-center gap-2 text-sm font-semibold text-leaf-800"><x-leaf class="size-3.5 text-leaf-500" /> {{ bn_date($from) }} – {{ bn_date($to) }}</p>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="মোট বিক্রি" :value="money($totalSales)" icon="chart" tone="leaf" hint="সম্পন্ন অর্ডার থেকে" />
        <x-ops-stat label="মোট অর্ডার" :value="bn($totalOrders)" icon="bag" tone="sun" hint="এই সময়ে দেওয়া হয়েছে" />
        <x-ops-stat label="সম্পন্ন অর্ডার" :value="bn($completedOrders)" icon="check" tone="sky" hint="এই সময়ে সম্পন্ন হয়েছে" />
        <x-ops-stat label="বাতিল অর্ডার" :value="bn($cancelledOrders)" icon="close" tone="clay" hint="এই সময়ে দেওয়া অর্ডারের মধ্যে" />
    </div>
    <p class="mt-2 text-xs text-ink/50">বিক্রি = সম্পন্ন অর্ডারের সর্বমোট (ডেলিভারি চার্জসহ, ছাড় বাদে), সম্পন্ন হওয়ার তারিখ অনুযায়ী। সপ্তাহ শনিবার থেকে শুক্রবার।</p>

    <div class="mt-6 grid gap-5 xl:grid-cols-2">
        <section class="card min-w-0 self-start overflow-hidden">
            <div class="ops-head">
                <h2 class="admin-heading">{{ $periods[$period] }} বিক্রি</h2>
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
                                <td class="text-right">
                                    <span class="whitespace-nowrap {{ $row->amount > 0 ? 'font-bold text-leaf-900' : 'text-ink/35' }}">{{ money($row->amount) }}</span>
                                    <span class="ops-bar ml-auto mt-1 w-20 sm:w-28" aria-hidden="true"><span style="width: {{ round($row->amount / $rowMax * 100, 2) }}%"></span></span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="min-w-0 space-y-5">
            <section class="card overflow-hidden">
                <div class="ops-head">
                    <h2 class="admin-heading">বেশি বিক্রি হওয়া পণ্য</h2>
                    <a href="{{ route('admin.reports.export', $query + ['type' => 'products']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>পণ্য</th><th>পরিমাণ</th><th class="text-right">পণ্যমূল্য</th></tr></thead>
                        <tbody>
                            @forelse ($bestSellers as $row)
                                <tr>
                                    <td>
                                        <span class="font-semibold">{{ $row->product_name }}</span>
                                        <span class="ops-bar mt-1.5 max-w-48" aria-hidden="true"><span style="width: {{ round($row->quantity / $sellerMax * 100) }}%"></span></span>
                                    </td>
                                    <td>{{ bn($row->quantity) }}</td>
                                    <td class="whitespace-nowrap text-right font-semibold">{{ money($row->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><x-ops-empty icon="chart" title="এই সময়ে কোনো বিক্রি নেই।" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="ops-head">
                    <h2 class="admin-heading">কমে আসা স্টক</h2>
                    <a href="{{ route('admin.reports.export', $query + ['type' => 'stock']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>পণ্য</th><th>ওজন/প্যাক</th><th class="text-right">মজুত</th></tr></thead>
                        <tbody>
                            @forelse ($lowStock as $variant)
                                <tr>
                                    <td class="font-semibold">{{ $variant->product->name }}</td>
                                    <td>{{ $variant->label }}</td>
                                    <td class="text-right"><span class="badge {{ $variant->stock > 0 ? 'badge-yellow' : 'badge-red' }}">{{ bn($variant->stock) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><x-ops-empty icon="box" title="সব পণ্যের মজুত পর্যাপ্ত।" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
