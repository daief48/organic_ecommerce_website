<x-layouts.store title="নতুন অ্যাকাউন্ট">
    <x-auth-card eyebrow="যোগ দিন" title="নতুন অ্যাকাউন্ট খুলুন">
        <form method="POST" action="{{ route('register.store') }}" class="mt-5 space-y-4"
              x-data="{ show: false, sending: false }" @submit="sending = true" @pageshow.window="sending = false">
            @csrf
            <x-auth-input name="name" label="আপনার নাম" icon="user" required maxlength="100" autocomplete="name" />
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth-input name="phone" label="মোবাইল নম্বর" icon="phone" type="tel" placeholder="01XXXXXXXXX" required maxlength="20" autocomplete="tel" />
                <x-auth-input name="email" label="ইমেইল (ঐচ্ছিক)" icon="mail" type="email" maxlength="150" autocomplete="email" />
            </div>
            <x-auth-input name="address" label="ঠিকানা (ঐচ্ছিক)" icon="truck" type="textarea" maxlength="500" autocomplete="street-address" />
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth-input name="password" label="পাসওয়ার্ড" icon="lock" type="password" required minlength="8" autocomplete="new-password" hint="কমপক্ষে ৮ অক্ষর" />
                <x-auth-input name="password_confirmation" label="পাসওয়ার্ড আবার লিখুন" icon="lock" type="password" required minlength="8" autocomplete="new-password" />
            </div>
            <button class="btn btn-primary btn-lg w-full" :disabled="sending">
                <span x-text="sending ? 'একটু অপেক্ষা করুন...' : 'অ্যাকাউন্ট তৈরি করুন'">অ্যাকাউন্ট তৈরি করুন</span> <x-icon name="arrow" class="size-4" />
            </button>
        </form>
        <p class="mt-5 border-t border-dashed border-leaf-200 pt-4 text-center text-sm text-ink/60">আগে থেকেই অ্যাকাউন্ট আছে? <a href="{{ route('login') }}" class="font-semibold text-leaf-600 underline">লগইন করুন</a></p>
    </x-auth-card>
</x-layouts.store>
