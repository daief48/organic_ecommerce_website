@php
    $filtered = request()->anyFilled(['q', 'type', 'from', 'to']);
    $reset = route('admin.stock.history', $variant ? ['variant' => $variant->id] : []);
@endphp
<x-layouts.admin title="মজুতের ইতিহাস">
    <x-slot:actions>
        <a href="{{ route('admin.stock.index') }}" class="btn btn-outline btn-sm">← স্টক তালিকা</a>
    </x-slot:actions>

    @if ($variant)
        <div class="card mb-5 flex flex-wrap items-center gap-3 p-4">
            <x-product-art :product="$variant->product" class="size-12 shrink-0" emojiClass="text-2xl" />
            <p class="min-w-0 flex-1 break-words font-semibold text-leaf-900">{{ $variant->product->name }} — {{ $variant->label }}</p>
            <a href="{{ route('admin.stock.history') }}" class="btn btn-outline btn-sm">সব দেখুন</a>
        </div>
    @endif

    <div class="catalog-stats">
        <x-catalog-stat label="রেকর্ড সংখ্যা" :value="bn($movements->total())" icon="chart" />
        <x-catalog-stat label="মোট যোগ হয়েছে" :value="'+'.bn($addedTotal)" icon="plus" />
        <x-catalog-stat label="মোট কমেছে" :value="'−'.bn($removedTotal)" icon="minus" tone="clay" />
    </div>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_12rem_11rem_11rem_auto]">
        @if ($variant)<input type="hidden" name="variant" value="{{ $variant->id }}">@endif
        <label><span class="label">পণ্য</span><input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="পণ্যের নাম"></label>
        <label><span class="label">ধরন</span>
            <select class="input" name="type">
                <option value="">সব ধরন</option>
                @foreach (\App\Models\StockMovement::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label><span class="label">শুরুর তারিখ</span><input class="input" type="date" name="from" value="{{ request('from') }}"></label>
        <label><span class="label">শেষের তারিখ</span><input class="input" type="date" name="to" value="{{ request('to') }}"></label>
        <button class="btn btn-outline self-end"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    @if ($filtered)
        <div class="catalog-listhead justify-end">
            <a href="{{ $reset }}" class="catalog-reset ml-auto"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>
        </div>
    @endif

    @if ($movements->isEmpty())
        <div class="card">
            <x-catalog-empty title="কোনো রেকর্ড পাওয়া যায়নি।" icon="chart">
                @if ($filtered)<a href="{{ $reset }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>@endif
            </x-catalog-empty>
        </div>
    @else
        @php
            $looks = ['in' => ['plus', 'catalog-tone-leaf', 'badge-green'], 'out' => ['minus', 'catalog-tone-clay', 'badge-red'], 'adjust' => ['edit', 'catalog-tone-sun', 'badge-yellow'], 'order' => ['bag', 'stk-tone-sky', 'badge-blue'], 'cancel' => ['close', 'catalog-tone-gray', 'badge-gray']];
        @endphp
        <div class="space-y-5">
            @foreach ($movements->getCollection()->groupBy(fn ($m) => $m->created_at->toDateString()) as $day)
                <section>
                    <h2 class="stk-day">{{ bn_date($day->first()->created_at) }} <span>{{ bn($day->count()) }}টি রেকর্ড</span></h2>
                    <ul class="card stk-log">
                        @foreach ($day as $movement)
                            @php [$icon, $tone, $badge] = $looks[$movement->type] ?? ['box', 'catalog-tone-gray', 'badge-gray']; @endphp
                            <li>
                                <span class="stk-log-icon {{ $tone }}" aria-hidden="true"><x-icon :name="$icon" class="size-4.5" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="font-semibold text-leaf-900">{{ $movement->variant?->product?->name }}</span>
                                        <span class="text-xs text-ink/50">{{ $movement->variant?->label }}</span>
                                        <span class="badge badge-dot {{ $badge }}">{{ $movement->type_label }}</span>
                                    </p>
                                    @if ($movement->note)<p class="mt-0.5 break-words text-sm text-ink/70">{{ $movement->note }}</p>@endif
                                    <p class="text-xs text-ink/45">{{ bn($movement->created_at->format('g:i')) }} {{ $movement->created_at->format('A') }} · {{ $movement->user?->name ?? 'গ্রাহক / সিস্টেম' }}</p>
                                </div>
                                <div class="stk-change">
                                    <span class="catalog-stock {{ $movement->quantity > 0 ? 'catalog-tone-leaf' : 'catalog-tone-clay' }}">{{ $movement->quantity > 0 ? '+' : '−' }}{{ bn(abs($movement->quantity)) }}</span>
                                    <span class="text-xs text-ink/55">অবশিষ্ট {{ bn($movement->balance_after) }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
    {{ $movements->links() }}
</x-layouts.admin>
