<x-layouts.admin title="রিপোর্ট ও হিসাব">
    @php
        $query = ['period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString()];
        $sellerMax = max(1, (int) $bestSellers->max('quantity'));

        $span = fn ($row) => bn_date($row->start).($row->start->isSameDay($row->end) ? '' : ' – '.bn_date($row->end));
        $bars = $rows->values()->map(fn ($row) => ['when' => $span($row), 'amount' => money($row->amount), 'orders' => bn($row->orders)]);
        $latest = $bars->last();

        // the axis ends at a round number just above the best period
        $peak = (float) $rows->max('amount');
        $axisTop = 1;
        if ($peak > 0) {
            $unit = 10 ** floor(log10($peak));
            $axisTop = collect([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10])->map(fn ($step) => $step * $unit)->first(fn ($value) => $value >= $peak, $peak);
        }
    @endphp

    {{-- Summary of the chosen range --}}
    <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6" data-reveal>
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
        <div class="relative lg:pr-16">
            <p class="font-display text-xl sm:text-2xl">{{ $periods[$period] }} রিপোর্ট</p>
            <p class="mt-1 text-sm text-leaf-100/75">{{ bn_date($from) }} – {{ bn_date($to) }}</p>
        </div>
        <dl class="biz-figures relative mt-4">
            <div class="is-main"><dt>মোট বিক্রি</dt><dd class="text-shimmer">{{ money($totalSales) }}</dd><dd class="biz-figure-hint">সম্পন্ন অর্ডার থেকে</dd></div>
            <div><dt>মোট অর্ডার</dt><dd>{{ bn($totalOrders) }}</dd><dd class="biz-figure-hint">এই সময়ে দেওয়া হয়েছে</dd></div>
            <div><dt>সম্পন্ন অর্ডার</dt><dd>{{ bn($completedOrders) }}</dd><dd class="biz-figure-hint">এই সময়ে সম্পন্ন হয়েছে</dd></div>
            <div><dt>বাতিল অর্ডার</dt><dd>{{ bn($cancelledOrders) }}</dd><dd class="biz-figure-hint">এই সময়ে দেওয়া অর্ডারের মধ্যে</dd></div>
        </dl>
    </section>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="card card-body mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
        <x-field name="period" type="select" label="রিপোর্টের ধরন" :value="$period" :options="$periods" />
        <x-field name="from" type="date" label="শুরুর তারিখ" :value="$from->toDateString()" />
        <x-field name="to" type="date" label="শেষ তারিখ" :value="$to->toDateString()" />
        <button class="btn btn-primary"><x-icon name="chart" class="size-4" /> রিপোর্ট দেখুন</button>
    </form>
    <p class="mb-5 px-1 text-xs text-ink/55">বিক্রি = সম্পন্ন অর্ডারের সর্বমোট (ডেলিভারি চার্জসহ, ছাড় বাদে), সম্পন্ন হওয়ার তারিখ অনুযায়ী। সপ্তাহ শনিবার থেকে শুক্রবার।</p>

    {{-- Sales over time --}}
    <section class="card card-body mb-5 min-w-0">
        <div class="catalog-section-head">
            <div class="pform-title">
                <span class="pform-icon" aria-hidden="true"><x-icon name="chart" class="size-5" /></span>
                <div class="min-w-0">
                    <h2 class="font-bold text-leaf-900">{{ $periods[$period] }} বিক্রি</h2>
                    <p class="text-xs text-ink/55">যেকোনো দণ্ডে চাপ দিলে সেই সময়ের হিসাব দেখা যাবে।</p>
                </div>
            </div>
            <a href="{{ route('admin.reports.export', $query + ['type' => 'sales']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
        </div>

        @if ($peak > 0)
            <div class="mt-4" x-data="{
                    bars: {{ Illuminate\Support\Js::from($bars) }},
                    active: {{ $bars->count() - 1 }},
                    pick(event) {
                        const column = event.target.closest('[data-i]');
                        if (column) this.active = Number(column.dataset.i);
                    },
                    move(step) {
                        this.active = Math.min(this.bars.length - 1, Math.max(0, this.active + step));
                        this.$refs.plot.children[this.active].scrollIntoView({ block: 'nearest', inline: 'nearest' });
                    },
                }">
                <p class="biz-readout" aria-live="polite">
                    <span class="biz-readout-when" x-text="bars[active].when">{{ $latest['when'] }}</span>
                    <b x-text="bars[active].amount">{{ $latest['amount'] }}</b>
                    <span>সম্পন্ন অর্ডার: <span x-text="bars[active].orders">{{ $latest['orders'] }}</span></span>
                </p>

                <div class="biz-chart">
                    <div class="biz-axis" aria-hidden="true">
                        <span>{{ money($axisTop) }}</span>
                        <span>{{ money($axisTop / 2) }}</span>
                        <span>{{ money(0) }}</span>
                    </div>
                    <div class="biz-scroll">
                        <div class="biz-track" style="min-width: {{ $rows->count() * 5 }}px">
                            <div class="biz-plot" x-ref="plot" tabindex="0" role="group"
                                 aria-label="{{ $periods[$period] }} বিক্রির বার চার্ট; বাম ও ডান তীর চেপে সময় বদলান"
                                 x-effect="[...$el.children].forEach((column, i) => column.classList.toggle('is-active', i === active))"
                                 @mouseover="pick($event)" @click="pick($event)"
                                 @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)">
                                @foreach ($rows->values() as $row)
                                    <div class="biz-column" data-i="{{ $loop->index }}">
                                        @if ($row->amount > 0)<span class="biz-bar" style="height: {{ round($row->amount / $axisTop * 100, 2) }}%"></span>@endif
                                    </div>
                                @endforeach
                            </div>
                            <div class="biz-dates" aria-hidden="true">
                                <span>{{ bn_date($rows->first()->start) }}</span>
                                @if ($rows->count() > 1)<span>{{ bn_date($rows->last()->end) }}</span>@endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <x-ops-empty icon="chart" title="এই সময়ে কোনো বিক্রি নেই।" />
        @endif
    </section>

    <div class="grid items-start gap-5 xl:grid-cols-2">
        {{-- The same figures as a table --}}
        <section class="card min-w-0 overflow-hidden">
            <div class="ops-head">
                <div class="min-w-0">
                    <h2 class="admin-heading">বিস্তারিত হিসাব</h2>
                    <p class="text-xs text-ink/55">নতুন সময় আগে দেখানো হচ্ছে।</p>
                </div>
            </div>
            <div class="table-wrap max-h-[40rem] overflow-y-auto">
                <table class="table biz-sales">
                    <thead><tr><th>সময়কাল</th><th>সম্পন্ন অর্ডার</th><th class="text-right">বিক্রি</th></tr></thead>
                    <tbody>
                        @foreach ($rows->reverse() as $row)
                            <tr>
                                <td><span class="whitespace-nowrap">{{ bn_date($row->start) }}</span>@if(! $row->start->isSameDay($row->end)) – <span class="whitespace-nowrap">{{ bn_date($row->end) }}</span>@endif</td>
                                <td>{{ bn($row->orders) }}</td>
                                <td class="whitespace-nowrap text-right {{ $row->amount > 0 ? 'font-bold text-leaf-900' : 'text-ink/35' }}">{{ money($row->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="min-w-0 space-y-5">
            <section class="card overflow-hidden">
                <div class="ops-head">
                    <div class="min-w-0">
                        <h2 class="admin-heading">বেশি বিক্রি হওয়া পণ্য</h2>
                        <p class="text-xs text-ink/55">বিক্রি হওয়া পরিমাণ অনুযায়ী সাজানো।</p>
                    </div>
                    <a href="{{ route('admin.reports.export', $query + ['type' => 'products']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
                </div>
                @if ($bestSellers->isEmpty())
                    <x-ops-empty icon="chart" title="এই সময়ে কোনো বিক্রি নেই।" />
                @else
                    <ol class="biz-list">
                        @foreach ($bestSellers as $row)
                            <li>
                                <span class="biz-rank {{ $loop->first ? 'is-first' : '' }}">{{ bn($loop->iteration) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="break-words font-semibold">{{ $row->product_name }}</p>
                                    <span class="ops-bar my-1.5" aria-hidden="true"><span style="width: {{ round($row->quantity / $sellerMax * 100) }}%"></span></span>
                                    <p class="flex flex-wrap justify-between gap-x-3 text-xs text-ink/60">
                                        <span>পরিমাণ: {{ bn($row->quantity) }}</span>
                                        <span>পণ্যমূল্য: <b class="text-sm text-leaf-900">{{ money($row->amount) }}</b></span>
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="card overflow-hidden">
                <div class="ops-head">
                    <div class="min-w-0">
                        <h2 class="admin-heading">কমে আসা স্টক</h2>
                        <p class="text-xs text-ink/55">এখনকার মজুত; উপরের তারিখের সঙ্গে সম্পর্কিত নয়।</p>
                    </div>
                    <a href="{{ route('admin.reports.export', $query + ['type' => 'stock']) }}" class="btn btn-outline btn-sm">CSV ডাউনলোড</a>
                </div>
                @if ($lowStock->isEmpty())
                    <x-ops-empty icon="box" title="সব পণ্যের মজুত পর্যাপ্ত।" />
                @else
                    <ul class="biz-list max-h-[28rem] overflow-y-auto">
                        @foreach ($lowStock as $variant)
                            <li class="items-center">
                                <span class="biz-rank {{ $variant->stock > 0 ? 'is-low' : 'is-out' }}" aria-hidden="true"><x-icon name="box" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="break-words font-semibold">{{ $variant->product->name }}</p>
                                    <p class="text-xs text-ink/55">{{ $variant->label }}</p>
                                </div>
                                <span class="badge shrink-0 {{ $variant->stock > 0 ? 'badge-yellow' : 'badge-red' }}">মজুত {{ bn($variant->stock) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
