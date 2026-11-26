<x-layouts.store title="লগইন">
    <x-auth-card eyebrow="স্বাগতম" title="লগইন করুন">
        <form method="POST" action="{{ route('login.attempt') }}" class="mt-7 space-y-4">
            @csrf
            <x-field name="login" label="মোবাইল নম্বর বা ইমেইল" required autofocus autocomplete="username" maxlength="150" />
            <x-field name="password" label="পাসওয়ার্ড" type="password" required autocomplete="current-password" />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="checkbox" @checked(old('remember'))> আমাকে মনে রাখুন</label>
            <button class="btn btn-primary btn-lg w-full">লগইন</button>
        </form>
        <p class="mt-5 text-center text-sm text-ink/60">অ্যাকাউন্ট নেই? <a href="{{ route('register') }}" class="font-semibold text-leaf-600 underline">নতুন অ্যাকাউন্ট খুলুন</a></p>
    </x-auth-card>
</x-layouts.store>
