@php $filtered = request()->anyFilled(['q', 'status']); @endphp
<x-layouts.admin title="ক্যাটাগরি">
    <x-slot:actions>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন ক্যাটাগরি</a>
    </x-slot:actions>

    <div class="catalog-stats">
        <x-catalog-stat label="মোট ক্যাটাগরি" :value="bn($stats['total'])" icon="grid" :href="route('admin.categories.index')" :current="! $filtered" />
        <x-catalog-stat label="সক্রিয়" :value="bn($stats['active'])" icon="check" :href="route('admin.categories.index', ['status' => 'active'])" :current="request('status') === 'active'" />
        <x-catalog-stat label="নিষ্ক্রিয়" :value="bn($stats['total'] - $stats['active'])" icon="close" tone="gray" :href="route('admin.categories.index', ['status' => 'inactive'])" :current="request('status') === 'inactive'" />
        <x-catalog-stat label="মোট পণ্য" :value="bn($stats['products'])" icon="box" tone="sun" :href="route('admin.products.index')" />
    </div>

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="নাম বা স্লাগ দিয়ে খুঁজুন" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            <option value="active" @selected(request('status') === 'active')>সক্রিয়</option>
            <option value="inactive" @selected(request('status') === 'inactive')>নিষ্ক্রিয়</option>
        </select>
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="catalog-listhead">
        <p>{{ bn($categories->total()) }}টি ক্যাটাগরি</p>
        @if ($filtered)<a href="{{ route('admin.categories.index') }}" class="catalog-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    @if ($categories->isEmpty())
        <div class="card">
            <x-catalog-empty title="কোনো ক্যাটাগরি পাওয়া যায়নি।" icon="grid">
                @if ($filtered)
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>
                @else
                    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন ক্যাটাগরি</a>
                @endif
            </x-catalog-empty>
        </div>
    @else
        <div class="cat-grid">
            @foreach ($categories as $category)
                <article @class(['card cat-card', 'is-off' => ! $category->is_active])>
                    <a href="{{ route('admin.categories.edit', $category) }}" class="cat-cover" style="background-color: {{ $category->color }}" tabindex="-1" aria-hidden="true">
                        @if ($category->image_url)
                            <img src="{{ $category->image_url }}" alt="" loading="lazy">
                        @else
                            <span class="text-6xl">{{ $category->emoji }}</span>
                        @endif
                    </a>
                    <span class="cat-order" title="প্রদর্শনের ক্রম">ক্রম {{ bn($category->sort_order) }}</span>
                    <span class="cat-state badge badge-dot {{ $category->is_active ? 'badge-green' : 'badge-gray' }}">{{ $category->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>

                    <div class="cat-body">
                        <span class="cat-emoji" style="background: {{ $category->color }}" aria-hidden="true">{{ $category->emoji }}</span>
                        <h3 class="mt-2 font-bold leading-snug text-leaf-900"><a href="{{ route('admin.categories.edit', $category) }}" class="hover:text-leaf-600">{{ $category->name }}</a></h3>
                        <p class="break-all text-xs text-ink/45">/{{ $category->slug }}</p>
                        @if ($category->description)<p class="cat-text">{{ $category->description }}</p>@endif
                        <a href="{{ route('admin.products.index', ['category' => $category->id]) }}" class="cat-count"><x-icon name="box" class="size-4" /> {{ bn($category->products_count) }}টি পণ্য <x-icon name="arrow" class="ml-auto size-4" /></a>
                    </div>

                    <div class="cat-actions">
                        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-primary btn-sm flex-1"><x-icon name="edit" class="size-4" /> সম্পাদনা</a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="ক্যাটাগরিটি মুছে ফেলবেন?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
    {{ $categories->links() }}
</x-layouts.admin>
