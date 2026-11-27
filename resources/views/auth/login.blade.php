<x-layouts.store title="লগইন">
    <x-auth-card eyebrow="স্বাগতম" title="লগইন করুন" subtitle="আপনার অ্যাকাউন্টে ঢুকতে তথ্য দিন।">
        <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-5"
              x-data="{ show: false, caps: false, sending: false }" @submit="sending = true" @pageshow.window="sending = false">
            @csrf
            <div>
                <label for="login" class="label">মোবাইল নম্বর বা ইমেইল <span class="text-clay-500">*</span></label>
                <div class="auth-field">
                    <x-icon name="user" class="size-5" />
                    <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" maxlength="150" placeholder="01XXXXXXXXX" @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
                </div>
                @error('login')<p id="login-error" class="mt-2 rounded-2xl bg-clay-100 px-4 py-2.5 text-xs font-semibold text-clay-600" role="alert">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password" class="label">পাসওয়ার্ড <span class="text-clay-500">*</span></label>
                <div class="auth-field">
                    <x-icon name="lock" class="size-5" />
                    <input id="password" type="password" :type="show ? 'text' : 'password'" name="password" required autocomplete="current-password" placeholder="••••••••"
                           @keydown="caps = $event.getModifierState && $event.getModifierState('CapsLock')">
                    <button type="button" class="auth-eye" @click="show = ! show" :aria-pressed="show" aria-label="পাসওয়ার্ড দেখান বা লুকান">
                        <x-icon name="eye" class="size-5" x-show="! show" />
                        <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
                    </button>
                </div>
                <p class="mt-1.5 text-xs font-semibold text-sun-600" x-show="caps" x-cloak>Caps Lock চালু আছে।</p>
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>

            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium"><input type="checkbox" name="remember" value="1" class="checkbox" @checked(old('remember'))> আমাকে মনে রাখুন</label>

            <button class="btn btn-primary btn-lg w-full" :disabled="sending">
                <span x-text="sending ? 'একটু অপেক্ষা করুন...' : 'লগইন'">লগইন</span> <x-icon name="arrow" class="size-4" />
            </button>
        </form>

        <div class="mt-7 flex items-center gap-3 text-xs font-semibold text-ink/40">
            <span class="h-px flex-1 bg-leaf-100"></span> অ্যাকাউন্ট নেই? <span class="h-px flex-1 bg-leaf-100"></span>
        </div>
        <a href="{{ route('register') }}" class="btn btn-outline btn-lg mt-4 w-full"><x-icon name="plus" class="size-4" /> নতুন অ্যাকাউন্ট খুলুন</a>
        <p class="mt-5 text-center text-xs text-ink/55">অ্যাকাউন্ট ছাড়াও অর্ডার করা যায় · <a href="{{ route('track.index') }}" class="font-semibold text-leaf-600 underline">অর্ডার ট্র্যাক করুন</a></p>
    </x-auth-card>
</x-layouts.store>
