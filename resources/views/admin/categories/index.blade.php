<x-layouts.admin title="ক্যাটাগরি">
    <x-slot:actions>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন ক্যাটাগরি</a>
    </x-slot:actions>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="নাম বা স্লাগ দিয়ে খুঁজুন" aria-label="খুঁজুন">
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
                <thead><tr><th>ক্যাটাগরি</th><th>স্লাগ</th><th>পণ্য</th><th>ক্রম</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="flex min-w-48 items-center gap-3">
                                    <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-2xl text-xl" style="background: {{ $category->color }}">
                                        @if ($category->image_url)<img src="{{ $category->image_url }}" alt="" class="size-full object-cover">@else{{ $category->emoji }}@endif
                                    </span>
                                    <span class="font-semibold">{{ $category->name }}</span>
                                </div>
                            </td>
                            <td class="text-ink/60">{{ $category->slug }}</td>
                            <td>{{ bn($category->products_count) }}টি</td>
                            <td>{{ bn($category->sort_order) }}</td>
                            <td><span class="badge {{ $category->is_active ? 'badge-green' : 'badge-gray' }}">{{ $category->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-outline btn-sm" aria-label="সম্পাদনা"><x-icon name="edit" class="size-4" /></a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="ক্যাটাগরিটি মুছে ফেলবেন?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-ink/50">কোনো ক্যাটাগরি পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $categories->links() }}
</x-layouts.admin>
