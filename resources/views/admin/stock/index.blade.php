<x-layouts.admin title="স্টক ব্যবস্থাপনা">
    <x-slot:actions>
        <a href="{{ route('admin.stock.history') }}" class="btn btn-outline btn-sm"><x-icon name="chart" class="size-4" /> মজুতের ইতিহাস</a>
    </x-slot:actions>

    <div class="mb-5 grid grid-cols-3 gap-2 sm:gap-3">
        @foreach ([['মোট ভ্যারিয়েন্ট', $totalCount, null, 'text-leaf-800'], ['কম স্টক', $lowCount, 'low', 'text-sun-600'], ['স্টক শেষ', $outCount, 'out', 'text-clay-600']] as [$label, $count, $level, $tone])
            <a href="{{ route('admin.stock.index', $level ? ['level' => $level] : []) }}" class="card card-body !p-3 text-center transition hover:-translate-y-0.5 sm:!p-6 sm:text-left {{ request('level') === $level ? 'ring-2 ring-leaf-500' : '' }}">
                <p class="text-xs font-semibold text-ink/60 sm:text-sm">{{ $label }}</p>
                <p class="font-display text-3xl {{ $tone }}">{{ bn($count) }}</p>
            </a>
        @endforeach
    </div>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_14rem_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="পণ্য বা ওজন দিয়ে খুঁজুন" aria-label="খুঁজুন">
        <select class="input" name="category" aria-label="ক্যাটাগরি">
            <option value="">সব ক্যাটাগরি</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <select class="input" name="level" aria-label="মজুতের অবস্থা">
            <option value="">সব মজুত</option>
            <option value="low" @selected(request('level') === 'low')>কম স্টক</option>
            <option value="out" @selected(request('level') === 'out')>স্টক শেষ</option>
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div x-data="{ open: false, action: '', name: '', current: '', mode: 'add' }" @keydown.escape.window="open = false">
        <div class="card overflow-hidden">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>পণ্য</th><th>ওজন/প্যাকেট</th><th>মজুত</th><th>সীমা</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                    <tbody>
                        @forelse ($variants as $variant)
                            <tr>
                                <td>
                                    <p class="min-w-44 font-semibold">{{ $variant->product->emoji }} {{ $variant->product->name }}</p>
                                    <p class="text-xs text-ink/50">{{ $variant->product->category?->name }}</p>
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ $variant->label }}
                                    @unless ($variant->is_active && $variant->product->is_active)<span class="badge badge-gray">নিষ্ক্রিয়</span>@endunless
                                </td>
                                <td class="text-lg font-bold">{{ bn($variant->stock) }}</td>
                                <td class="text-ink/60">{{ bn($variant->low_stock_threshold) }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($variant->stock <= 0)
                                        <span class="badge badge-red">স্টক শেষ</span>
                                    @elseif ($variant->isLowStock())
                                        <span class="badge badge-yellow">কম স্টক</span>
                                    @else
                                        <span class="badge badge-green">পর্যাপ্ত</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="btn btn-primary btn-sm whitespace-nowrap"
                                                data-action="{{ route('admin.stock.adjust', $variant) }}"
                                                data-name="{{ $variant->product->name }} — {{ $variant->label }}"
                                                data-current="{{ bn($variant->stock) }}"
                                                @click="$refs.form.reset(); action = $el.dataset.action; name = $el.dataset.name; current = $el.dataset.current; mode = 'add'; open = true">
                                            <x-icon name="edit" class="size-4" /> সমন্বয়
                                        </button>
                                        <a href="{{ route('admin.stock.history', ['variant' => $variant->id]) }}" class="btn btn-outline btn-sm">ইতিহাস</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-ink/50">কোনো ভ্যারিয়েন্ট পাওয়া যায়নি।</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="open" x-cloak class="fixed inset-0 z-[55] grid place-items-center bg-black/40 p-4" @click.self="open = false">
            <form x-ref="form" method="POST" :action="action" class="card card-body max-h-full w-full max-w-md space-y-4 overflow-y-auto" role="dialog" aria-modal="true">
                @csrf
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg text-leaf-900">মজুত সমন্বয়</h2>
                        <p class="text-sm font-semibold" x-text="name"></p>
                        <p class="text-sm text-ink/60">বর্তমান মজুত: <span x-text="current"></span></p>
                    </div>
                    <button type="button" @click="open = false" aria-label="বন্ধ করুন"><x-icon name="close" /></button>
                </div>
                <label class="block"><span class="label">কাজের ধরন</span>
                    <select class="input" name="mode" x-model="mode">
                        <option value="add">মজুত যোগ করুন</option>
                        <option value="remove">মজুত বিয়োগ করুন</option>
                        <option value="set">গণনা অনুযায়ী মোট সংখ্যা বসান</option>
                    </select>
                </label>
                <label class="block"><span class="label" x-text="mode === 'set' ? 'নতুন মোট মজুত' : 'পরিমাণ'">পরিমাণ</span>
                    <input class="input" type="number" name="quantity" :min="mode === 'set' ? 0 : 1" max="1000000" required>
                </label>
                <label class="block"><span class="label">নোট (ঐচ্ছিক)</span>
                    <input class="input" name="note" maxlength="255" placeholder="যেমন: নতুন চালান, নষ্ট পণ্য">
                </label>
                <button class="btn btn-primary w-full">সংরক্ষণ করুন</button>
            </form>
        </div>
    </div>
    {{ $variants->links() }}
</x-layouts.admin>
