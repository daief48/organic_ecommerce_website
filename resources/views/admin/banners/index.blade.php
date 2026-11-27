@php $filtered = request()->anyFilled(['q', 'status']); @endphp
<x-layouts.admin title="ব্যানার">
    <x-slot:actions>
        <a href="{{ route('admin.banners.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন ব্যানার</a>
    </x-slot:actions>

    <div class="catalog-stats">
        <x-catalog-stat label="মোট ব্যানার" :value="bn($stats['total'])" icon="image" :href="route('admin.banners.index')" :current="! $filtered" />
        <x-catalog-stat label="সক্রিয়" :value="bn($stats['active'])" icon="check" :href="route('admin.banners.index', ['status' => 'active'])" :current="request('status') === 'active'" />
        <x-catalog-stat label="নিষ্ক্রিয়" :value="bn($stats['total'] - $stats['active'])" icon="close" tone="gray" :href="route('admin.banners.index', ['status' => 'inactive'])" :current="request('status') === 'inactive'" />
    </div>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="শিরোনাম দিয়ে খুঁজুন" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            <option value="active" @selected(request('status') === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(request('status') === 'inactive')>নিষ্ক্রিয়</option>
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="catalog-listhead">
        <p>{{ bn($banners->total()) }}টি ব্যানার</p>
        @if ($filtered)<a href="{{ route('admin.banners.index') }}" class="catalog-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    @if ($banners->isEmpty())
        <div class="card">
            <x-catalog-empty title="কোনো ব্যানার পাওয়া যায়নি।" icon="image">
                @if ($filtered)
                    <a href="{{ route('admin.banners.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>
                @else
                    <a href="{{ route('admin.banners.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন ব্যানার</a>
                @endif
            </x-catalog-empty>
        </div>
    @else
        <div class="catalog-banners">
            @foreach ($banners as $banner)
                <article class="card catalog-banner {{ $banner->is_active ? '' : 'is-off' }}">
                    <div class="catalog-banner-art">
                        @if ($banner->image_url)<img src="{{ $banner->image_url }}" alt="" loading="lazy">@else<x-icon name="image" class="size-10" />@endif
                        <span class="badge badge-dot absolute left-3 top-3 shadow-soft {{ $banner->is_active ? 'badge-green' : 'badge-gray' }}">{{ $banner->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                        <span class="badge absolute right-3 top-3 bg-white/90 text-leaf-900 shadow-soft">ক্রম {{ bn($banner->sort_order) }}</span>
                    </div>
                    <div class="flex flex-1 flex-col gap-1 p-4">
                        <p class="break-words font-display font-bold text-leaf-900">{{ $banner->title }}</p>
                        @if ($banner->highlight)<p class="break-words text-sm font-semibold text-sun-600">{{ $banner->highlight }}</p>@endif
                        <p class="truncate text-xs text-ink/50" title="{{ $banner->link }}">লিংক: {{ $banner->link ?? '—' }}</p>
                        <div class="mt-auto flex justify-end gap-2 pt-3">
                            <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-outline btn-sm"><x-icon name="edit" class="size-4" /> সম্পাদনা</a>
                            <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" data-confirm="ব্যানারটি মুছে ফেলবেন?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    {{ $banners->links() }}
</x-layouts.admin>
