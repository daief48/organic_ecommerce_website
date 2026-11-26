<x-layouts.admin :title="$staff->exists ? 'কর্মী সম্পাদনা' : 'নতুন কর্মী'">
    <x-slot:actions><a href="{{ route('admin.staff.index') }}" class="btn btn-outline btn-sm">← কর্মী তালিকা</a></x-slot:actions>

    <form method="POST" action="{{ $staff->exists ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" class="card card-body max-w-3xl">
        @csrf
        @if ($staff->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="name" label="নাম" :value="$staff->name" required />
            <x-field name="phone" label="মোবাইল নম্বর" :value="$staff->phone" required inputmode="tel" placeholder="01XXXXXXXXX" />
            <x-field name="email" type="email" label="ইমেইল" :value="$staff->email" />
            <x-field name="role" type="select" label="ভূমিকা" :value="$staff->role" :options="\Illuminate\Support\Arr::except(\App\Models\User::ROLES, 'customer')" required />
            @if ($staff->exists)
                <x-field name="password" type="password" label="নতুন পাসওয়ার্ড" autocomplete="new-password" hint="পরিবর্তন না করলে খালি রাখুন।" />
            @else
                <x-field name="password" type="password" label="পাসওয়ার্ড" autocomplete="new-password" hint="কমপক্ষে ৮ অক্ষর।" required />
            @endif
            <x-field name="address" label="ঠিকানা" :value="$staff->address" />
        </div>
        <label class="mt-4 flex items-center gap-2 text-sm font-semibold">
            <input type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('_token') ? old('is_active') : $staff->is_active)>
            সক্রিয় অ্যাকাউন্ট (লগইন করতে পারবেন)
        </label>
        <div class="mt-6"><button class="btn btn-primary">সংরক্ষণ করুন</button></div>
    </form>
</x-layouts.admin>
