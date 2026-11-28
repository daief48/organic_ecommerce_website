<x-layouts.admin title="ব্লক করা নম্বর">
    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
        <x-ops-stat label="মোট ব্লক করা নম্বর" :value="bn($stats['total'])" icon="lock" tone="clay" />
        <x-ops-stat label="নতুন ব্লক" :value="bn($stats['recent'])" icon="shield" tone="sun" hint="গত ৩০ দিনে যোগ হয়েছে" />
        <x-ops-stat label="এসব নম্বরের অর্ডার" :value="bn($stats['orders'])" icon="bag" tone="sky" hint="আগের ও পরের সব অর্ডার" class="max-sm:col-span-2" />
    </div>

    <div class="mb-5 flex gap-3 rounded-2xl bg-sun-100/60 px-4 py-3 text-sm text-ink/75">
        <x-icon name="shield" class="mt-0.5 size-5 text-sun-600" />
        <p class="min-w-0">ব্লক করা নম্বর থেকে ক্যাশ অন ডেলিভারিতে অর্ডার করা যায় না। তবে বিকাশ বা নগদে পুরো টাকা দিয়ে অর্ডার করা যায় (দোকানের বিকাশ বা নগদ নম্বর দেওয়া না থাকলে অনলাইনে অর্ডারই নেওয়া হয় না)। আগের অর্ডারগুলোতে কোনো পরিবর্তন হয় না।</p>
    </div>

    <div class="people-split">
        <div class="people-side min-w-0">
            <form method="POST" action="{{ route('admin.blocked.store') }}" class="card card-body people-blockform">
                @csrf
                <div class="ops-section-title">
                    <span class="people-lock"><x-icon name="lock" /></span>
                    <div class="min-w-0">
                        <h2 class="font-bold text-leaf-900">নম্বর ব্লক করুন</h2>
                        <p class="text-xs text-ink/50">মোবাইল নম্বর দিন, চাইলে কারণও লিখুন।</p>
                    </div>
                </div>
                <div class="mt-4 grid items-start gap-4 sm:grid-cols-[14rem_minmax(0,1fr)] xl:grid-cols-1">
                    <x-field name="phone" type="tel" label="মোবাইল নম্বর" placeholder="01XXXXXXXXX" maxlength="20" required />
                    <x-field name="reason" label="কারণ" placeholder="যেমন: বারবার পার্সেল ফেরত দিয়েছেন" maxlength="200" hint="শুধু কর্মীরা দেখবেন। আগে থেকে ব্লক করা নম্বরে নতুন কারণ লিখলে আগেরটি বদলে যাবে।" />
                </div>
                <div class="mt-4 flex justify-end">
                    <button class="btn btn-primary max-sm:w-full xl:w-full"><x-icon name="lock" class="size-4" /> ব্লক করুন</button>
                </div>
            </form>
        </div>

        <div class="min-w-0">
            <form method="GET" action="{{ route('admin.blocked.index') }}" class="card people-search">
                <input type="search" name="q" value="{{ $q }}" class="input" placeholder="মোবাইল নম্বর" aria-label="ব্লক করা নম্বর খুঁজুন">
                <button class="btn btn-primary"><x-icon name="search" class="size-4" /> খুঁজুন</button>
                @if ($q !== '')<a href="{{ route('admin.blocked.index') }}" class="btn btn-outline">সব দেখুন</a>@endif
            </form>

            <div class="people-listhead">
                <h2 class="admin-heading">ব্লক তালিকা</h2>
                <span class="badge badge-red">{{ bn($phones->total()) }}টি নম্বর</span>
            </div>

            @if ($phones->isEmpty())
                <div class="card">
                    <x-ops-empty icon="shield" :title="$q === '' ? 'কোনো নম্বর ব্লক করা নেই।' : 'এই নম্বরটি ব্লক তালিকায় নেই।'" />
                </div>
            @else
                <div class="people-grid">
                    @foreach ($phones as $blocked)
                        @php $orderCount = (int) ($orderCounts[$blocked->phone] ?? 0); @endphp
                        <article class="card people-card is-blocked">
                            <div class="people-top">
                                <span class="people-lock" aria-hidden="true"><x-icon name="lock" /></span>
                                <div class="min-w-0">
                                    <h3><a class="people-number" href="tel:{{ $blocked->phone }}">{{ $blocked->phone }}</a></h3>
                                    <p class="people-sub">{{ bn_date($blocked->created_at) }}</p>
                                </div>
                            </div>

                            <p class="people-reason"><small>কারণ</small>{{ $blocked->reason ?: '—' }}</p>
                            <p class="people-sub flex items-center gap-1.5"><x-icon name="user" class="size-3.5" /> <span class="min-w-0">ব্লক করেছেন: {{ $blocked->user?->name ?? '—' }}</span></p>

                            <div class="people-foot">
                                @if ($orderCount)
                                    <a class="people-link" href="{{ route('admin.orders.index', ['q' => $blocked->phone]) }}"><x-icon name="bag" class="size-4" /> {{ bn($orderCount) }}টি অর্ডার</a>
                                @else
                                    <span class="people-link is-none">কোনো অর্ডার নেই</span>
                                @endif
                                <form method="POST" action="{{ route('admin.blocked.destroy', $blocked) }}" data-confirm="{{ $blocked->phone }} নম্বরটি আনব্লক করবেন?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline btn-sm whitespace-nowrap"><x-icon name="check" class="size-4" /> আনব্লক</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
            {{ $phones->links() }}
        </div>
    </div>
</x-layouts.admin>
