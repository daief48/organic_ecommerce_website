<x-layouts.admin :title="$coupon->exists ? 'কুপন সম্পাদনা' : 'নতুন কুপন'">
    <form method="POST" class="mx-auto max-w-3xl space-y-5" x-data="{ type: '{{ old('type', $coupon->type) === 'fixed' ? 'fixed' : 'percent' }}' }"
          action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
        @csrf
        @if ($coupon->exists) @method('PUT') @endif

        <section class="card card-body">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="tag" /></span>
                <h2 class="font-bold text-leaf-900">কোড ও ছাড়</h2>
            </div>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <x-field name="code" label="কুপন কোড" :value="$coupon->code" required maxlength="40" hint="ইংরেজি অক্ষর ও সংখ্যা, যেমন WELCOME10" />
                <x-field name="type" label="ছাড়ের ধরন" type="select" :value="$coupon->type" :options="['percent' => 'শতাংশ (%)', 'fixed' => 'নির্দিষ্ট টাকা (৳)']" x-model="type" />
                <x-field name="value" label="ছাড়ের পরিমাণ" type="number" :value="$coupon->value" step="0.01" min="0.01" required hint="শতাংশ হলে সর্বোচ্চ ১০০" />
                <div x-show="type === 'percent'">
                    <x-field name="max_discount" label="সর্বোচ্চ ছাড় (৳)" type="number" :value="$coupon->max_discount" step="0.01" min="0" hint="খালি রাখলে সীমা নেই" />
                </div>
            </div>
        </section>

        <section class="card card-body">
            <div class="ops-section-title">
                <span class="ops-section-icon"><x-icon name="shield" /></span>
                <h2 class="font-bold text-leaf-900">শর্ত ও মেয়াদ</h2>
            </div>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <x-field name="min_order" label="ন্যূনতম অর্ডার (৳)" type="number" :value="$coupon->min_order" step="0.01" min="0" />
                <x-field name="usage_limit" label="মোট ব্যবহার সীমা" type="number" :value="$coupon->usage_limit" min="1" :hint="'খালি রাখলে সীমা নেই'.($coupon->exists ? ' · ব্যবহার হয়েছে '.bn($coupon->used_count).' বার' : '')" />
                <x-field name="starts_at" label="শুরুর তারিখ" type="date" :value="$coupon->starts_at" />
                <x-field name="ends_at" label="শেষের তারিখ" type="date" :value="$coupon->ends_at" />
            </div>
            <label class="ops-toggle mt-5">
                <span>সক্রিয়</span>
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" class="ops-switch" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))>
            </label>
        </section>

        <div class="ops-savebar">
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline">বাতিল</a>
            <button class="btn btn-primary"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
        </div>
    </form>
</x-layouts.admin>
