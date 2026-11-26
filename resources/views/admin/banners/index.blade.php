<x-layouts.admin title="ব্যানার">
    <x-slot:actions>
        <a href="{{ route('admin.banners.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন ব্যানার</a>
    </x-slot:actions>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="শিরোনাম দিয়ে খুঁজুন" aria-label="খুঁজুন">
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
                <thead><tr><th>ব্যানার</th><th>লিংক</th><th>ক্রম</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($banners as $banner)
                        <tr>
                            <td>
                                <div class="flex min-w-64 items-center gap-3">
                                    <span class="grid h-16 w-28 shrink-0 place-items-center overflow-hidden rounded-2xl bg-leaf-100 text-leaf-600">
                                        @if ($banner->image_url)<img src="{{ $banner->image_url }}" alt="" class="size-full object-cover">@else<x-icon name="image" />@endif
                                    </span>
                                    <div>
                                        <p class="font-semibold">{{ $banner->title }}</p>
                                        <p class="text-xs text-sun-600">{{ $banner->highlight }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="max-w-56 truncate text-ink/60">{{ $banner->link ?? '—' }}</td>
                            <td>{{ bn($banner->sort_order) }}</td>
                            <td><span class="badge {{ $banner->is_active ? 'badge-green' : 'badge-gray' }}">{{ $banner->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-outline btn-sm" aria-label="সম্পাদনা"><x-icon name="edit" class="size-4" /></a>
                                    <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" data-confirm="ব্যানারটি মুছে ফেলবেন?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-ink/50">কোনো ব্যানার পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $banners->links() }}
</x-layouts.admin>
