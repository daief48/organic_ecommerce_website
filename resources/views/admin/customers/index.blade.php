<x-layouts.admin title="গ্রাহক তালিকা">
    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="নিবন্ধিত গ্রাহক" :value="bn($stats['total'])" icon="users" tone="leaf" />
        <x-ops-stat label="নতুন গ্রাহক" :value="bn($stats['recent'])" icon="user" tone="sky" hint="গত ৩০ দিনে নিবন্ধিত" />
        <x-ops-stat label="অর্ডার করেছেন" :value="bn($stats['ordered'])" icon="bag" tone="sun" hint="অন্তত একটি অর্ডার" />
        <x-ops-stat label="বন্ধ অ্যাকাউন্ট" :value="bn($stats['inactive'])" icon="close" tone="clay" />
    </div>

    <form method="GET" class="card people-search">
        <input type="search" name="q" value="{{ $search }}" class="input" placeholder="নাম, ফোন বা ইমেইল" aria-label="গ্রাহক খুঁজুন">
        <button class="btn btn-primary"><x-icon name="search" class="size-4" /> খুঁজুন</button>
        @if ($search !== '')<a href="{{ route('admin.customers.index') }}" class="btn btn-outline">সব দেখুন</a>@endif
    </form>
    <p class="people-note">শুধু নিবন্ধিত গ্রাহক। অতিথি অর্ডার <a href="{{ route('admin.orders.index') }}">অর্ডার তালিকায়</a> পাবেন। খরচের হিসাবে শুধু সম্পন্ন অর্ডার ধরা হয়েছে।</p>

    <div class="people-listhead">
        <h2 class="admin-heading">গ্রাহক তালিকা</h2>
        <span class="badge badge-green">{{ bn($customers->total()) }} জন</span>
    </div>

    @if ($customers->isEmpty())
        <div class="card">
            <x-ops-empty icon="users" title="কোনো গ্রাহক পাওয়া যায়নি।">
                @if ($search !== '')<a href="{{ route('admin.customers.index') }}" class="btn btn-outline btn-sm">সব দেখুন</a>@endif
            </x-ops-empty>
        </div>
    @else
        <div class="people-grid">
            @foreach ($customers as $customer)
                <article @class(['card people-card', 'is-off' => ! $customer->is_active])>
                    <div class="people-top">
                        <span class="ops-avatar" aria-hidden="true">{{ mb_substr($customer->name, 0, 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="people-name">{{ $customer->name }}</h3>
                            <p class="people-sub">যোগদান: {{ bn_date($customer->created_at) }}</p>
                        </div>
                        @unless($customer->is_active)<span class="badge badge-red shrink-0">বন্ধ</span>@endunless
                    </div>

                    <ul class="people-contact">
                        @if ($customer->phone)<li><x-icon name="phone" class="size-4" /><a class="font-semibold" href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></li>@endif
                        @if ($customer->email)<li><x-icon name="mail" class="size-4" /><span>{{ $customer->email }}</span></li>@endif
                    </ul>

                    <dl class="people-tally">
                        <div><dt>অর্ডার</dt><dd>{{ bn($customer->orders_count) }}</dd></div>
                        <div><dt>মোট খরচ</dt><dd>{{ money($customer->spent ?? 0) }}</dd></div>
                    </dl>

                    <div class="people-actions">
                        <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline btn-sm flex-1" aria-label="দেখুন: {{ $customer->name }}">দেখুন <x-icon name="arrow" class="size-3.5" /></a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    {{ $customers->links() }}
</x-layouts.admin>
