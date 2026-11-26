<x-layouts.store title="কার্ট">
    <div class="container-page py-8 sm:py-12">
        <p class="eyebrow">আপনার ঝুড়ি</p>
        <h1 class="section-title mt-1">শপিং কার্ট</h1>

        @if ($items->isEmpty())
            <div class="card card-body mt-8 py-16 text-center">
                <p class="text-6xl animate-float" aria-hidden="true">🍯</p>
                <p class="mt-4 text-lg font-semibold text-leaf-900">আপনার কার্ট খালি</p>
                <p class="mt-1 text-sm text-ink/60">খাঁটি মধু আর প্রাকৃতিক খাবার বেছে নিন।</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg mt-6">পণ্য দেখুন <x-icon name="arrow" class="size-4" /></a>
            </div>
        @else
            @php
                $subtotal = $cart->subtotal();
                $coupon = $cart->coupon();
                $discount = $cart->discount();
                $freeAbove = (float) setting('free_delivery_above', '0');
                $hasUnavailable = $items->contains(fn ($item) => ! $item->available);
            @endphp
            <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
                <ul class="space-y-4">
                    @foreach ($items as $item)
                        <li class="card flex gap-4 p-4">
                            <a href="{{ route('products.show', $item->product) }}" class="shrink-0">
                                <x-product-art :product="$item->product" class="size-20 sm:size-24" emojiClass="text-4xl" />
                            </a>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h2 class="text-base leading-snug"><a href="{{ route('products.show', $item->product) }}" class="hover:text-leaf-600">{{ $item->product->name }}</a></h2>
                                        <p class="text-xs text-ink/50">{{ $item->variant->label }} · {{ money($item->price) }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('cart.remove', $item->variant->id) }}">
                                        @csrf @method('DELETE')
                                        <button class="grid size-9 place-items-center rounded-full text-clay-600 transition hover:bg-clay-100" aria-label="{{ $item->product->name }} সরান"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>

                                @unless ($item->available)
                                    <p class="error">
                                        @if ($item->variant->stock > 0 && $item->variant->is_active && $item->product->isOrderable())
                                            মজুতে আছে মাত্র {{ bn($item->variant->stock) }}টি — পরিমাণ কমান।
                                        @else
                                            পণ্যটি এখন পাওয়া যাচ্ছে না — কার্ট থেকে সরান।
                                        @endif
                                    </p>
                                @endunless

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <div class="inline-flex items-center rounded-full border border-leaf-200 bg-white">
                                        <form method="POST" action="{{ route('cart.update', $item->variant->id) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ $item->quantity - 1 }}">
                                            <button class="grid size-9 place-items-center rounded-full hover:bg-leaf-100 disabled:opacity-30" aria-label="পরিমাণ কমান" @disabled($item->quantity <= 1)><x-icon name="minus" class="size-4" /></button>
                                        </form>
                                        <span class="w-10 text-center text-sm font-bold">{{ bn($item->quantity) }}</span>
                                        <form method="POST" action="{{ route('cart.update', $item->variant->id) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ $item->quantity + 1 }}">
                                            <button class="grid size-9 place-items-center rounded-full hover:bg-leaf-100 disabled:opacity-30" aria-label="পরিমাণ বাড়ান" @disabled($item->quantity >= min($item->variant->stock, \App\Services\Cart::MAX_QTY))><x-icon name="plus" class="size-4" /></button>
                                        </form>
                                    </div>
                                    @if (! $item->available && $item->variant->stock > 0 && $item->quantity > $item->variant->stock)
                                        <form method="POST" action="{{ route('cart.update', $item->variant->id) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="quantity" value="{{ min($item->variant->stock, \App\Services\Cart::MAX_QTY) }}">
                                            <button class="btn btn-outline btn-sm">{{ bn($item->variant->stock) }}টি রাখুন</button>
                                        </form>
                                    @endif
                                    <p class="text-lg font-bold text-leaf-700">{{ money($item->line_total) }}</p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <aside class="card card-body lg:sticky lg:top-24">
                    <h2 class="font-display text-xl text-leaf-900">অর্ডার সারাংশ</h2>

                    <div class="mt-4">
                        @if (session('coupon'))
                            <div class="flex items-center justify-between gap-2 rounded-2xl border border-dashed border-leaf-300 bg-leaf-50 px-4 py-3">
                                <p class="flex items-center gap-2 text-sm font-semibold text-leaf-800"><x-icon name="tag" class="size-4" /> {{ session('coupon') }}</p>
                                <form method="POST" action="{{ route('cart.coupon.remove') }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-clay-600 hover:underline">সরান</button>
                                </form>
                            </div>
                            @unless ($coupon)
                                <p class="error">এই কার্টে কুপনটি এখন প্রযোজ্য নয়।</p>
                            @endunless
                        @else
                            <form method="POST" action="{{ route('cart.coupon') }}" class="flex gap-2">
                                @csrf
                                <input type="text" name="code" value="{{ old('code') }}" maxlength="40" required class="input uppercase" placeholder="কুপন কোড" aria-label="কুপন কোড">
                                <button class="btn btn-outline whitespace-nowrap">প্রয়োগ</button>
                            </form>
                            @error('code')<p class="error">{{ $message }}</p>@enderror
                        @endif
                    </div>

                    <dl class="mt-5 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-ink/60">পণ্যের মোট</dt><dd class="font-semibold">{{ money($subtotal) }}</dd></div>
                        @if ($discount > 0)
                            <div class="flex justify-between text-leaf-600"><dt>কুপন ছাড়</dt><dd class="font-semibold">− {{ money($discount) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-ink/60">ডেলিভারি চার্জ</dt><dd>{{ $freeAbove > 0 && $subtotal >= $freeAbove ? 'ফ্রি' : 'চেকআউটে হিসাব হবে' }}</dd></div>
                        <div class="flex justify-between border-t border-leaf-100 pt-3 text-lg font-bold text-leaf-900"><dt>মোট</dt><dd>{{ money($subtotal - $discount) }}</dd></div>
                    </dl>

                    @if ($freeAbove > 0)
                        <div class="mt-4 rounded-2xl bg-sun-100 p-3 text-xs font-semibold text-sun-600">
                            @if ($subtotal >= $freeAbove)
                                🎉 আপনি ফ্রি ডেলিভারি পাচ্ছেন!
                            @else
                                আর {{ money($freeAbove - $subtotal) }} এর পণ্য নিলে ডেলিভারি ফ্রি।
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white"><div class="h-full rounded-full bg-sun-400" style="width: {{ min(100, round($subtotal / $freeAbove * 100)) }}%"></div></div>
                            @endif
                        </div>
                    @endif

                    @if ($hasUnavailable)
                        <p class="error mt-4">চেকআউটের আগে চিহ্নিত পণ্যগুলো ঠিক করুন।</p>
                        <span class="btn btn-primary btn-lg mt-2 w-full opacity-50" aria-disabled="true">চেকআউট করুন</span>
                    @else
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-lg mt-5 w-full">চেকআউট করুন <x-icon name="arrow" class="size-4" /></a>
                    @endif
                    <a href="{{ route('products.index') }}" class="mt-3 block text-center text-sm font-semibold text-leaf-600 hover:underline">আরও কেনাকাটা করুন</a>
                </aside>
            </div>
        @endif
    </div>
</x-layouts.store>
