<x-layouts.admin title="কর্মী ব্যবস্থাপনা">
    <x-slot:actions><a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন কর্মী</a></x-slot:actions>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="মোট কর্মী" :value="bn($stats['total'])" icon="users" tone="sky" />
        <x-ops-stat label="সক্রিয়" :value="bn($stats['active'])" icon="check" tone="leaf" hint="লগইন করতে পারেন" />
        <x-ops-stat label="নিষ্ক্রিয়" :value="bn($stats['total'] - $stats['active'])" icon="close" tone="clay" />
        <x-ops-stat label="ডেলিভারি কর্মী" :value="bn($stats['riders'])" icon="truck" tone="sun" hint="সক্রিয়" />
    </div>

    <x-comm-head class="mb-4" icon="users" title="কর্মী তালিকা" note="সক্রিয় কর্মীরা আগে দেখানো হয়।" />

    @if ($staff->isEmpty())
        <div class="card"><x-ops-empty icon="users" title="কোনো কর্মী পাওয়া যায়নি।" /></div>
    @else
        <div class="comm-grid is-people">
            @foreach ($staff as $member)
                @php $self = $member->is(auth()->user()); @endphp
                <article @class(['card comm-card comm-member', 'comm-role-'.$member->role, 'is-off' => ! $member->is_active])>
                    <header class="comm-card-head">
                        <span class="comm-avatar" aria-hidden="true">{{ mb_substr($member->name, 0, 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="break-words font-bold leading-snug text-leaf-900">{{ $member->name }} @if($self)<span class="badge badge-blue">আপনি</span>@endif</h3>
                            <p class="mt-1.5 flex flex-wrap gap-1.5">
                                <span class="badge {{ ['owner' => 'badge-yellow', 'manager' => 'badge-green', 'stock' => 'badge-blue'][$member->role] ?? 'badge-gray' }}">{{ $member->role_label }}</span>
                                <span class="badge badge-dot {{ $member->is_active ? 'badge-green' : 'badge-red' }}">{{ $member->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                            </p>
                        </div>
                    </header>

                    <div class="comm-card-body">
                        <ul class="comm-info">
                            <li><x-icon name="phone" class="size-4" /> <a href="tel:{{ $member->phone }}">{{ $member->phone }}</a></li>
                            @if ($member->email)<li><x-icon name="mail" class="size-4" /> <a href="mailto:{{ $member->email }}">{{ $member->email }}</a></li>@endif
                            @if ($member->address)<li><x-icon name="pin" class="size-4" /> <span>{{ $member->address }}</span></li>@endif
                            @if ($member->role === 'delivery' || $member->deliveries_count)<li><x-icon name="truck" class="size-4" /> <span>বরাদ্দ অর্ডার: {{ bn($member->deliveries_count) }}টি</span></li>@endif
                        </ul>
                    </div>

                    <footer class="comm-actions">
                        <a href="{{ route('admin.staff.edit', $member) }}" class="btn btn-outline btn-sm flex-1"><x-icon name="edit" class="size-4" /> সম্পাদনা</a>
                        @unless ($self)
                            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" data-confirm="এই কর্মীকে মুছে ফেলবেন?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                            </form>
                        @endunless
                    </footer>
                </article>
            @endforeach
        </div>
    @endif
    {{ $staff->links() }}
</x-layouts.admin>
