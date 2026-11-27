<x-layouts.admin title="গ্রাহকের মতামত">
    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="মোট মতামত" :value="bn($stats['total'])" icon="message" tone="sky" :href="route('admin.reviews.index')" />
        <x-ops-stat label="অপেক্ষমাণ" :value="bn($pendingCount)" icon="shield" tone="sun" :href="route('admin.reviews.index', ['status' => 'pending'])" :active="request('status') === 'pending'" />
        <x-ops-stat label="অনুমোদিত" :value="bn($stats['total'] - $pendingCount)" icon="check" tone="leaf" :href="route('admin.reviews.index', ['status' => 'approved'])" :active="request('status') === 'approved'" />
        <x-ops-stat label="গড় রেটিং" :value="$stats['average'] === null ? '—' : bn(number_format($stats['average'], 1)).' ★'" icon="star" tone="sun" hint="অনুমোদিত মতামত থেকে" />
    </div>

    @if ($pendingCount)
        <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="mb-4 flex items-center gap-3 rounded-2xl border border-sun-300/60 bg-sun-100 px-4 py-3 text-sm font-semibold text-sun-600 transition hover:-translate-y-0.5">
            <x-icon name="star" /> <span class="flex-1">{{ bn($pendingCount) }}টি মতামত অনুমোদনের অপেক্ষায় আছে।</span> <x-icon name="arrow" class="size-4" />
        </a>
    @endif

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-[1fr_12rem_10rem_auto]">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="পণ্য, গ্রাহক বা মন্তব্য" aria-label="খুঁজুন">
        <select class="input" name="status" aria-label="অবস্থা">
            <option value="">সব অবস্থা</option>
            <option value="pending" @selected(request('status') === 'pending')>অপেক্ষমাণ</option>
            <option value="approved" @selected(request('status') === 'approved')>অনুমোদিত</option>
        </select>
        <select class="input" name="rating" aria-label="রেটিং">
            <option value="">সব রেটিং</option>
            @for ($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected((string) request('rating') === (string) $i)>{{ bn($i) }} তারকা</option>
            @endfor
        </select>
        <button class="btn btn-primary"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>পণ্য ও গ্রাহক</th><th>রেটিং</th><th>মন্তব্য</th><th>তারিখ</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>
                                <span class="ops-person">
                                    <span class="ops-avatar" aria-hidden="true">{{ mb_substr($review->user?->name ?? '?', 0, 1) }}</span>
                                    <span class="min-w-0 leading-tight sm:min-w-36">
                                        <span class="block font-semibold">{{ $review->product?->name }}</span>
                                        <span class="block text-xs text-ink/50">{{ $review->user?->name }}</span>
                                    </span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-base text-sun-400" aria-label="{{ bn($review->rating) }} তারকা">{{ str_repeat('★', $review->rating) }}<span class="text-ink/15">{{ str_repeat('★', max(0, 5 - $review->rating)) }}</span></td>
                            <td class="break-words text-ink/70 xl:min-w-64">{{ $review->comment ?: '—' }}</td>
                            <td class="whitespace-nowrap text-ink/60">{{ bn_date($review->created_at) }}</td>
                            <td class="whitespace-nowrap"><span class="badge badge-dot {{ $review->is_approved ? 'badge-green' : 'badge-yellow' }}">{{ $review->is_approved ? 'অনুমোদিত' : 'অপেক্ষমাণ' }}</span></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm whitespace-nowrap {{ $review->is_approved ? 'btn-outline' : 'btn-primary' }}">{{ $review->is_approved ? 'লুকান' : 'অনুমোদন' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" data-confirm="মতামতটি মুছে ফেলবেন?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ops-empty icon="star" title="কোনো মতামত পাওয়া যায়নি।" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $reviews->links() }}
</x-layouts.admin>
