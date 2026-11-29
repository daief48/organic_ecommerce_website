<x-layouts.store title="চেকআউট">
    @php
        $subtotal = $cart->subtotal();
        $discount = $cart->discount();
        $fees = $zones->mapWithKeys(fn ($zone) => [$zone->id => $cart->deliveryFee((float) $zone->fee)]);
        $selectedZone = (int) old('delivery_zone_id', $zones->first()?->id);
        // the chosen zone may have been switched off since the form was sent
        $selectedZone = $zones->contains('id', $selectedZone) ? $selectedZone : (int) $zones->first()?->id;
        $method = old('payment_method', 'cod');
        $method = isset($methods[$method]) ? $method : 'cod';

        // advance for cash on delivery: see RiskService::advanceAmount (the zone fee applies even when delivery is free)
        $wallets = array_diff_key($methods, ['cod' => 1]);
        $zoneFees = $zones->mapWithKeys(fn ($zone) => [$zone->id => app(\App\Services\RiskService::class)->advanceAmount((float) $zone->fee, PHP_INT_MAX)]);
        $total = $subtotal - $discount + ($fees[$selectedZone] ?? 0);
        $askedAdvance = session('advance_required') !== null ? (float) session('advance_required') : null;
        $advanceForced = $askedAdvance !== null || session()->hasOldInput('advance_method') || session()->hasOldInput('advance_transaction_id');
        $advanceAmount = $askedAdvance ?? min($zoneFees[$selectedZone] ?? 0, $total);
        $showAdvance = $method === 'cod' && $wallets && $advanceAmount > 0
            && ($advanceForced || ($advanceThreshold > 0 && $total > $advanceThreshold));
        $advanceMethod = old('advance_method', count($wallets) === 1 ? array_key_first($wallets) : null);
    @endphp
    <x-shop-header title="চেকআউট" eyebrow="শেষ ধাপ" :current="2" />
    <div class="container-page pb-8 pt-6"
         x-data="{
             zone: @js($selectedZone),
             method: @js($method),
             fees: @js($fees),
             base: @js($subtotal - $discount),
             taka(amount) {
                 const text = amount.toLocaleString('en-US', { minimumFractionDigits: Number.isInteger(amount) ? 0 : 2, maximumFractionDigits: 2 });
                 return '৳ ' + text.replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
             },
             get fee() { return Number(this.fees[this.zone] ?? 0); },
             get total() { return this.base + this.fee; },
             canAdvance: @js((bool) $wallets),
             zoneFees: @js($zoneFees),
             threshold: @js((float) $advanceThreshold),
             forced: @js($advanceForced),
             asked: @js($askedAdvance),
             askedZone: @js($selectedZone),
             get advanceAmount() {
                 if (this.asked !== null && this.zone === this.askedZone) return this.asked;
                 return Math.min(Number(this.zoneFees[this.zone] ?? 0), this.total);
             },
             get advance() {
                 return this.method === 'cod' && this.canAdvance && this.advanceAmount > 0
                     && (this.forced || (this.threshold > 0 && this.total > this.threshold));
             },
             get rest() { return Math.round((this.total - this.advanceAmount) * 100) / 100; },
         }">
        @guest
            <p class="rounded-2xl border border-leaf-200 bg-white px-5 py-3 text-center text-sm text-ink/70 shadow-soft">অ্যাকাউন্ট ছাড়াই অর্ডার করতে পারবেন। অর্ডারের ইতিহাস রাখতে চাইলে <a href="{{ route('login') }}" class="font-semibold text-leaf-600 underline">লগইন করুন</a>।</p>
        @endguest

        @if ($errors->any())
            <div class="mt-4 rounded-2xl bg-clay-100 px-5 py-3 text-sm font-semibold text-clay-600" role="alert">
                ফর্মের চিহ্নিত তথ্যগুলো ঠিক করুন।
                {{-- the advance box is far down the page on a phone --}}
                @if ($showAdvance && $errors->hasAny(['advance_method', 'advance_transaction_id']))
                    <a href="#advance-box" class="ml-1 underline">অগ্রিম পেমেন্টের ঘরে যান</a>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_24rem]"
              x-data="{ sending: false }" @submit="sending = true" @pageshow.window="sending = false">
            @csrf
            @foreach ($zones as $zone)
                <input type="hidden" name="quoted[{{ $zone->id }}]" value="{{ number_format($subtotal - $discount + $fees[$zone->id], 2, '.', '') }}">
            @endforeach
            <div class="space-y-6">
                {{-- phones: the total follows along while the form is filled in --}}
                <a href="#order-confirm" class="sticky top-[4.5rem] z-30 flex items-center justify-between rounded-full bg-leaf-800 px-5 py-2.5 text-sm font-semibold text-white shadow-lift sm:top-[5.5rem] lg:hidden">
                    <span>সর্বমোট <strong class="ml-1 font-display text-lg text-sun-300" x-text="taka(base + fee)">{{ money($subtotal - $discount + ($fees[$selectedZone] ?? 0)) }}</strong></span>
                    <span class="flex items-center gap-1 text-xs">সারাংশ <x-icon name="arrow" class="size-3.5 rotate-90" /></span>
                </a>
                <section class="card card-body space-y-4">
                    <div class="flex items-center gap-3"><span class="hexagon grid h-11 w-10 shrink-0 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 font-display text-lg text-white">১</span><h2 class="font-display text-xl text-leaf-900">ডেলিভারির তথ্য</h2></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field name="customer_name" label="আপনার নাম" :value="$user?->name" required maxlength="100" autocomplete="name" />
                        <x-field name="phone" label="মোবাইল নম্বর" type="tel" :value="$user?->phone" placeholder="01XXXXXXXXX" required maxlength="20" autocomplete="tel" />
                    </div>
                    <x-field name="email" label="ইমেইল (ঐচ্ছিক)" type="email" :value="$user?->email" autocomplete="email" hint="ইমেইল দিলে অর্ডারের আপডেট পাবেন।" />
                    <x-field name="address" label="পূর্ণ ঠিকানা" type="textarea" :value="$user?->address" placeholder="বাড়ি, রোড, এলাকা, থানা, জেলা" required maxlength="500" autocomplete="street-address" />
                </section>

                <section class="card card-body">
                    <div class="flex items-center gap-3"><span class="hexagon grid h-11 w-10 shrink-0 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 font-display text-lg text-white">২</span><h2 class="font-display text-xl text-leaf-900">ডেলিভারি এলাকা</h2></div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        @forelse ($zones as $zone)
                            <label class="choice">
                                <input type="radio" name="delivery_zone_id" value="{{ $zone->id }}" class="sr-only" x-model.number="zone" @checked($selectedZone === $zone->id) required>
                                <span class="choice-tick" aria-hidden="true"><x-icon name="check" class="size-3.5" /></span>
                                <span class="choice-icon"><x-icon name="pin" class="size-5" /></span>
                                <span class="mt-2 text-sm font-semibold leading-snug">{{ $zone->name }}</span>
                                <span class="mt-auto pt-1 font-display text-xl text-leaf-700">{{ $fees[$zone->id] > 0 ? money($fees[$zone->id]) : 'ফ্রি' }}</span>
                            </label>
                        @empty
                            <p class="error">এখন কোনো ডেলিভারি এলাকা চালু নেই। আমাদের সাথে যোগাযোগ করুন।</p>
                        @endforelse
                    </div>
                    @error('delivery_zone_id')<p class="error">{{ $message }}</p>@enderror
                </section>

                <section class="card card-body">
                    <div class="flex items-center gap-3"><span class="hexagon grid h-11 w-10 shrink-0 place-items-center bg-gradient-to-br from-leaf-500 to-leaf-800 font-display text-lg text-white">৩</span><h2 class="font-display text-xl text-leaf-900">পেমেন্ট পদ্ধতি</h2></div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        @foreach ($methods as $key => $label)
                            <label class="choice">
                                <input type="radio" name="payment_method" value="{{ $key }}" class="sr-only" x-model="method" @checked($method === $key)>
                                <span class="choice-tick" aria-hidden="true"><x-icon name="check" class="size-3.5" /></span>
                                <span class="choice-icon"><x-icon :name="$key === 'cod' ? 'truck' : 'phone'" class="size-5" /></span>
                                <span class="mt-2 text-sm font-semibold leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method')<p class="error">{{ $message }}</p>@enderror

                    <div x-show="method !== 'cod'" @if($method === 'cod') x-cloak @endif class="mt-4 space-y-4 rounded-2xl border border-dashed border-sun-400 bg-sun-100 p-5">
                        @foreach (array_diff_key($methods, ['cod' => 1]) as $key => $label)
                            <p x-show="method === '{{ $key }}'" class="text-sm leading-relaxed">
                                আমাদের <strong>{{ $label }}</strong> নম্বর <strong class="text-lg">{{ setting($key.'_number') }}</strong> এ সর্বমোট টাকা
                                (<strong x-text="taka(base + fee)"></strong>) পাঠান, তারপর নিচে ট্রানজ্যাকশন আইডি লিখুন। আমরা যাচাই করে অর্ডার নিশ্চিত করব।
                            </p>
                        @endforeach
                        <div>
                            <label for="transaction_id" class="label">ট্রানজ্যাকশন আইডি <span class="text-clay-500">*</span></label>
                            <input id="transaction_id" name="transaction_id" value="{{ old('transaction_id') }}" maxlength="60" class="input" :required="method !== 'cod'" :disabled="method === 'cod'" autocomplete="off">
                            @error('transaction_id')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- cash on delivery with a part payment first; its fields are disabled (not sent) while hidden --}}
                    @if ($wallets)
                        <div id="advance-box" x-show="advance" x-transition.opacity.duration.300ms @if(! $showAdvance) x-cloak @endif class="shop-advance">
                            <div class="shop-advance-head hero-forest">
                                <span class="shop-advance-seal" aria-hidden="true"><x-icon name="shield" class="size-6" /></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-display text-lg leading-snug">অগ্রিম পেমেন্ট</h3>
                                    <p class="text-xs leading-relaxed text-white/75">অর্ডারটি নিশ্চিত করতে অল্প কিছু টাকা আগে পাঠাতে হবে</p>
                                </div>
                            </div>

                            <div class="shop-advance-body">
                                <dl class="shop-advance-split">
                                    <div class="is-now">
                                        <dt>এখন পাঠাবেন</dt>
                                        <dd x-text="taka(advanceAmount)">{{ money($advanceAmount) }}</dd>
                                    </div>
                                    <span class="shop-advance-plus" aria-hidden="true"><x-icon name="plus" class="size-3.5" /></span>
                                    <div>
                                        <dt>পণ্য হাতে পেয়ে</dt>
                                        <dd x-text="taka(rest)">{{ money($total - $advanceAmount) }}</dd>
                                    </div>
                                </dl>

                                <div class="shop-advance-step">
                                    <span class="shop-advance-no" aria-hidden="true">১</span>
                                    <div class="min-w-0">
                                        <p class="shop-advance-title">এই নম্বরে <strong x-text="taka(advanceAmount)">{{ money($advanceAmount) }}</strong> পাঠান</p>
                                        <ul class="mt-2 space-y-2">
                                            @foreach ($wallets as $key => $label)
                                                <li class="shop-advance-number is-{{ $key }}" x-data="{ copied: false }">
                                                    <span class="shop-wallet-mark" aria-hidden="true">{{ mb_substr($label, 0, 1) }}</span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block text-xs text-ink/55">{{ $label }} নম্বর</span>
                                                        <strong class="block select-all break-all text-lg leading-tight text-leaf-900">{{ setting($key.'_number') }}</strong>
                                                    </span>
                                                    <button type="button" class="shop-copy" :class="copied && 'is-done'" x-show="!! navigator.clipboard" aria-label="{{ $label }} নম্বর কপি করুন"
                                                            @click="navigator.clipboard.writeText(@js(preg_replace('/[\s\-]+/', '', setting($key.'_number')))).then(() => { copied = true; setTimeout(() => copied = false, 1800) }).catch(() => {})">
                                                        <span x-text="copied ? 'কপি হয়েছে' : 'কপি'" aria-live="polite">কপি</span>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>

                                <fieldset class="shop-advance-step">
                                    <legend class="sr-only">কোন মাধ্যমে পাঠিয়েছেন?</legend>
                                    <span class="shop-advance-no" aria-hidden="true">২</span>
                                    <div class="min-w-0">
                                        <p class="shop-advance-title" aria-hidden="true">কোন মাধ্যমে পাঠিয়েছেন? <span class="text-clay-500">*</span></p>
                                        <div class="mt-2 grid grid-cols-2 gap-2">
                                            @foreach ($wallets as $key => $label)
                                                <label class="shop-wallet is-{{ $key }}">
                                                    <input type="radio" name="advance_method" value="{{ $key }}" class="sr-only" @checked($advanceMethod === $key)
                                                           :required="advance" :disabled="!advance" @disabled(! $showAdvance)>
                                                    <span class="shop-wallet-mark" aria-hidden="true">{{ mb_substr($label, 0, 1) }}</span>
                                                    <span class="min-w-0 flex-1 text-sm font-semibold">{{ $label }}</span>
                                                    <span class="shop-wallet-tick" aria-hidden="true"><x-icon name="check" class="size-3" /></span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('advance_method')<p class="error" role="alert">{{ $message }}</p>@enderror
                                    </div>
                                </fieldset>

                                <div class="shop-advance-step">
                                    <span class="shop-advance-no" aria-hidden="true">৩</span>
                                    <div class="min-w-0">
                                        <label for="advance_transaction_id" class="shop-advance-title block">অগ্রিমের ট্রানজ্যাকশন আইডি <span class="text-clay-500">*</span></label>
                                        <input id="advance_transaction_id" name="advance_transaction_id" value="{{ old('advance_transaction_id') }}" maxlength="60" class="input shop-trx mt-2" autocomplete="off"
                                               placeholder="যেমন: 9AB3C7D2EF" autocapitalize="characters" spellcheck="false" aria-describedby="advance-trx-hint"
                                               :required="advance" :disabled="!advance" @disabled(! $showAdvance)>
                                        @error('advance_transaction_id')<p class="error" role="alert">{{ $message }}</p>@enderror
                                        <p id="advance-trx-hint" class="mt-1.5 flex gap-1.5 text-xs leading-relaxed text-ink/55"><x-icon name="message" class="mt-0.5 size-3.5 shrink-0" /> টাকা পাঠানোর পর যে মেসেজ আসে, সেখানে TrxID লেখা থাকে।</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </section>

                <section class="card card-body">
                    <x-field name="note" label="অর্ডার নোট (ঐচ্ছিক)" type="textarea" maxlength="500" placeholder="ডেলিভারি সম্পর্কে কিছু বলতে চাইলে লিখুন" />
                </section>
            </div>

            <aside class="card overflow-hidden lg:sticky lg:top-24">
                <div class="hero-forest flex items-center gap-3 px-6 py-4 text-white">
                    <x-icon name="bag" class="size-5 text-sun-300" />
                    <h2 class="flex-1 font-display text-xl">আপনার অর্ডার</h2>
                    <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold">{{ bn($items->sum('quantity')) }}টি</span>
                </div>
                <div class="card-body">
                <ul class="max-h-72 divide-y divide-leaf-100 overflow-y-auto">
                    @foreach ($items as $item)
                        <li class="flex items-center gap-3 py-3 text-sm">
                            <x-product-art :product="$item->product" class="size-14 shrink-0" emojiClass="text-2xl" />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold leading-snug">{{ $item->product->name }}</p>
                                <p class="text-xs text-ink/50">{{ $item->variant->label }} × {{ bn($item->quantity) }}</p>
                            </div>
                            <p class="whitespace-nowrap font-semibold">{{ money($item->line_total) }}</p>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-3 space-y-2 border-t border-leaf-100 pt-3 text-sm">
                    <div class="flex justify-between"><dt class="text-ink/60">পণ্যের মোট</dt><dd>{{ money($subtotal) }}</dd></div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-leaf-600"><dt>কুপন ছাড় ({{ $cart->coupon()->code }})</dt><dd>− {{ money($discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-ink/60">ডেলিভারি চার্জ</dt><dd x-text="fee > 0 ? taka(fee) : 'ফ্রি'">{{ ($fees[$selectedZone] ?? 0) > 0 ? money($fees[$selectedZone]) : 'ফ্রি' }}</dd></div>
                    <div class="-mx-2 mt-3 flex items-center justify-between rounded-2xl bg-leaf-50 px-4 py-3 font-bold text-leaf-900"><dt>সর্বমোট</dt><dd class="font-display text-2xl" x-text="taka(base + fee)">{{ money($subtotal - $discount + ($fees[$selectedZone] ?? 0)) }}</dd></div>
                </dl>
                <button id="order-confirm" class="btn btn-accent btn-lg mt-5 w-full" :disabled="sending || {{ $zones->isEmpty() ? 'true' : 'false' }}" @disabled($zones->isEmpty())>
                    <x-icon name="check" class="size-4" /> অর্ডার নিশ্চিত করুন
                </button>
                <a href="{{ route('cart.index') }}" class="mt-3 block text-center text-sm font-semibold text-leaf-600 hover:underline">কার্টে ফিরে যান</a>
                </div>
            </aside>


        </form>
    </div>
</x-layouts.store>
