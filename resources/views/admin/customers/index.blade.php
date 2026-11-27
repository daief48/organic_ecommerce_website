<x-layouts.admin title="গ্রাহক তালিকা">
    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="নিবন্ধিত গ্রাহক" :value="bn($stats['total'])" icon="users" tone="leaf" />
        <x-ops-stat label="নতুন গ্রাহক" :value="bn($stats['recent'])" icon="user" tone="sky" hint="গত ৩০ দিনে নিবন্ধিত" />
        <x-ops-stat label="অর্ডার করেছেন" :value="bn($stats['ordered'])" icon="bag" tone="sun" hint="অন্তত একটি অর্ডার" />
        <x-ops-stat label="বন্ধ অ্যাকাউন্ট" :value="bn($stats['inactive'])" icon="close" tone="clay" />
    </div>

    <form method="GET" class="card mb-3 flex flex-wrap gap-2 p-3 sm:p-4">
        <input type="search" name="q" value="{{ $search }}" class="input min-w-0 flex-1 basis-52" placeholder="নাম, ফোন বা ইমেইল" aria-label="গ্রাহক খুঁজুন">
        <button class="btn btn-primary shrink-0 max-sm:w-full"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>
    <p class="mb-4 text-xs text-ink/50">শুধু নিবন্ধিত গ্রাহক। অতিথি অর্ডার <a class="underline" href="{{ route('admin.orders.index') }}">অর্ডার তালিকায়</a> পাবেন। খরচের হিসাবে শুধু সম্পন্ন অর্ডার ধরা হয়েছে।</p>

    <div class="card overflow-hidden">
        <div class="ops-head">
            <h2 class="admin-heading">গ্রাহক তালিকা</h2>
            <span class="badge badge-green">{{ bn($customers->total()) }} জন</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>নাম</th><th>ফোন</th><th>যোগদান</th><th>অর্ডার</th><th>মোট খরচ</th><th></th></tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <span class="ops-person">
                                    <span class="ops-avatar" aria-hidden="true">{{ mb_substr($customer->name, 0, 1) }}</span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block font-semibold">{{ $customer->name }} @unless($customer->is_active)<span class="badge badge-red">বন্ধ</span>@endunless</span>
                                        <span class="block break-all text-xs text-ink/50">{{ $customer->email }}</span>
                                    </span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">{{ $customer->phone }}</td>
                            <td class="whitespace-nowrap text-ink/70">{{ bn_date($customer->created_at) }}</td>
                            <td><span class="badge {{ $customer->orders_count ? 'badge-green' : 'badge-gray' }}">{{ bn($customer->orders_count) }}</span></td>
                            <td class="whitespace-nowrap font-bold text-leaf-900">{{ money($customer->spent ?? 0) }}</td>
                            <td class="text-right"><a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline btn-sm whitespace-nowrap">দেখুন <x-icon name="arrow" class="size-3.5" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ops-empty icon="users" title="কোনো গ্রাহক পাওয়া যায়নি।" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $customers->links() }}
</x-layouts.admin>
