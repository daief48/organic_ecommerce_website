<x-layouts.store title="আমার অ্যাকাউন্ট">
    <div class="container-page py-8 sm:py-12">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow">আমার অ্যাকাউন্ট</p>
                <h1 class="section-title mt-1">{{ $user->name }}</h1>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('wishlist.index') }}" class="btn btn-outline btn-sm"><x-icon name="heart" class="size-4" /> পছন্দের তালিকা</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-danger btn-sm"><x-icon name="logout" class="size-4" /> লগ আউট</button>
                </form>
            </div>
        </div>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1fr_24rem]">
            <section class="card card-body min-w-0">
                <h2 class="font-display text-xl text-leaf-900">আমার অর্ডার</h2>
                @if ($orders->isEmpty())
                    <div class="py-10 text-center">
                        <p class="text-sm text-ink/60">এখনো কোনো অর্ডার নেই।</p>
                        <a href="{{ route('products.index') }}" class="btn btn-primary mt-4">কেনাকাটা শুরু করুন</a>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-leaf-100">
                        @foreach ($orders as $order)
                            <li>
                                <a href="{{ route('account.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl px-2 py-4 transition hover:bg-leaf-50">
                                    <div>
                                        <p class="font-mono text-sm font-bold text-leaf-900">{{ $order->order_number }}</p>
                                        <p class="text-xs text-ink/50">{{ bn_date($order->created_at) }} · {{ bn($order->items_count) }}টি পণ্য</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <x-status-badge :status="$order->status" />
                                        <span class="font-bold text-leaf-700">{{ money($order->total) }}</span>
                                        <x-icon name="arrow" class="size-4 text-leaf-500" />
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    {{ $orders->links() }}
                @endif
            </section>

            <div class="space-y-6">
                <form method="POST" action="{{ route('account.profile') }}" class="card card-body space-y-4">
                    @csrf @method('PUT')
                    <h2 class="font-display text-xl text-leaf-900">প্রোফাইল</h2>
                    <x-field name="name" label="নাম" :value="$user->name" required maxlength="100" />
                    <x-field name="phone" label="মোবাইল নম্বর" type="tel" :value="$user->phone" required maxlength="20" />
                    <x-field name="email" label="ইমেইল" type="email" :value="$user->email" maxlength="150" />
                    <x-field name="address" label="ঠিকানা" type="textarea" :value="$user->address" maxlength="500" />
                    <button class="btn btn-primary w-full">সংরক্ষণ করুন</button>
                </form>

                <form method="POST" action="{{ route('account.password') }}" class="card card-body space-y-4">
                    @csrf @method('PUT')
                    <h2 class="font-display text-xl text-leaf-900">পাসওয়ার্ড পরিবর্তন</h2>
                    <x-field name="current_password" label="বর্তমান পাসওয়ার্ড" type="password" required autocomplete="current-password" />
                    <x-field name="password" label="নতুন পাসওয়ার্ড" type="password" required minlength="8" autocomplete="new-password" />
                    <x-field name="password_confirmation" label="নতুন পাসওয়ার্ড আবার লিখুন" type="password" required minlength="8" autocomplete="new-password" />
                    <button class="btn btn-outline w-full">পাসওয়ার্ড বদলান</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.store>
