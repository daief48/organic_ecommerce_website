<x-layouts.admin title="অর্ডার ব্যবস্থাপনা">
    @php $query = array_filter(\Illuminate\Support\Arr::except($filters, 'status')); $current = $filters['status'] ?? null; @endphp
    <nav class="mb-4 flex gap-2 overflow-x-auto pb-1" aria-label="অর্ডারের অবস্থা">
        <a href="{{ route('admin.orders.index', $query) }}" class="btn btn-sm shrink-0 {{ $current ? 'btn-outline' : 'btn-primary' }}">সব ({{ bn($counts->sum()) }})</a>
        @foreach (\App\Models\Order::STATUSES as $key => $label)
            <a href="{{ route('admin.orders.index', $query + ['status' => $key]) }}" class="btn btn-sm shrink-0 {{ $current === $key ? 'btn-primary' : 'btn-outline' }}">{{ $label }} ({{ bn($counts[$key] ?? 0) }})</a>
        @endforeach
    </nav>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] lg:items-end">
        @if ($current)<input type="hidden" name="status" value="{{ $current }}">@endif
        <x-field name="q" label="খুঁজুন" :value="$filters['q'] ?? ''" placeholder="অর্ডার নং, নাম বা ফোন" />
        <x-field name="from" type="date" label="শুরুর তারিখ" :value="$filters['from'] ?? ''" />
        <x-field name="to" type="date" label="শেষ তারিখ" :value="$filters['to'] ?? ''" />
        <div class="flex gap-2">
            <button class="btn btn-primary"><x-icon name="search" class="size-4" /> খুঁজুন</button>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">মুছুন</a>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>অর্ডার নং</th><th>গ্রাহক</th><th>তারিখ</th><th>মোট</th><th>পেমেন্ট</th><th>অবস্থা</th><th></th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="font-semibold">{{ $order->order_number }}</td>
                            <td>{{ $order->customer_name }}<span class="block text-xs text-ink/50">{{ $order->phone }}</span></td>
                            <td class="whitespace-nowrap">{{ bn_date($order->created_at, true) }}</td>
                            <td class="whitespace-nowrap">{{ money($order->total) }}</td>
                            <td><span class="mb-1 block text-xs text-ink/60">{{ $order->payment_method_label }}</span><x-status-badge :status="$order->payment_status" /></td>
                            <td><x-status-badge :status="$order->status" /></td>
                            <td class="text-right"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline btn-sm">দেখুন</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-ink/50">কোনো অর্ডার পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $orders->links() }}
</x-layouts.admin>
