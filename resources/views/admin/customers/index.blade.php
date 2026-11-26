<x-layouts.admin title="গ্রাহক তালিকা">
    <form method="GET" class="mb-3 flex gap-2">
        <input type="search" name="q" value="{{ $search }}" class="input max-w-md" placeholder="নাম, ফোন বা ইমেইল" aria-label="গ্রাহক খুঁজুন">
        <button class="btn btn-primary shrink-0"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>
    <p class="mb-3 text-xs text-ink/50">শুধু নিবন্ধিত গ্রাহক। অতিথি অর্ডার <a class="underline" href="{{ route('admin.orders.index') }}">অর্ডার তালিকায়</a> পাবেন। খরচের হিসাবে শুধু সম্পন্ন অর্ডার ধরা হয়েছে।</p>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>নাম</th><th>ফোন</th><th>যোগদান</th><th>অর্ডার</th><th>মোট খরচ</th><th></th></tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="font-semibold">{{ $customer->name }} @unless($customer->is_active)<span class="badge badge-red">বন্ধ</span>@endunless<span class="block text-xs font-normal text-ink/50">{{ $customer->email }}</span></td>
                            <td>{{ $customer->phone }}</td>
                            <td class="whitespace-nowrap">{{ bn_date($customer->created_at) }}</td>
                            <td>{{ bn($customer->orders_count) }}</td>
                            <td class="whitespace-nowrap">{{ money($customer->spent ?? 0) }}</td>
                            <td class="text-right"><a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline btn-sm">দেখুন</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-ink/50">কোনো গ্রাহক পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $customers->links() }}
</x-layouts.admin>
