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

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>কোড</th><th>ছাড়</th><th>ন্যূনতম অর্ডার</th><th>ব্যবহার</th><th>মেয়াদ</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td><span class="ops-ticket">{{ $coupon->code }}</span></td>
                            <td class="whitespace-nowrap">
                                <span class="font-bold text-leaf-900">{{ $coupon->type === 'percent' ? bn((float) $coupon->value).'%' : money($coupon->value) }}</span>
                                @if ($coupon->max_discount !== null)<p class="text-xs text-ink/50">সর্বোচ্চ {{ money($coupon->max_discount) }}</p>@endif
                            </td>
                            <td class="whitespace-nowrap">{{ money($coupon->min_order) }}</td>
                            <td class="whitespace-nowrap">
                                {{ bn($coupon->used_count ?? 0) }} / {{ $coupon->usage_limit === null ? '∞' : bn($coupon->usage_limit) }}
                                @if ($coupon->usage_limit)
                                    <span class="ops-bar mt-1.5 w-24" aria-hidden="true"><span style="width: {{ min(100, round(($coupon->used_count ?? 0) / $coupon->usage_limit * 100)) }}%"></span></span>
                                @endif
                            </td>
                            <td class="text-xs text-ink/70">
                                @if (! $coupon->starts_at && ! $coupon->ends_at)
                                    সীমাহীন
                                @else
                                    {{ bn_date($coupon->starts_at) }} থেকে {{ bn_date($coupon->ends_at) }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if (! $coupon->is_active)
                                    <span class="badge badge-dot badge-gray">নিষ্ক্রিয়</span>
                                @elseif ($coupon->ends_at?->lt(today()))
                                    <span class="badge badge-dot badge-red">মেয়াদ শেষ</span>
                                @elseif ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit)
                                    <span class="badge badge-dot badge-red">সীমা শেষ</span>
                                @elseif ($coupon->starts_at?->gt(today()))
                                    <span class="badge badge-dot badge-yellow">অপেক্ষমাণ</span>
                                @else
                                    <span class="badge badge-dot badge-green">সক্রিয়</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-outline btn-sm" aria-label="সম্পাদনা"><x-icon name="edit" class="size-4" /></a>
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" data-confirm="কুপনটি মুছে ফেলবেন?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">
                            <x-ops-empty icon="tag" title="কোনো কুপন পাওয়া যায়নি।">
                                <a href="{{ route('admin.coupons.create') }}" class="btn btn-outline btn-sm"><x-icon name="plus" class="size-4" /> নতুন কুপন</a>
                            </x-ops-empty>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $coupons->links() }}
</x-layouts.admin>
