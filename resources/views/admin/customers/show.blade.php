<x-layouts.admin :title="$customer->name">
    <x-slot:actions><a href="{{ route('admin.customers.index') }}" class="btn btn-outline btn-sm">← সব গ্রাহক</a></x-slot:actions>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        <section class="card card-body text-sm">
            <div class="ops-person">
                <span class="ops-avatar ops-avatar-lg" aria-hidden="true">{{ mb_substr($customer->name, 0, 1) }}</span>
                <div class="min-w-0">
                    <h2 class="break-words text-lg font-bold text-leaf-900">{{ $customer->name }}</h2>
                    <p class="text-xs text-ink/50">যোগদান: {{ bn_date($customer->created_at) }}</p>
                    @unless($customer->is_active)<span class="badge badge-red mt-1">বন্ধ</span>@endunless
                </div>
            </div>
            <ul class="mt-4 space-y-2 border-t border-leaf-100 pt-4">
                <li class="flex items-center gap-2.5"><x-icon name="phone" class="size-4 text-leaf-600" /><a class="font-semibold text-leaf-700 underline" href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></li>
                @if ($customer->email)<li class="flex items-center gap-2.5"><x-icon name="mail" class="size-4 text-leaf-600" /><span class="min-w-0 break-all">{{ $customer->email }}</span></li>@endif
                @if ($customer->address)<li class="flex items-start gap-2.5"><x-icon name="pin" class="mt-0.5 size-4 text-leaf-600" /><span class="min-w-0 break-words">{{ $customer->address }}</span></li>@endif
            </ul>
        </section>

        <div class="grid grid-cols-2 content-start gap-3 sm:grid-cols-3 sm:gap-4 xl:content-stretch">
            <x-ops-stat label="মোট অর্ডার" :value="bn($totalOrders)" icon="bag" tone="sun" />
            <x-ops-stat label="সম্পন্ন অর্ডার" :value="bn($completedOrders)" icon="check" tone="sky" />
            <x-ops-stat label="মোট খরচ (সম্পন্ন)" :value="money($spent)" icon="chart" tone="leaf" class="max-sm:col-span-2" />
        </div>
    </div>

    <div class="card mt-5 overflow-hidden">
        <div class="ops-head">
            <h2 class="admin-heading">অর্ডারের ইতিহাস</h2>
            <span class="badge badge-green">{{ bn($orders->total()) }}টি অর্ডার</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>অর্ডার নং</th><th>তারিখ</th><th>মোট</th><th>পেমেন্ট</th><th>অবস্থা</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a class="font-bold text-leaf-700 underline-offset-2 hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                            <td class="whitespace-nowrap">{{ bn_date($order->created_at) }}</td>
                            <td class="whitespace-nowrap font-semibold">{{ money($order->total) }}</td>
                            <td><x-status-badge :status="$order->payment_status" /></td>
                            <td><x-status-badge :status="$order->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-ops-empty icon="bag" title="এখনো কোনো অর্ডার নেই।" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $orders->links() }}
</x-layouts.admin>
