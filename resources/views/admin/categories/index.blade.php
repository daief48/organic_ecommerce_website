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

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ক্যাটাগরি</th><th>স্লাগ</th><th>পণ্য</th><th>ক্রম</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="flex min-w-48 items-center gap-3">
                                    <span class="catalog-thumb" style="background: {{ $category->color }}">
                                        @if ($category->image_url)<img src="{{ $category->image_url }}" alt="" class="size-full object-cover">@else{{ $category->emoji }}@endif
                                    </span>
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="min-w-0 font-semibold text-leaf-900 hover:text-leaf-600">{{ $category->name }}</a>
                                </div>
                            </td>
                            <td class="text-ink/60">{{ $category->slug }}</td>
                            <td><a href="{{ route('admin.products.index', ['category' => $category->id]) }}" class="badge badge-green whitespace-nowrap hover:bg-leaf-200">{{ bn($category->products_count) }}টি</a></td>
                            <td>{{ bn($category->sort_order) }}</td>
                            <td><span class="badge badge-dot {{ $category->is_active ? 'badge-green' : 'badge-gray' }}">{{ $category->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span></td>
                            <td>
                                <div class="catalog-actions">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-outline btn-sm" aria-label="সম্পাদনা" title="সম্পাদনা"><x-icon name="edit" class="size-4" /></a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="ক্যাটাগরিটি মুছে ফেলবেন?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-catalog-empty title="কোনো ক্যাটাগরি পাওয়া যায়নি।" icon="grid">
                                    @if ($filtered)
                                        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>
                                    @else
                                        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="size-4" /> নতুন ক্যাটাগরি</a>
                                    @endif
                                </x-catalog-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $categories->links() }}
</x-layouts.admin>
