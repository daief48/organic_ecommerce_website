@php $filtered = request()->anyFilled(['q', 'status', 'rating']); @endphp
<x-layouts.admin title="গ্রাহকের মতামত">
    <div class="mb-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ops-stat label="মোট মতামত" :value="bn($stats['total'])" icon="message" tone="sky" :href="route('admin.reviews.index')" />
        <x-ops-stat label="অপেক্ষমাণ" :value="bn($pendingCount)" icon="shield" tone="sun" :href="route('admin.reviews.index', ['status' => 'pending'])" :active="request('status') === 'pending'" />
        <x-ops-stat label="অনুমোদিত" :value="bn($stats['total'] - $pendingCount)" icon="check" tone="leaf" :href="route('admin.reviews.index', ['status' => 'approved'])" :active="request('status') === 'approved'" />
        <x-ops-stat label="গড় রেটিং" :value="$stats['average'] === null ? '—' : bn(number_format($stats['average'], 1)).' ★'" icon="star" tone="sun" hint="অনুমোদিত মতামত থেকে" />
    </div>

    @if ($pendingCount)
        <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="comm-alert mb-4">
            <x-icon name="star" /> <span class="min-w-0 flex-1">{{ bn($pendingCount) }}টি মতামত অনুমোদনের অপেক্ষায় আছে।</span> <x-icon name="arrow" class="size-4" />
        </a>
    @endif

    @if ($ratingCounts->sum())
        <section class="card card-body mb-5">
            <x-comm-head icon="chart" title="রেটিং বিশ্লেষণ" note="অনুমোদিত মতামত। কোনো সারিতে চাপলে সেই রেটিংয়ের মতামত দেখা যায়।" />
            <ul class="comm-bars mt-4">
                @for ($i = 5; $i >= 1; $i--)
                    @php
                        $count = (int) ($ratingCounts[$i] ?? 0);
                        $current = (string) request('rating') === (string) $i && request('status') === 'approved';
                    @endphp
                    <li>
                        <a href="{{ route('admin.reviews.index', ['status' => 'approved', 'rating' => $i]) }}" @class(['comm-bar', 'is-active' => $current]) @if ($current) aria-current="true" @endif>
                            <span class="comm-bar-label">{{ bn($i) }} <span class="text-sun-400" aria-hidden="true">★</span><span class="sr-only">তারকা</span></span>
                            <span class="comm-bar-track" aria-hidden="true"><span style="width: {{ round($count / $ratingCounts->sum() * 100, 1) }}%"></span></span>
                            <span class="comm-bar-count">{{ bn($count) }}<span class="sr-only">টি</span></span>
                        </a>
                    </li>
                @endfor
            </ul>
        </section>
    @endif

    <form method="GET" class="card card-body mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_12rem_10rem_auto]">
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

    <div class="catalog-listhead">
        <p>{{ bn($reviews->total()) }}টি মতামত</p>
        @if ($filtered)<a href="{{ route('admin.reviews.index') }}" class="catalog-reset"><x-icon name="close" class="size-3.5" /> ফিল্টার মুছুন</a>@endif
    </div>

    @if ($reviews->isEmpty())
        <div class="card">
            <x-ops-empty icon="star" title="কোনো মতামত পাওয়া যায়নি।">
                @if ($filtered)<a href="{{ route('admin.reviews.index') }}" class="btn btn-outline btn-sm">ফিল্টার মুছুন</a>@endif
            </x-ops-empty>
        </div>
    @else
        <div class="comm-grid">
            @foreach ($reviews as $review)
                <article @class(['card comm-card', 'is-new' => ! $review->is_approved])>
                    <header class="comm-card-head">
                        <span class="comm-avatar" aria-hidden="true">{{ mb_substr($review->user?->name ?? '?', 0, 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="break-words font-bold leading-snug text-leaf-900">{{ $review->user?->name }}</h3>
                            <p class="text-xs text-ink/50">{{ bn_date($review->created_at) }}</p>
                        </div>
                        <span class="badge badge-dot shrink-0 {{ $review->is_approved ? 'badge-green' : 'badge-yellow' }}">{{ $review->is_approved ? 'অনুমোদিত' : 'অপেক্ষমাণ' }}</span>
                    </header>

                    <div class="comm-card-body">
                        @if ($review->product)
                            <a href="{{ route('admin.products.edit', $review->product) }}" class="comm-product"><x-icon name="box" class="size-4" /> <span class="min-w-0 break-words">{{ $review->product->name }}</span></a>
                        @endif
                        <p class="comm-stars" role="img" aria-label="{{ bn($review->rating) }} তারকা">{{ str_repeat('★', $review->rating) }}<span>{{ str_repeat('★', max(0, 5 - $review->rating)) }}</span></p>
                        <p @class(['comm-bubble', 'text-ink/40' => ! $review->comment])>{{ $review->comment ?: '—' }}</p>
                    </div>

                    <footer class="comm-actions">
                        <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="flex-1">
                            @csrf @method('PATCH')
                            <input type="hidden" name="approved" value="{{ $review->is_approved ? 0 : 1 }}">
                            <button class="btn btn-sm w-full {{ $review->is_approved ? 'btn-outline' : 'btn-primary' }}">
                                <x-icon :name="$review->is_approved ? 'eye-off' : 'check'" class="size-4" /> {{ $review->is_approved ? 'লুকান' : 'অনুমোদন' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" data-confirm="মতামতটি মুছে ফেলবেন?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" aria-label="মুছুন" title="মুছুন"><x-icon name="trash" class="size-4" /></button>
                        </form>
                    </footer>
                </article>
            @endforeach
        </div>
    @endif
    {{ $reviews->links() }}
</x-layouts.admin>
