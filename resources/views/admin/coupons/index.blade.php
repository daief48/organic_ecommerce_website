<x-layouts.admin title="কুপন ও ছাড়">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন কুপন</a>
    </x-slot:actions>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="কুপন কোড" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            @foreach (['active' => 'সক্রিয়', 'inactive' => 'নিষ্ক্রিয়', 'expired' => 'মেয়াদ শেষ'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>কোড</th><th>ছাড়</th><th>ন্যূনতম অর্ডার</th><th>ব্যবহার</th><th>মেয়াদ</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td><span class="rounded-xl border border-dashed border-sun-400 bg-sun-100/60 px-3 py-1 font-bold tracking-wider">{{ $coupon->code }}</span></td>
                            <td class="whitespace-nowrap">
                                {{ $coupon->type === 'percent' ? bn((float) $coupon->value).'%' : money($coupon->value) }}
                                @if ($coupon->max_discount !== null)<p class="text-xs text-ink/50">সর্বোচ্চ {{ money($coupon->max_discount) }}</p>@endif
                            </td>
                            <td>{{ money($coupon->min_order) }}</td>
                            <td class="whitespace-nowrap">{{ bn($coupon->used_count ?? 0) }} / {{ $coupon->usage_limit === null ? '∞' : bn($coupon->usage_limit) }}</td>
                            <td class="whitespace-nowrap text-xs">
                                @if (! $coupon->starts_at && ! $coupon->ends_at)
                                    সীমাহীন
                                @else
                                    {{ bn_date($coupon->starts_at) }} থেকে {{ bn_date($coupon->ends_at) }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if (! $coupon->is_active)
                                    <span class="badge badge-gray">নিষ্ক্রিয়</span>
                                @elseif ($coupon->ends_at?->lt(today()))
                                    <span class="badge badge-red">মেয়াদ শেষ</span>
                                @elseif ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit)
                                    <span class="badge badge-red">সীমা শেষ</span>
                                @elseif ($coupon->starts_at?->gt(today()))
                                    <span class="badge badge-yellow">অপেক্ষমাণ</span>
                                @else
                                    <span class="badge badge-green">সক্রিয়</span>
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
                        <tr><td colspan="7" class="py-10 text-center text-ink/50">কোনো কুপন পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $coupons->links() }}
</x-layouts.admin>
