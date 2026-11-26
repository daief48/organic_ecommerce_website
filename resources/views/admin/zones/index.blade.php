<x-layouts.admin title="ডেলিভারি এলাকা">
    <x-slot:actions>
        <a href="{{ route('admin.zones.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন এলাকা</a>
    </x-slot:actions>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="এলাকার নাম" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            <option value="active" @selected(request('status') === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(request('status') === 'inactive')>নিষ্ক্রিয়</option>
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>এলাকা</th><th>ডেলিভারি চার্জ</th><th>অর্ডার</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($zones as $zone)
                        <tr>
                            <td class="font-semibold">{{ $zone->name }}</td>
                            <td>{{ money($zone->fee) }}</td>
                            <td>{{ bn($zone->orders_count) }}টি</td>
                            <td><span class="badge {{ $zone->is_active ? 'badge-green' : 'badge-gray' }}">{{ $zone->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.zones.edit', $zone) }}" class="btn btn-outline btn-sm" aria-label="সম্পাদনা"><x-icon name="edit" class="size-4" /></a>
                                    <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" data-confirm="এলাকাটি মুছে ফেলবেন?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-ink/50">কোনো এলাকা পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $zones->links() }}
</x-layouts.admin>
