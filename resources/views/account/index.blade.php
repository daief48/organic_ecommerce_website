<x-layouts.store title="আমার অ্যাকাউন্ট">
    {{-- Greeting --}}
    <section class="hero-forest relative overflow-hidden text-white">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-leaves :count="7" />
        <div class="bee-wander pointer-events-none absolute right-[30%] top-[16%] hidden lg:block" aria-hidden="true"><x-bee class="size-9" /></div>
        <div class="rise container-page relative flex flex-col items-center gap-4 pb-20 pt-9 text-center md:flex-row md:text-left">
            <span class="account-avatar hexagon grid h-20 w-[4.5rem] shrink-0 place-items-center bg-gradient-to-br from-sun-300 to-sun-400 font-display text-3xl text-leaf-900" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
            <div class="min-w-0 max-w-full flex-1">
                <p class="eyebrow !text-sun-300">আমার অ্যাকাউন্ট</p>
                <h1 class="mt-2 break-words font-display text-2xl leading-snug sm:text-4xl sm:leading-snug">{{ $user->name }}</h1>
                <p class="text-sm text-leaf-100/75">{{ $user->phone }}</p>
            </div>
            <div class="flex flex-wrap justify-center gap-2">
                <a href="{{ route('wishlist.index') }}" class="btn btn-accent"><x-icon name="heart" class="size-4" /> পছন্দের তালিকা</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn glass text-white hover:!bg-clay-600"><x-icon name="logout" class="size-4" /> লগ আউট</button>
                </form>
            </div>
        </div>
    </section>

    <div class="container-page relative z-10 -mt-10">
        {{-- Order counts --}}
        <dl class="grid grid-cols-3 gap-2 sm:gap-4">
            @foreach ([
                ['bag', 'মোট অর্ডার', $orders->total(), 'bg-leaf-100 text-leaf-700'],
                ['truck', 'চলমান', $activeCount, 'bg-sun-100 text-sun-600'],
                ['check', 'সম্পন্ন', $completedCount, 'bg-leaf-700 text-white'],
            ] as [$icon, $label, $count, $tone])
                <div class="flex min-w-0 flex-col items-center gap-1 rounded-3xl bg-white px-2 py-4 text-center shadow-lift sm:flex-row sm:gap-4 sm:px-6 sm:text-left">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl {{ $tone }}"><x-icon :name="$icon" /></span>
                    <div class="flex min-w-0 flex-col-reverse">
                        <dt class="text-xs font-semibold text-ink/55 sm:text-sm">{{ $label }}</dt>
                        <dd class="font-display text-2xl leading-snug text-leaf-900">{{ bn($count) }}</dd>
                    </div>
                </div>
            @endforeach
        </dl>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <section class="card card-body min-w-0">
                <h2 class="account-heading">আমার অর্ডার</h2>
                @if ($orders->isEmpty())
                    <div class="py-12 text-center">
                        <img src="{{ asset('images/hero/honey-jar.jpg') }}" alt="" class="animate-float mx-auto size-28 rounded-full border-4 border-white object-cover shadow-lift">
                        <p class="mt-5 font-semibold text-leaf-900">এখনো কোনো অর্ডার নেই।</p>
                        <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg mt-5">কেনাকাটা শুরু করুন <x-icon name="arrow" class="size-4" /></a>
                    </div>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($orders as $order)
                            <li>
                                <a href="{{ route('account.orders.show', $order) }}" class="account-order group">
                                    <x-account-status-icon :status="$order->status" class="size-12" />
                                    <div class="min-w-0 flex-1">
                                        <p class="break-all font-mono text-sm font-bold text-leaf-900">{{ $order->order_number }}</p>
                                        <p class="text-xs text-ink/55">{{ bn_date($order->created_at) }} · {{ bn($order->items_count) }}টি পণ্য</p>
                                    </div>
                                    <div class="account-order-end">
                                        <x-status-badge :status="$order->status" />
                                        <span class="font-display text-lg text-leaf-700">{{ money($order->total) }}</span>
                                    </div>
                                    <x-icon name="arrow" class="hidden size-4 text-leaf-500 transition group-hover:translate-x-1 sm:block" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    {{ $orders->links() }}
                @endif
            </section>

            <div class="min-w-0 space-y-6">
                <form method="POST" action="{{ route('account.profile') }}" class="card card-body space-y-4">
                    @csrf @method('PUT')
                    <h2 class="account-heading"><span class="account-heading-icon"><x-icon name="user" class="size-4" /></span> প্রোফাইল</h2>
                    <x-field name="name" label="নাম" :value="$user->name" required maxlength="100" />
                    <x-field name="phone" label="মোবাইল নম্বর" type="tel" :value="$user->phone" required maxlength="20" />
                    <x-field name="email" label="ইমেইল" type="email" :value="$user->email" maxlength="150" />
                    <x-field name="address" label="ঠিকানা" type="textarea" :value="$user->address" maxlength="500" />
                    <button class="btn btn-primary btn-lg w-full"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
                </form>

                <form method="POST" action="{{ route('account.password') }}" class="card card-body space-y-4">
                    @csrf @method('PUT')
                    <h2 class="account-heading"><span class="account-heading-icon"><x-icon name="shield" class="size-4" /></span> পাসওয়ার্ড পরিবর্তন</h2>
                    <x-field name="current_password" label="বর্তমান পাসওয়ার্ড" type="password" required autocomplete="current-password" />
                    <x-field name="password" label="নতুন পাসওয়ার্ড" type="password" required minlength="8" autocomplete="new-password" />
                    <x-field name="password_confirmation" label="নতুন পাসওয়ার্ড আবার লিখুন" type="password" required minlength="8" autocomplete="new-password" />
                    <button class="btn btn-outline w-full">পাসওয়ার্ড বদলান</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.store>
