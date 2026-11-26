<x-layouts.admin title="কর্মী ব্যবস্থাপনা">
    <x-slot:actions><a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন কর্মী</a></x-slot:actions>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>নাম</th><th>ফোন</th><th>ভূমিকা</th><th>অবস্থা</th><th></th></tr></thead>
                <tbody>
                    @foreach ($staff as $member)
                        <tr>
                            <td class="font-semibold">{{ $member->name }} @if($member->is(auth()->user()))<span class="badge badge-blue">আপনি</span>@endif<span class="block text-xs font-normal text-ink/50">{{ $member->email }}</span></td>
                            <td>{{ $member->phone }}</td>
                            <td>{{ $member->role_label }}</td>
                            <td><span class="badge {{ $member->is_active ? 'badge-green' : 'badge-red' }}">{{ $member->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span></td>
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
