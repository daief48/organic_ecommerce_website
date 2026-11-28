@php
    $type = old('type', $coupon->type) === 'fixed' ? 'fixed' : 'percent';
    $look = collect(['code', 'value', 'min_order', 'max_discount'])->mapWithKeys(fn ($key) => [$key => (string) old($key, $coupon->{$key})]);
@endphp
<x-layouts.admin :title="$coupon->exists ? 'কুপন সম্পাদনা' : 'নতুন কুপন'">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline btn-sm">← কুপন তালিকা</a>
    </x-slot:actions>

    <form method="POST" class="mx-auto max-w-6xl"
          x-data="{
              type: '{{ $type }}',
              look: {{ Illuminate\Support\Js::from($look) }},
              digits(text) { return String(text).replace(/[0-9]/g, d => '০১২৩৪৫৬৭৮৯'[d]) },
              taka(amount) {
                  const n = Number(amount) || 0;
                  return '৳ ' + this.digits(n.toLocaleString('en-US', { minimumFractionDigits: Number.isInteger(n) ? 0 : 2, maximumFractionDigits: 2 }));
              },
          }"
          @input="if ($event.target.name in look) look[$event.target.name] = $event.target.value"
          action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
        @csrf
        @if ($coupon->exists) @method('PUT') @endif

        <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
            <div class="relative flex flex-wrap items-center gap-4 lg:pr-16">
                <span class="mkt-hero-icon" aria-hidden="true"><x-icon name="tag" class="size-8" /></span>
                <div class="min-w-0 flex-1">
                    <p class="break-all font-display text-xl sm:text-2xl">{{ $coupon->exists ? $coupon->code : 'নতুন কুপন তৈরি করুন' }}</p>
                    @if ($coupon->exists)
                        <div class="mt-2 flex flex-wrap gap-2"><x-mkt-coupon-status :coupon="$coupon" /></div>
                    @else
                        <p class="mt-1 text-sm text-leaf-100/75">একটি কোড আর ছাড়ের পরিমাণ দিলেই কুপন তৈরি।</p>
                    @endif
                </div>
            </div>
            @if ($coupon->exists)
                <dl class="ord-figures relative mt-5">
                    <div><dt>ব্যবহার হয়েছে</dt><dd>{{ bn($coupon->used_count ?? 0) }} বার</dd></div>
                    <div><dt>বাকি ব্যবহার</dt><dd>{{ $coupon->usage_limit === null ? '∞' : bn(max(0, $coupon->usage_limit - $coupon->used_count)).' বার' }}</dd></div>
                    <div><dt>শুরুর তারিখ</dt><dd>{{ bn_date($coupon->starts_at) }}</dd></div>
                    <div><dt>শেষের তারিখ</dt><dd>{{ bn_date($coupon->ends_at) }}</dd></div>
                </dl>
            @endif
        </section>

        <div class="mkt-layout">
            <div class="space-y-5">
                <section class="card card-body">
                    <div class="mkt-head">
                        <span class="mkt-head-icon" aria-hidden="true"><x-icon name="tag" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">কোড ও ছাড়</h2><p class="text-xs text-ink/55">ক্রেতা এই কোডটি লিখে ছাড় নেবেন।</p></div>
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
                    <div class="mkt-head">
                        <span class="mkt-head-icon" aria-hidden="true"><x-icon name="shield" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">শর্ত ও মেয়াদ</h2><p class="text-xs text-ink/55">কখন আর কোন অর্ডারে কুপনটি চলবে।</p></div>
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
            </div>

            <section class="card card-body mkt-aside space-y-4">
                <div class="mkt-head">
                    <span class="mkt-head-icon" aria-hidden="true"><x-icon name="eye" class="size-5" /></span>
                    <div class="min-w-0"><h2 class="font-bold text-leaf-900">প্রিভিউ</h2><p class="text-xs text-ink/55">লিখতে লিখতেই বদলায়।</p></div>
                </div>
                <div class="mkt-preview-coupon">
                    <div class="mkt-stub">
                        <p class="mkt-off">
                            <span class="mkt-off-value" x-text="type === 'percent' ? digits(Number(look.value) || 0) + '%' : taka(look.value)">{{ $type === 'percent' ? bn((float) $look['value']).'%' : money($look['value']) }}</span>
                            <span>ছাড়</span>
                        </p>
                    </div>
                    <div class="space-y-2 p-4 text-center">
                        <span class="ops-ticket" x-text="look.code.trim().toUpperCase() || 'CODE'">{{ strtoupper(trim($look['code'])) ?: 'CODE' }}</span>
                        <p class="text-xs text-ink/60" x-show="Number(look.min_order) > 0" x-cloak>ন্যূনতম অর্ডার <b x-text="taka(look.min_order)"></b></p>
                        <p class="text-xs text-ink/60" x-show="type === 'percent' && look.max_discount !== ''" x-cloak>সর্বোচ্চ ছাড় <b x-text="taka(look.max_discount)"></b></p>
                    </div>
                </div>
            </section>
        </div>

        <x-catalog-savebar :cancel="route('admin.coupons.index')" />
    </form>
</x-layouts.admin>
