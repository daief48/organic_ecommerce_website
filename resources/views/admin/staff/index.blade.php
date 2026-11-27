<x-layouts.admin title="কর্মী ব্যবস্থাপনা">
    <x-slot:actions><a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন কর্মী</a></x-slot:actions>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="মোট কর্মী" :value="bn($stats['total'])" icon="users" tone="sky" />
        <x-ops-stat label="সক্রিয়" :value="bn($stats['active'])" icon="check" tone="leaf" hint="লগইন করতে পারেন" />
        <x-ops-stat label="নিষ্ক্রিয়" :value="bn($stats['total'] - $stats['active'])" icon="close" tone="clay" />
        <x-ops-stat label="ডেলিভারি কর্মী" :value="bn($stats['riders'])" icon="truck" tone="sun" hint="সক্রিয়" />
    </div>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>নাম</th><th>ফোন</th><th>ভূমিকা</th><th>অবস্থা</th><th></th></tr></thead>
                <tbody>
                    @foreach ($staff as $member)
                        <tr>
                            <td>
                                <span class="ops-person">
                                    <span class="ops-avatar" aria-hidden="true">{{ mb_substr($member->name, 0, 1) }}</span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block font-semibold">{{ $member->name }} @if($member->is(auth()->user()))<span class="badge badge-blue">আপনি</span>@endif</span>
                                        <span class="block break-all text-xs text-ink/50">{{ $member->email }}</span>
                                    </span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">{{ $member->phone }}</td>
                            <td><span class="badge {{ ['owner' => 'badge-yellow', 'manager' => 'badge-green', 'stock' => 'badge-blue'][$member->role] ?? 'badge-gray' }}">{{ $member->role_label }}</span></td>
                            <td><span class="badge badge-dot {{ $member->is_active ? 'badge-green' : 'badge-red' }}">{{ $member->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.staff.edit', $member) }}" class="btn btn-outline btn-sm" aria-label="সম্পাদনা"><x-icon name="edit" class="size-4" /></a>
                                    @unless ($member->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" data-confirm="এই কর্মীকে মুছে ফেলবেন?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $staff->links() }}
</x-layouts.admin>
