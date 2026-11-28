<x-layouts.admin :title="$staff->exists ? 'কর্মী সম্পাদনা' : 'নতুন কর্মী'">
    <x-slot:actions><a href="{{ route('admin.staff.index') }}" class="btn btn-outline btn-sm">← কর্মী তালিকা</a></x-slot:actions>

    <form method="POST" action="{{ $staff->exists ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" class="mx-auto max-w-6xl">
        @csrf
        @if ($staff->exists) @method('PUT') @endif

        <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
            <div class="relative flex flex-wrap items-center gap-4 lg:pr-16">
                <span class="comm-hero-avatar" aria-hidden="true">
                    @if ($staff->exists){{ mb_substr($staff->name, 0, 1) }}@else<x-icon name="user" class="size-7" />@endif
                </span>
                <div class="min-w-0 flex-1">
                    <p class="break-words font-display text-xl sm:text-2xl">{{ $staff->exists ? $staff->name : 'নতুন কর্মী যোগ করুন' }}</p>
                    @if ($staff->exists)
                        <p class="mt-1 text-sm text-leaf-100/75">যোগ হয়েছে {{ bn_date($staff->created_at) }}@if ($staff->deliveries_count) · বরাদ্দ অর্ডার: {{ bn($staff->deliveries_count) }}টি @endif</p>
                        <p class="mt-2.5 flex flex-wrap gap-2">
                            <span class="badge badge-yellow">{{ $staff->role_label }}</span>
                            <span class="badge badge-dot {{ $staff->is_active ? 'badge-green' : 'badge-red' }}">{{ $staff->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                        </p>
                    @else
                        <p class="mt-1 text-sm text-leaf-100/75">নাম, মোবাইল নম্বর, ভূমিকা আর পাসওয়ার্ড দিলেই অ্যাকাউন্ট তৈরি।</p>
                    @endif
                </div>
                @if ($staff->exists && $staff->phone)
                    <a href="tel:{{ $staff->phone }}" class="btn btn-accent"><x-icon name="phone" class="size-4" /> কল করুন · {{ $staff->phone }}</a>
                @endif
            </div>
        </section>

        <div class="catalog-layout">
            <div class="space-y-5">
                <section class="card card-body space-y-5">
                    <div class="catalog-section-head">
                        <x-comm-head icon="user" title="ব্যক্তিগত তথ্য" note="নাম আর যোগাযোগের ঠিকানা।" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field name="name" label="নাম" :value="$staff->name" required />
                        <x-field name="phone" label="মোবাইল নম্বর" :value="$staff->phone" required inputmode="tel" placeholder="01XXXXXXXXX" />
                        <x-field name="email" type="email" label="ইমেইল" :value="$staff->email" />
                        <x-field name="address" label="ঠিকানা" :value="$staff->address" />
                    </div>
                </section>

                <section class="card card-body space-y-5">
                    <div class="catalog-section-head">
                        <x-comm-head icon="shield" title="ভূমিকা ও লগইন" note="ভূমিকা অনুযায়ী প্যানেলের পাতা দেখা যায়।" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field name="role" type="select" label="ভূমিকা" :value="$staff->role" :options="\Illuminate\Support\Arr::except(\App\Models\User::ROLES, 'customer')" required />
                        @if ($staff->exists)
                            <x-field name="password" type="password" label="নতুন পাসওয়ার্ড" autocomplete="new-password" hint="পরিবর্তন না করলে খালি রাখুন।" />
                        @else
                            <x-field name="password" type="password" label="পাসওয়ার্ড" autocomplete="new-password" hint="কমপক্ষে ৮ অক্ষর।" required />
                        @endif
                    </div>
                    <label class="ops-toggle">
                        <span>সক্রিয় অ্যাকাউন্ট (লগইন করতে পারবেন)</span>
                        <input type="checkbox" name="is_active" value="1" class="ops-switch" @checked(old('_token') ? old('is_active') : $staff->is_active)>
                    </label>
                </section>
            </div>

            {{-- mirrors the role middleware in routes/web.php --}}
            <aside class="card card-body space-y-4">
                <x-comm-head icon="lock" title="কোন ভূমিকা কী পারেন" note="ভূমিকা বেছে নেওয়ার আগে দেখে নিন।" />
                <dl class="comm-roles">
                    @foreach ([
                        'owner' => 'প্যানেলের সব পাতা, সঙ্গে রিপোর্ট, কর্মী ও সেটিংস।',
                        'manager' => 'অর্ডার, গ্রাহক, পণ্য, স্টক ও ওয়েবসাইট। রিপোর্ট, কর্মী ও সেটিংস ছাড়া।',
                        'stock' => 'শুধু স্টক ব্যবস্থাপনা।',
                        'delivery' => 'শুধু নিজের নামে দেওয়া ডেলিভারি।',
                    ] as $role => $access)
                        <div class="comm-role-{{ $role }}">
                            <dt>{{ \App\Models\User::ROLES[$role] }}</dt>
                            <dd>{{ $access }}</dd>
                        </div>
                    @endforeach
                </dl>
            </aside>
        </div>

        <x-catalog-savebar :cancel="route('admin.staff.index')" />
    </form>
</x-layouts.admin>
