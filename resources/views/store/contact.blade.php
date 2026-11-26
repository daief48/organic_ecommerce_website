<x-layouts.store title="যোগাযোগ">
    <div class="container-page py-10 sm:py-14">
        <div class="text-center">
            <p class="eyebrow">যোগাযোগ</p>
            <h1 class="mt-2 font-display text-3xl leading-snug text-leaf-900 sm:text-4xl">আমাদের লিখুন</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-ink/60">পণ্য, অর্ডার বা ডেলিভারি নিয়ে যেকোনো প্রশ্নে বার্তা পাঠান।</p>
        </div>

        <div class="mx-auto mt-9 grid max-w-5xl grid-cols-1 items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
            <aside class="relative overflow-hidden rounded-3xl bg-leaf-900 p-6 text-leaf-100 shadow-lift">
                <span class="absolute -bottom-4 -right-3 text-8xl opacity-20" aria-hidden="true">🍯</span>
                <h2 class="font-display text-xl text-white">সরাসরি যোগাযোগ</h2>
                <ul class="mt-5 space-y-5 text-sm">
                    @foreach ([['phone', 'ফোন', setting('phone', '০১৭০০-০০০০০০')], ['mail', 'ইমেইল', setting('email', 'hello@imayra.test')], ['pin', 'ঠিকানা', setting('address', 'ঢাকা, বাংলাদেশ')]] as [$icon, $label, $value])
                        <li class="flex gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-white/10 text-sun-300"><x-icon :name="$icon" /></span>
                            <span class="min-w-0"><span class="block text-xs text-leaf-200/70">{{ $label }}</span><span class="break-words font-semibold text-white">{{ $value }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </aside>

            <form method="POST" action="{{ route('contact.send') }}" class="card card-body space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="name" label="আপনার নাম" :value="auth()->user()?->name" required maxlength="100" />
                    <x-field name="phone" label="মোবাইল নম্বর" type="tel" :value="auth()->user()?->phone" required maxlength="20" />
                </div>
                <x-field name="email" label="ইমেইল (ঐচ্ছিক)" type="email" :value="auth()->user()?->email" maxlength="150" />
                <x-field name="message" label="বার্তা" type="textarea" rows="6" required maxlength="2000" />
                <button class="btn btn-primary btn-lg w-full sm:w-auto"><x-icon name="message" class="size-5" /> বার্তা পাঠান</button>
            </form>
        </div>
    </div>
</x-layouts.store>
