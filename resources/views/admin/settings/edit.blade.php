<x-layouts.admin title="সেটিংস">
    @php
        // what is saved right now, shown as a quick overview
        $freeAbove = (float) ($values['free_delivery_above'] ?? 0);
        $chips = [
            ['phone', 'বিকাশ নম্বর', filled($values['bkash_number'] ?? null) ? $values['bkash_number'] : 'দেওয়া নেই'],
            ['phone', 'নগদ নম্বর', filled($values['nagad_number'] ?? null) ? $values['nagad_number'] : 'দেওয়া নেই'],
            ['truck', 'ফ্রি ডেলিভারি', $freeAbove > 0 ? 'ন্যূনতম '.money($freeAbove) : 'বন্ধ'],
        ];
    @endphp

    <div class="mx-auto max-w-4xl">
        <section class="hero-forest relative mb-4 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6" data-reveal>
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
            <div class="relative lg:pr-16">
                <p class="break-words font-display text-xl sm:text-2xl">{{ $values['shop_name'] ?? shop_name() }}</p>
                <p class="mt-1 text-sm text-leaf-100/75">দোকানের পরিচয়, ডেলিভারি, পেমেন্ট আর অর্ডার সুরক্ষার নিয়ম এখান থেকে ঠিক করুন।</p>
            </div>
            <dl class="biz-chips relative mt-4">
                @foreach ($chips as [$icon, $label, $value])
                    <div>
                        <x-icon :name="$icon" class="size-4.5 text-sun-300" />
                        <div class="min-w-0">
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>
        </section>

        <nav class="pform-jumps" aria-label="ফর্মের অংশ">
            @foreach ([['biz-brand', 'image', 'লোগো'], ['biz-shop', 'home', 'দোকানের তথ্য'], ['biz-payment', 'truck', 'ডেলিভারি ও পেমেন্ট'], ['biz-fraud', 'shield', 'অর্ডার সুরক্ষা']] as [$anchor, $icon, $label])
                <a href="#{{ $anchor }}" class="pform-jump"><x-icon :name="$icon" class="size-4" /> {{ $label }}</a>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf @method('PUT')

            <section id="biz-brand" class="card card-body pform-section space-y-5">
                <div class="catalog-section-head">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="image" class="size-5" /></span>
                        <div class="min-w-0">
                            <h2 class="font-bold text-leaf-900">লোগো</h2>
                            <p class="text-xs text-ink/55">ওয়েবসাইট ও ইনভয়েসে এই লোগো দেখানো হয়।</p>
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-5">
                    <div class="honeycomb-band grid min-h-28 min-w-40 max-w-full place-items-center rounded-2xl border border-dashed border-leaf-300 p-3"><x-logo class="h-24 max-w-full" /></div>
                    <div class="min-w-0 flex-1 basis-52">
                        <x-field name="logo" type="file" label="নতুন লোগো আপলোড করুন" class="catalog-file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG বা WEBP; সর্বোচ্চ ৪ MB ও ৩০০০×৩০০০ পিক্সেল। চারপাশের সাদা অংশ নিজে থেকেই ছেঁটে যাবে।" />
                    </div>
                </div>
            </section>

            <section id="biz-shop" class="card card-body pform-section space-y-4">
                <div class="catalog-section-head">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="home" class="size-5" /></span>
                        <div class="min-w-0">
                            <h2 class="font-bold text-leaf-900">দোকানের তথ্য</h2>
                            <p class="text-xs text-ink/55">ক্রেতারা এই নাম আর যোগাযোগের তথ্য দেখেন।</p>
                        </div>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="shop_name" label="দোকানের নাম" :value="$values['shop_name'] ?? ''" required />
                    <x-field name="phone" label="ফোন" :value="$values['phone'] ?? ''" />
                    <x-field name="email" type="email" label="ইমেইল" :value="$values['email'] ?? ''" />
                    <x-field name="address" label="ঠিকানা" :value="$values['address'] ?? ''" />
                </div>
                <x-field name="announcement" label="ঘোষণা (ওয়েবসাইটের উপরে দেখাবে)" :value="$values['announcement'] ?? ''" hint="খালি রাখলে ঘোষণা দেখাবে না।" />
                <x-field name="footer_text" type="textarea" label="ফুটারের লেখা" :value="$values['footer_text'] ?? ''" />
            </section>

            <section id="biz-payment" class="card card-body pform-section space-y-4">
                <div class="catalog-section-head">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="truck" class="size-5" /></span>
                        <div class="min-w-0">
                            <h2 class="font-bold text-leaf-900">ডেলিভারি ও পেমেন্ট</h2>
                            <p class="text-xs text-ink/55">ফ্রি ডেলিভারির সীমা আর টাকা পাঠানোর নম্বর।</p>
                        </div>
                    </div>
                </div>
                <div class="biz-box is-honey">
                    <x-field name="free_delivery_above" type="number" step="0.01" min="0" label="ফ্রি ডেলিভারি (ন্যূনতম টাকা)" :value="$values['free_delivery_above'] ?? '0'" hint="০ দিলে ফ্রি ডেলিভারি বন্ধ থাকবে।" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="biz-box">
                        <x-field name="bkash_number" label="বিকাশ নম্বর" inputmode="tel" :value="$values['bkash_number'] ?? ''" />
                    </div>
                    <div class="biz-box">
                        <x-field name="nagad_number" label="নগদ নম্বর" inputmode="tel" :value="$values['nagad_number'] ?? ''" />
                    </div>
                </div>
            </section>

            <section id="biz-fraud" class="card card-body pform-section space-y-4">
                <div class="catalog-section-head">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="shield" class="size-5" /></span>
                        <div class="min-w-0">
                            <h2 class="font-bold text-leaf-900">ভুয়া অর্ডার থেকে সুরক্ষা</h2>
                            <p class="text-xs text-ink/55">কখন অগ্রিম চাওয়া হবে আর কখন নতুন অর্ডার থামবে।</p>
                        </div>
                    </div>
                </div>
                <div class="grid items-start gap-4 sm:grid-cols-2">
                    <div class="biz-box">
                        <x-field name="advance_cod_above" type="number" step="0.01" min="0" label="অগ্রিম লাগবে (এর বেশি টাকার অর্ডারে)" :value="$values['advance_cod_above'] ?? '2000'" hint="ক্যাশ অন ডেলিভারি অর্ডারের মোট এর বেশি হলে অগ্রিম দিতে হবে। ০ দিলে বা খালি রাখলে টাকার পরিমাণের এই নিয়ম বন্ধ থাকবে।" />
                    </div>
                    <div class="biz-box">
                        <x-field name="advance_amount" type="number" step="0.01" min="0" label="অগ্রিমের পরিমাণ (টাকা)" :value="$values['advance_amount'] ?? ''" placeholder="ডেলিভারি চার্জের সমান" hint="যত টাকা লিখবেন তত টাকা অগ্রিম চাওয়া হবে। খালি বা ০ রাখলে গ্রাহকের এলাকার ডেলিভারি চার্জের সমান হবে।" />
                    </div>
                    <div class="biz-box">
                        <x-field name="max_pending_orders" type="number" step="1" min="1" max="50" label="এক নম্বরে সর্বোচ্চ অপেক্ষমাণ অর্ডার" :value="$values['max_pending_orders'] ?? '3'" hint="এতগুলো অর্ডার অপেক্ষমাণ থাকলে ওই নম্বর থেকে নতুন অর্ডার নেওয়া হবে না। খালি রাখলে ৩ ধরা হবে।" />
                    </div>
                </div>
                <ul class="biz-notes">
                    <li>উপরে বিকাশ বা নগদ নম্বর দেওয়া থাকলে তবেই অগ্রিমের নিয়ম কাজ করবে।</li>
                    <li>অগ্রিমের টাকা পরে আদায়যোগ্য টাকা থেকে বাদ যাবে। অর্ডারের মোটের চেয়ে বেশি অগ্রিম কখনো চাওয়া হবে না।</li>
                    <li>আগে নিজের কারণে অর্ডার বাতিল হওয়া নম্বরের কাছেও অগ্রিম চাওয়া হতে পারে, উপরের টাকার নিয়ম বন্ধ থাকলেও।</li>
                </ul>
            </section>

            <div class="ops-savebar">
                <button class="btn btn-primary btn-lg max-sm:w-full"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
            </div>
        </form>
    </div>
</x-layouts.admin>
