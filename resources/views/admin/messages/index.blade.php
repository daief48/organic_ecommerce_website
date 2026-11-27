<x-layouts.admin title="বার্তা">
    <nav class="ops-tabs mb-5 w-fit" aria-label="বার্তার ধরন">
        <a href="{{ route('admin.messages.index') }}" class="ops-tab {{ $unreadOnly ? '' : 'is-active' }}" @if(! $unreadOnly) aria-current="page" @endif>সব <b>{{ bn($totalCount) }}</b></a>
        <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="ops-tab {{ $unreadOnly ? 'is-active' : '' }}" @if($unreadOnly) aria-current="page" @endif>অপঠিত <b>{{ bn($unreadCount) }}</b></a>
    </nav>

    <div class="grid items-start gap-4 xl:grid-cols-2">
        @forelse ($messages as $message)
            <article class="card card-body relative min-w-0 overflow-hidden {{ $message->is_read ? '' : 'ops-unread' }}">
                <div class="ops-person">
                    <span class="ops-avatar" aria-hidden="true">{{ mb_substr($message->name, 0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="min-w-0 break-words font-bold text-leaf-900">{{ $message->name }}</h2>
                            @unless ($message->is_read)<span class="badge badge-dot badge-yellow">নতুন</span>@endunless
                        </div>
                        <p class="text-xs text-ink/50">{{ bn_date($message->created_at, true) }}</p>
                    </div>
                </div>
                <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <a class="inline-flex items-center gap-1.5 font-semibold text-leaf-700 underline" href="tel:{{ $message->phone }}"><x-icon name="phone" class="size-4" /> {{ $message->phone }}</a>
                    @if ($message->email)<a class="inline-flex min-w-0 items-center gap-1.5 text-leaf-700 underline" href="mailto:{{ $message->email }}"><x-icon name="mail" class="size-4" /> <span class="min-w-0 break-all">{{ $message->email }}</span></a>@endif
                </p>
                <p class="mt-3 whitespace-pre-line break-words rounded-2xl rounded-tl-md bg-leaf-50/80 px-4 py-3 text-sm">{{ $message->message }}</p>
                <div class="mt-4 flex flex-wrap justify-end gap-2">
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
                </div>
            </article>
        @empty
            <div class="card xl:col-span-2"><x-ops-empty icon="message" title="কোনো বার্তা নেই।" /></div>
        @endforelse
    </div>
    {{ $messages->links() }}
</x-layouts.admin>
