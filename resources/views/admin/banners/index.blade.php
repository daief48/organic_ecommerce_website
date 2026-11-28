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

    @if ($stats['total'] > 0 && $stats['active'] === 0)
        <p class="mkt-warning" role="status"><x-icon name="image" class="size-4" /> কোনো সক্রিয় ব্যানার নেই, তাই হোম পেজে আগে থেকে ঠিক করা সাধারণ ব্যানারটি দেখাচ্ছে।</p>
    @endif

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="শিরোনাম দিয়ে খুঁজুন" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            <option value="active" @selected(request('status') === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(request('status') === 'inactive')>নিষ্ক্রিয়</option>
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="mkt-listhead">
        <p>{{ bn($banners->total()) }}টি ব্যানার · ক্রম অনুযায়ী সাজানো</p>
        @if ($filtered)<a href="{{ route('admin.banners.index') }}" class="mkt-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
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
        <div class="mkt-grid mkt-grid-wide">
            @foreach ($banners as $banner)
                <article @class(['card mkt-card', 'is-off' => ! $banner->is_active])>
                    <div class="mkt-art hero-forest">
                        @if ($banner->image_url)
                            <img src="{{ $banner->image_url }}" alt="" loading="lazy">
                        @else
                            <span class="dot-grid absolute inset-0"></span>
                            <x-icon name="image" class="size-10 text-white/60" />
                        @endif
                        <span class="mkt-order">ক্রম {{ bn($banner->sort_order) }}</span>
                        <span class="mkt-art-state badge badge-dot {{ $banner->is_active ? 'badge-green' : 'badge-gray' }}">{{ $banner->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                    </div>

                    <div class="mkt-body">
                        <h3 class="break-words font-display font-bold leading-snug text-leaf-900"><a href="{{ route('admin.banners.edit', $banner) }}" class="hover:text-leaf-600">{{ $banner->title }}</a></h3>
                        @if ($banner->highlight)<p class="break-words text-sm font-semibold text-sun-600">{{ $banner->highlight }}</p>@endif
                        @if ($banner->subtitle)<p class="mkt-clamp">{{ $banner->subtitle }}</p>@endif
                        <div class="mkt-link">
                            @if ($banner->button_text)<span class="badge badge-yellow max-w-full break-words">{{ $banner->button_text }}</span>@endif
                            <p class="min-w-0 flex-1 truncate" title="{{ $banner->link }}">লিংক: {{ $banner->link ?? '—' }}</p>
                        </div>
                    </div>

                    <div class="mkt-actions">
                        <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-outline btn-sm flex-1"><x-icon name="edit" class="size-4" /> সম্পাদনা</a>
                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" data-confirm="ব্যানারটি মুছে ফেলবেন?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    {{ $banners->links() }}
</x-layouts.admin>
