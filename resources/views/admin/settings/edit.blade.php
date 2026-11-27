<x-layouts.admin title="সেটিংস">
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="mx-auto max-w-3xl space-y-5">
        @csrf @method('PUT')

        <section class="card card-body">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="image" /></span>
                <h2 class="font-bold text-leaf-900">লোগো</h2>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-5">
                <div class="honeycomb-band grid min-h-28 min-w-40 max-w-full place-items-center rounded-2xl border border-dashed border-leaf-300 p-3"><x-logo class="h-24 max-w-full" /></div>
                <div class="min-w-0 flex-1 basis-52">
                    <x-field name="logo" type="file" label="নতুন লোগো আপলোড করুন" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG বা WEBP; সর্বোচ্চ ৪ MB ও ৩০০০×৩০০০ পিক্সেল। চারপাশের সাদা অংশ নিজে থেকেই ছেঁটে যাবে।" />
                </div>
            </div>
        </section>

        <section class="card card-body">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="home" /></span>
                <h2 class="font-bold text-leaf-900">দোকানের তথ্য</h2>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-field name="shop_name" label="দোকানের নাম" :value="$values['shop_name'] ?? ''" required />
                <x-field name="phone" label="ফোন" :value="$values['phone'] ?? ''" />
                <x-field name="email" type="email" label="ইমেইল" :value="$values['email'] ?? ''" />
                <x-field name="address" label="ঠিকানা" :value="$values['address'] ?? ''" />
            </div>
            <div class="mt-4 space-y-4">
                <x-field name="announcement" label="ঘোষণা (ওয়েবসাইটের উপরে দেখাবে)" :value="$values['announcement'] ?? ''" hint="খালি রাখলে ঘোষণা দেখাবে না।" />
                <x-field name="footer_text" type="textarea" label="ফুটারের লেখা" :value="$values['footer_text'] ?? ''" />
            </div>
        </section>

        <section class="card card-body">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="truck" /></span>
                <h2 class="font-bold text-leaf-900">ডেলিভারি ও পেমেন্ট</h2>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl bg-sun-100/50 p-4 sm:col-span-2">
                    <x-field name="free_delivery_above" type="number" step="0.01" min="0" label="ফ্রি ডেলিভারি (ন্যূনতম টাকা)" :value="$values['free_delivery_above'] ?? '0'" hint="০ দিলে ফ্রি ডেলিভারি বন্ধ থাকবে।" />
                </div>
                <x-field name="bkash_number" label="বিকাশ নম্বর" :value="$values['bkash_number'] ?? ''" />
                <x-field name="nagad_number" label="নগদ নম্বর" :value="$values['nagad_number'] ?? ''" />
            </div>
        </section>

        <div class="ops-savebar">
            <button class="btn btn-primary btn-lg max-sm:w-full"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
        </div>
    </form>
</x-layouts.admin>
