<x-layouts.store title="নতুন অ্যাকাউন্ট">
    <x-auth-card eyebrow="যোগ দিন" title="নতুন অ্যাকাউন্ট খুলুন">
        <form method="POST" action="{{ route('register.store') }}" class="mt-7 space-y-4">
            @csrf
            <x-field name="name" label="আপনার নাম" required maxlength="100" autocomplete="name" />
            <x-field name="phone" label="মোবাইল নম্বর" type="tel" placeholder="01XXXXXXXXX" required maxlength="20" autocomplete="tel" />
            <x-field name="email" label="ইমেইল (ঐচ্ছিক)" type="email" maxlength="150" autocomplete="email" />
            <x-field name="address" label="ঠিকানা (ঐচ্ছিক)" type="textarea" maxlength="500" autocomplete="street-address" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="password" label="পাসওয়ার্ড" type="password" required minlength="8" autocomplete="new-password" hint="কমপক্ষে ৮ অক্ষর" />
                <x-field name="password_confirmation" label="পাসওয়ার্ড আবার লিখুন" type="password" required minlength="8" autocomplete="new-password" />
            </div>
            <button class="btn btn-primary btn-lg w-full">অ্যাকাউন্ট তৈরি করুন</button>
        </form>
        <p class="mt-6 border-t border-dashed border-leaf-200 pt-5 text-center text-sm text-ink/60">আগে থেকেই অ্যাকাউন্ট আছে? <a href="{{ route('login') }}" class="font-semibold text-leaf-600 underline">লগইন করুন</a></p>
    </x-auth-card>
</x-layouts.store>
