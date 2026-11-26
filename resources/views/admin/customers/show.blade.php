<x-layouts.admin :title="$customer->name">
    <x-slot:actions><a href="{{ route('admin.customers.index') }}" class="btn btn-outline btn-sm">← সব গ্রাহক</a></x-slot:actions>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-body text-sm">
            <p class="font-semibold"><a class="text-leaf-700 underline" href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></p>
            @if ($customer->email)<p class="break-all">{{ $customer->email }}</p>@endif
            @if ($customer->address)<p class="mt-1 break-words">{{ $customer->address }}</p>@endif
            <p class="mt-1 text-xs text-ink/50">যোগদান: {{ bn_date($customer->created_at) }}</p>
        </div>
        @foreach (['মোট অর্ডার' => bn($totalOrders), 'সম্পন্ন অর্ডার' => bn($completedOrders), 'মোট খরচ (সম্পন্ন)' => money($spent)] as $label => $value)
            <div class="card card-body"><p class="text-sm font-semibold text-ink/60">{{ $label }}</p><p class="mt-2 text-3xl font-bold text-leaf-800">{{ $value }}</p></div>
        @endforeach
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>অর্ডার নং</th><th>তারিখ</th><th>মোট</th><th>পেমেন্ট</th><th>অবস্থা</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a class="font-semibold text-leaf-700 hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                            <td class="whitespace-nowrap">{{ bn_date($order->created_at) }}</td>
                            <td class="whitespace-nowrap">{{ money($order->total) }}</td>
                            <td><x-status-badge :status="$order->payment_status" /></td>
                            <td><x-status-badge :status="$order->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-ink/50">এখনো কোনো অর্ডার নেই।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $orders->links() }}
</x-layouts.admin>
