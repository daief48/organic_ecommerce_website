<x-layouts.admin title="বার্তা">
    <div class="mb-5 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
        <x-ops-stat label="মোট বার্তা" :value="bn($totalCount)" icon="message" tone="sky" :href="route('admin.messages.index')" />
        <x-ops-stat label="অপঠিত বার্তা" :value="bn($unreadCount)" icon="mail" tone="sun" :href="route('admin.messages.index', ['filter' => 'unread'])" />
        <x-ops-stat label="পঠিত বার্তা" :value="bn($totalCount - $unreadCount)" icon="check" tone="leaf" class="col-span-2 xl:col-span-1" />
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <x-comm-head icon="mail" title="ইনবক্স" note="যোগাযোগ ফর্ম থেকে আসা বার্তা, নতুনগুলো আগে।" />
        <nav class="ops-tabs w-full sm:w-fit" aria-label="বার্তার ধরন">
            <a href="{{ route('admin.messages.index') }}" class="ops-tab {{ $unreadOnly ? '' : 'is-active' }}" @if(! $unreadOnly) aria-current="page" @endif>সব <b>{{ bn($totalCount) }}</b></a>
            <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="ops-tab {{ $unreadOnly ? 'is-active' : '' }}" @if($unreadOnly) aria-current="page" @endif>অপঠিত <b>{{ bn($unreadCount) }}</b></a>
        </nav>
    </div>

    @if ($messages->isEmpty())
        <div class="card">
            <x-ops-empty icon="message" title="কোনো বার্তা নেই।">
                @if ($unreadOnly && $totalCount)<a href="{{ route('admin.messages.index') }}" class="btn btn-outline btn-sm">সব বার্তা দেখুন</a>@endif
            </x-ops-empty>
        </div>
    @else
        <div class="comm-grid is-wide">
            @foreach ($messages as $message)
                <article @class(['card comm-card', 'is-new' => ! $message->is_read])>
                    <header class="comm-card-head">
                        <span class="comm-avatar" aria-hidden="true">{{ mb_substr($message->name, 0, 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="break-words font-bold leading-snug text-leaf-900">{{ $message->name }}</h3>
                            <p class="text-xs text-ink/50">{{ bn_date($message->created_at, true) }}</p>
                        </div>
                        @unless ($message->is_read)<span class="badge badge-dot badge-yellow shrink-0">নতুন</span>@endunless
                    </header>

                    <div class="comm-card-body">
                        <p class="comm-bubble whitespace-pre-line">{{ $message->message }}</p>
                        <div class="comm-contacts">
                            <a class="comm-contact" href="tel:{{ $message->phone }}"><x-icon name="phone" class="size-4" /> <span class="min-w-0 break-all">{{ $message->phone }}</span></a>
                            @if ($message->email)<a class="comm-contact" href="mailto:{{ $message->email }}"><x-icon name="mail" class="size-4" /> <span class="min-w-0 break-all">{{ $message->email }}</span></a>@endif
                        </div>
                    </div>

                    <footer class="comm-actions justify-end">
                        @unless ($message->is_read)
                            <form method="POST" action="{{ route('admin.messages.read', $message) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-outline btn-sm"><x-icon name="check" class="size-4" /> পঠিত</button>
                            </form>
                        @endunless
                        <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="বার্তাটি মুছে ফেলবেন?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm"><x-icon name="trash" class="size-4" /> মুছুন</button>
                        </form>
                    </footer>
                </article>
            @endforeach
        </div>
    @endif
    {{ $messages->links() }}
</x-layouts.admin>
