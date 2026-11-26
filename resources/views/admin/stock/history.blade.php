<x-layouts.admin title="মজুতের ইতিহাস">
    <x-slot:actions>
        <a href="{{ route('admin.stock.index') }}" class="btn btn-outline btn-sm">← স্টক তালিকা</a>
    </x-slot:actions>

    @if ($variant)
        <p class="mb-4 text-sm font-semibold">{{ $variant->product->name }} — {{ $variant->label }}
            <a href="{{ route('admin.stock.history') }}" class="ml-2 text-leaf-700 underline">সব দেখুন</a></p>
    @endif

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

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>সময়</th><th>পণ্য</th><th>ধরন</th><th>পরিবর্তন</th><th>অবশিষ্ট</th><th>কে করেছেন</th><th>নোট</th></tr></thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="whitespace-nowrap text-ink/60">{{ bn_date($movement->created_at, true) }}</td>
                            <td><p class="min-w-44 font-semibold">{{ $movement->variant?->product?->name }}</p><p class="text-xs text-ink/50">{{ $movement->variant?->label }}</p></td>
                            <td class="whitespace-nowrap"><span class="badge {{ ['in' => 'badge-green', 'out' => 'badge-red', 'adjust' => 'badge-yellow', 'order' => 'badge-blue', 'cancel' => 'badge-gray'][$movement->type] ?? 'badge-gray' }}">{{ $movement->type_label }}</span></td>
                            <td class="whitespace-nowrap font-bold {{ $movement->quantity > 0 ? 'text-leaf-600' : 'text-clay-600' }}">{{ $movement->quantity > 0 ? '+' : '−' }}{{ bn(abs($movement->quantity)) }}</td>
                            <td>{{ bn($movement->balance_after) }}</td>
                            <td>{{ $movement->user?->name ?? 'গ্রাহক / সিস্টেম' }}</td>
                            <td class="text-ink/70">{{ $movement->note ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-ink/50">কোনো রেকর্ড পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $movements->links() }}
</x-layouts.admin>
