@php $filtered = request()->anyFilled(['q', 'status']); @endphp
<x-layouts.admin title="ডেলিভারি এলাকা">
    <x-slot:actions>
        <a href="{{ route('admin.zones.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন এলাকা</a>
    </x-slot:actions>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="মোট এলাকা" :value="bn($stats['total'])" icon="pin" tone="sky" :href="route('admin.zones.index')" />
        <x-ops-stat label="সক্রিয়" :value="bn($stats['active'])" icon="check" tone="leaf" hint="চেকআউটে দেখায়" :href="route('admin.zones.index', ['status' => 'active'])" :active="request('status') === 'active'" />
        <x-ops-stat label="নিষ্ক্রিয়" :value="bn($stats['total'] - $stats['active'])" icon="close" tone="clay" :href="route('admin.zones.index', ['status' => 'inactive'])" :active="request('status') === 'inactive'" />
        <x-ops-stat label="সর্বনিম্ন চার্জ" :value="$stats['minFee'] === null ? '—' : money($stats['minFee'])" icon="truck" tone="sun" hint="সক্রিয় এলাকার মধ্যে" />
    </div>

    @if ($stats['total'] > 0 && $stats['active'] === 0)
        <p class="mkt-warning" role="status"><x-icon name="truck" class="size-4" /> কোনো সক্রিয় এলাকা নেই, তাই চেকআউটে বেছে নেওয়ার মতো কোনো এলাকা দেখাচ্ছে না।</p>
    @endif

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="এলাকার নাম" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            <option value="active" @selected(request('status') === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(request('status') === 'inactive')>নিষ্ক্রিয়</option>
        </select>
        <button class="btn btn-primary"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="mkt-listhead">
        <p>{{ bn($zones->total()) }}টি এলাকা · কম চার্জ আগে</p>
        @if ($filtered)<a href="{{ route('admin.zones.index') }}" class="mkt-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    @if ($zones->isEmpty())
        <div class="card">
            <x-ops-empty icon="pin" title="কোনো এলাকা পাওয়া যায়নি।">
                @if ($filtered)
                    <a href="{{ route('admin.zones.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>
                @else
                    <a href="{{ route('admin.zones.create') }}" class="btn btn-outline btn-sm"><x-icon name="plus" class="size-4" /> নতুন এলাকা</a>
                @endif
            </x-ops-empty>
        </div>
    @else
        <div class="mkt-grid">
            @foreach ($zones as $zone)
                <article @class(['card mkt-card', 'is-off' => ! $zone->is_active])>
                    <div class="mkt-zone-head">
                        <span class="mkt-pin" aria-hidden="true"><x-icon name="pin" class="size-5" /></span>
                        <h3 class="min-w-0 flex-1 break-words font-bold leading-snug text-leaf-900"><a href="{{ route('admin.zones.edit', $zone) }}" class="hover:text-leaf-600">{{ $zone->name }}</a></h3>
                        <span class="badge badge-dot shrink-0 {{ $zone->is_active ? 'badge-green' : 'badge-gray' }}">{{ $zone->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                    </div>

                    <div class="mkt-body">
                        <dl class="mkt-facts">
                            <div>
                                <dt>ডেলিভারি চার্জ</dt>
                                <dd class="mkt-big">{{ money($zone->fee) }}</dd>
                            </div>
                            <div>
                                <dt>অর্ডার</dt>
                                <dd class="mkt-big">{{ bn($zone->orders_count) }}টি</dd>
                            </div>
                        </dl>
                        @if ($zone->orders_count > 0)
                            <p class="mkt-note">অর্ডার থাকায় এলাকাটি মোছা যাবে না, তবে নিষ্ক্রিয় করা যাবে।</p>
                        @endif
                    </div>

                    <div class="mkt-actions">
                        <a href="{{ route('admin.zones.edit', $zone) }}" class="btn btn-outline btn-sm flex-1"><x-icon name="edit" class="size-4" /> সম্পাদনা</a>
                        <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" data-confirm="এলাকাটি মুছে ফেলবেন?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    {{ $zones->links() }}
</x-layouts.admin>
