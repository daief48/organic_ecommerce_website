<x-layouts.store title="কার্ট">
    <x-shop-header title="শপিং কার্ট" eyebrow="আপনার ঝুড়ি" :current="1" />
    <div class="container-page pb-8">

        @if ($items->isEmpty())
            <div class="card card-body mt-8 py-16 text-center">
                <img src="{{ asset('images/hero/honey-jar.jpg') }}" alt="" class="animate-float mx-auto size-36 rounded-full border-4 border-white object-cover shadow-lift">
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
            @if ($freeAbove > 0)
                @php $progress = $subtotal >= $freeAbove ? 100 : min(99, floor($subtotal / $freeAbove * 100)); @endphp
                <div class="mt-6 rounded-3xl border border-sun-300 bg-gradient-to-r from-sun-100 to-white p-5 shadow-soft">
                    <p class="text-center text-sm font-bold text-sun-600">
                        @if ($progress >= 100)
                            🎉 আপনি ফ্রি ডেলিভারি পাচ্ছেন!
                        @else
                            আর {{ money($freeAbove - $subtotal) }} এর পণ্য নিলে ডেলিভারি ফ্রি।
                        @endif
                    </p>
                    <div class="relative mx-4 mt-6 h-2.5 rounded-full bg-white shadow-inner">
                        <div class="grow-x h-full rounded-full bg-gradient-to-r from-leaf-500 to-sun-400" style="width: {{ $progress }}%"></div>
                        <span class="absolute -top-4 grid size-10 -translate-x-1/2 place-items-center rounded-full bg-leaf-700 text-white shadow-lift" style="left: {{ $progress }}%" aria-hidden="true"><x-icon name="truck" class="size-5" /></span>
                    </div>
                </div>
            @endif

            <div class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_23rem]">
                <ul class="space-y-4">
                    @foreach ($items as $item)
                        <li class="card product-card group relative flex gap-4 overflow-hidden p-3 hover:shadow-lift sm:p-4 {{ $item->available ? '' : '!border-clay-500' }}">
                            <a href="{{ route('products.show', $item->product) }}" class="shrink-0">
                                <x-product-art :product="$item->product" class="size-24 sm:size-32" emojiClass="text-4xl" />
                            </a>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h2 class="text-base leading-snug sm:text-lg"><a href="{{ route('products.show', $item->product) }}" class="hover:text-leaf-600">{{ $item->product->name }}</a></h2>
                                        <p class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-ink/55"><span class="rounded-full bg-leaf-50 px-2.5 py-0.5 font-semibold text-leaf-700">{{ $item->variant->label }}</span> {{ money($item->price) }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('cart.remove', $item->variant->id) }}">
                                        @csrf @method('DELETE')
                                        <button class="grid size-9 place-items-center rounded-full text-clay-600 transition hover:bg-clay-100" aria-label="{{ $item->product->name }} সরান"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>

                                @unless ($item->available)
                                    <p class="error">
                                        @if ($item->variant->stock > 0 && \App\Services\Cart::orderable($item->variant))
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
                                    <p class="font-display text-xl text-leaf-700 sm:text-2xl">{{ money($item->line_total) }}</p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{-- phones: total and button stay in reach while scrolling the list --}}
                @unless ($hasUnavailable)
                    <div class="sticky bottom-3 z-50 flex items-center gap-3 rounded-full bg-white p-2 pl-5 shadow-lift ring-1 ring-leaf-100 lg:hidden">
                        <p class="flex-1 leading-tight"><span class="block text-[11px] text-ink/50">মোট</span><span class="font-display text-lg text-leaf-800">{{ money($subtotal - $discount) }}</span></p>
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary">চেকআউট <x-icon name="arrow" class="size-4" /></a>
                    </div>
                @endunless

                <aside class="card overflow-hidden lg:sticky lg:top-24">
                    <div class="hero-forest flex items-center gap-3 px-6 py-4 text-white">
                        <x-icon name="bag" class="size-5 text-sun-300" />
                        <h2 class="flex-1 font-display text-xl">অর্ডার সারাংশ</h2>
                        <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold">{{ bn($items->sum('quantity')) }}টি</span>
                    </div>
                    <div class="card-body">
                    <div>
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
                        <div class="-mx-2 mt-3 flex items-center justify-between rounded-2xl bg-leaf-50 px-4 py-3 font-bold text-leaf-900"><dt>মোট</dt><dd class="font-display text-2xl">{{ money($subtotal - $discount) }}</dd></div>
                    </dl>

                    @if ($hasUnavailable)
                        <p class="error mt-4">চেকআউটের আগে চিহ্নিত পণ্যগুলো ঠিক করুন।</p>
                        <span class="btn btn-primary btn-lg mt-2 w-full opacity-50" aria-disabled="true">চেকআউট করুন</span>
                    @else
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-lg mt-5 w-full">চেকআউট করুন <x-icon name="arrow" class="size-4" /></a>
                    @endif
                    <a href="{{ route('products.index') }}" class="mt-3 block text-center text-sm font-semibold text-leaf-600 hover:underline">আরও কেনাকাটা করুন</a>
                    <ul class="mt-5 grid grid-cols-3 gap-2 border-t border-dashed border-leaf-200 pt-4 text-center text-[11px] font-semibold text-ink/55">
                        @foreach ([['box', 'যত্নে প্যাকিং'], ['truck', 'হোম ডেলিভারি'], ['shield', 'ক্যাশ অন ডেলিভারি']] as [$icon, $text])
                            <li class="flex flex-col items-center gap-1"><x-icon :name="$icon" class="size-5 text-leaf-600" />{{ $text }}</li>
                        @endforeach
                    </ul>
                    </div>
                </aside>

            </div>
        @endif
    </div>
</x-layouts.store>
