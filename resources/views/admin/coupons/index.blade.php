@php $filtered = request()->anyFilled(['q', 'status']); @endphp
<x-layouts.admin title="কুপন ও ছাড়">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন কুপন</a>
    </x-slot:actions>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="মোট কুপন" :value="bn($stats['total'])" icon="tag" tone="sky" :href="route('admin.coupons.index')" />
        <x-ops-stat label="সক্রিয়" :value="bn($stats['active'])" icon="check" tone="leaf" :href="route('admin.coupons.index', ['status' => 'active'])" :active="request('status') === 'active'" />
        <x-ops-stat label="মেয়াদ শেষ" :value="bn($stats['expired'])" icon="close" tone="clay" :href="route('admin.coupons.index', ['status' => 'expired'])" :active="request('status') === 'expired'" />
        <x-ops-stat label="মোট ব্যবহার" :value="bn($stats['used'])" icon="bag" tone="sun" hint="সব কুপন মিলিয়ে" />
    </div>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="কুপন কোড" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            @foreach (['active' => 'সক্রিয়', 'inactive' => 'নিষ্ক্রিয়', 'expired' => 'মেয়াদ শেষ'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="mkt-listhead">
        <p>{{ bn($coupons->total()) }}টি কুপন</p>
        @if ($filtered)<a href="{{ route('admin.coupons.index') }}" class="mkt-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    @if ($coupons->isEmpty())
        <div class="card">
            <x-ops-empty icon="tag" title="কোনো কুপন পাওয়া যায়নি।">
                @if ($filtered)
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>
                @else
                    <a href="{{ route('admin.coupons.create') }}" class="btn btn-outline btn-sm"><x-icon name="plus" class="size-4" /> নতুন কুপন</a>
                @endif
            </x-ops-empty>
        </div>
    @else
        <div class="mkt-grid">
            @foreach ($coupons as $coupon)
                <article class="card mkt-card mkt-coupon">
                    <div class="mkt-stub">
                        <div class="min-w-0">
                            <p class="mkt-off">{{ $coupon->type === 'percent' ? bn((float) $coupon->value).'%' : money($coupon->value) }} <span>ছাড়</span></p>
                            <p class="mkt-stub-note">
                                @if ($coupon->max_discount !== null)
                                    সর্বোচ্চ {{ money($coupon->max_discount) }}
                                @else
                                    {{ $coupon->type === 'percent' ? 'শতাংশ হারে ছাড়' : 'নির্দিষ্ট টাকার ছাড়' }}
                                @endif
                            </p>
                        </div>
                        <x-mkt-coupon-status :coupon="$coupon" class="shrink-0" />
                    </div>

                    <div class="mkt-body">
                        <div><span class="ops-ticket">{{ $coupon->code }}</span></div>

                        <dl class="mkt-facts">
                            <div>
                                <dt>ন্যূনতম অর্ডার</dt>
                                <dd>{{ money($coupon->min_order) }}</dd>
                            </div>
                            <div>
                                <dt>ব্যবহার</dt>
                                <dd>{{ bn($coupon->used_count ?? 0) }} / {{ $coupon->usage_limit === null ? '∞' : bn($coupon->usage_limit) }}</dd>
                                @if ($coupon->usage_limit)
                                    <span class="ops-bar mkt-bar" aria-hidden="true"><span style="width: {{ min(100, round(($coupon->used_count ?? 0) / $coupon->usage_limit * 100)) }}%"></span></span>
                                @endif
                            </div>
                            <div class="mkt-wide">
                                <dt>মেয়াদ</dt>
                                <dd>
                                    @if (! $coupon->starts_at && ! $coupon->ends_at)
                                        সীমাহীন
                                    @elseif (! $coupon->ends_at)
                                        {{ bn_date($coupon->starts_at) }} থেকে
                                    @elseif (! $coupon->starts_at)
                                        {{ bn_date($coupon->ends_at) }} পর্যন্ত
                                    @else
                                        {{ bn_date($coupon->starts_at) }} থেকে {{ bn_date($coupon->ends_at) }}
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mkt-actions">
                        <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-outline btn-sm flex-1"><x-icon name="edit" class="size-4" /> সম্পাদনা</a>
                        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" data-confirm="কুপনটি মুছে ফেলবেন?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    {{ $coupons->links() }}
</x-layouts.admin>
