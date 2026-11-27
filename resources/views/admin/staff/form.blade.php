<x-layouts.admin :title="$staff->exists ? 'কর্মী সম্পাদনা' : 'নতুন কর্মী'">
    <x-slot:actions><a href="{{ route('admin.staff.index') }}" class="btn btn-outline btn-sm">← কর্মী তালিকা</a></x-slot:actions>

    <form method="POST" action="{{ $staff->exists ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" class="mx-auto max-w-3xl space-y-5">
        @csrf
        @if ($staff->exists) @method('PUT') @endif

        <section class="card card-body">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="user" /></span>
                <h2 class="font-bold text-leaf-900">ব্যক্তিগত তথ্য</h2>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-field name="name" label="নাম" :value="$staff->name" required />
                <x-field name="phone" label="মোবাইল নম্বর" :value="$staff->phone" required inputmode="tel" placeholder="01XXXXXXXXX" />
                <x-field name="email" type="email" label="ইমেইল" :value="$staff->email" />
                <x-field name="address" label="ঠিকানা" :value="$staff->address" />
            </div>
        </section>

        <section class="card card-body">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="shield" /></span>
                <h2 class="font-bold text-leaf-900">ভূমিকা ও লগইন</h2>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-field name="role" type="select" label="ভূমিকা" :value="$staff->role" :options="\Illuminate\Support\Arr::except(\App\Models\User::ROLES, 'customer')" required />
                @if ($staff->exists)
                    <x-field name="password" type="password" label="নতুন পাসওয়ার্ড" autocomplete="new-password" hint="পরিবর্তন না করলে খালি রাখুন।" />
                @else
                    <x-field name="password" type="password" label="পাসওয়ার্ড" autocomplete="new-password" hint="কমপক্ষে ৮ অক্ষর।" required />
                @endif
            </div>
            <label class="ops-toggle mt-5">
                <span>সক্রিয় অ্যাকাউন্ট (লগইন করতে পারবেন)</span>
                <input type="checkbox" name="is_active" value="1" class="ops-switch" @checked(old('_token') ? old('is_active') : $staff->is_active)>
            </label>
        </section>

        <div class="ops-savebar">
            <a href="{{ route('admin.staff.index') }}" class="btn btn-outline">বাতিল</a>
            <button class="btn btn-primary"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
        </div>
    </form>
</x-layouts.admin>
