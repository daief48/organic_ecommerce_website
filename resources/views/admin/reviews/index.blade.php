<x-layouts.admin title="গ্রাহকের মতামত">
    @if ($pendingCount)
        <p class="mb-4 text-sm font-semibold text-sun-600">{{ bn($pendingCount) }}টি মতামত অনুমোদনের অপেক্ষায় আছে।</p>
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
        <button class="btn btn-outline"><x-icon name="search" class="size-4" /> খুঁজুন</button>
    </form>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>পণ্য ও গ্রাহক</th><th>রেটিং</th><th>মন্তব্য</th><th>তারিখ</th><th>অবস্থা</th><th class="text-right">কাজ</th></tr></thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td><p class="min-w-44 font-semibold">{{ $review->product?->name }}</p><p class="text-xs text-ink/50">{{ $review->user?->name }}</p></td>
                            <td class="whitespace-nowrap text-sun-400" aria-label="{{ bn($review->rating) }} তারকা">{{ str_repeat('★', $review->rating) }}<span class="text-ink/15">{{ str_repeat('★', max(0, 5 - $review->rating)) }}</span></td>
                            <td class="min-w-64 text-ink/70">{{ $review->comment ?: '—' }}</td>
                            <td class="whitespace-nowrap text-ink/60">{{ bn_date($review->created_at) }}</td>
                            <td class="whitespace-nowrap"><span class="badge {{ $review->is_approved ? 'badge-green' : 'badge-yellow' }}">{{ $review->is_approved ? 'অনুমোদিত' : 'অপেক্ষমাণ' }}</span></td>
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
                        <tr><td colspan="6" class="py-10 text-center text-ink/50">কোনো মতামত পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $reviews->links() }}
</x-layouts.admin>
