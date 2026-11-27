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

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>সময়</th><th>পণ্য</th><th>ধরন</th><th>পরিবর্তন</th><th>অবশিষ্ট</th><th>কে করেছেন</th><th>নোট</th></tr></thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="whitespace-nowrap text-ink/60">{{ bn_date($movement->created_at, true) }}</td>
                            <td><p class="min-w-44 font-semibold text-leaf-900">{{ $movement->variant?->product?->name }}</p><p class="text-xs text-ink/50">{{ $movement->variant?->label }}</p></td>
                            <td class="whitespace-nowrap"><span class="badge badge-dot {{ ['in' => 'badge-green', 'out' => 'badge-red', 'adjust' => 'badge-yellow', 'order' => 'badge-blue', 'cancel' => 'badge-gray'][$movement->type] ?? 'badge-gray' }}">{{ $movement->type_label }}</span></td>
                            <td class="whitespace-nowrap"><span class="catalog-stock {{ $movement->quantity > 0 ? 'catalog-tone-leaf' : 'catalog-tone-clay' }}">{{ $movement->quantity > 0 ? '+' : '−' }}{{ bn(abs($movement->quantity)) }}</span></td>
                            <td class="font-semibold">{{ bn($movement->balance_after) }}</td>
                            <td>{{ $movement->user?->name ?? 'গ্রাহক / সিস্টেম' }}</td>
                            <td class="text-ink/70">{{ $movement->note ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-catalog-empty title="কোনো রেকর্ড পাওয়া যায়নি।" icon="chart">
                                    @if ($filtered)<a href="{{ $reset }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>@endif
                                </x-catalog-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $movements->links() }}
</x-layouts.admin>
