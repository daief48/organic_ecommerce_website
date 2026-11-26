<x-layouts.admin title="বার্তা">
    <div class="mb-4 flex gap-2">
        <a href="{{ route('admin.messages.index') }}" class="btn btn-sm {{ $unreadOnly ? 'btn-outline' : 'btn-primary' }}">সব</a>
        <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="btn btn-sm {{ $unreadOnly ? 'btn-primary' : 'btn-outline' }}">অপঠিত ({{ bn($unreadCount) }})</a>
    </div>

    <div class="space-y-4">
        @forelse ($messages as $message)
            <article class="card card-body {{ $message->is_read ? '' : 'border-l-4 !border-l-sun-400' }}">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h2 class="font-bold">{{ $message->name }}</h2>
                    @unless ($message->is_read)<span class="badge badge-yellow">নতুন</span>@endunless
                    <span class="ml-auto text-xs text-ink/50">{{ bn_date($message->created_at, true) }}</span>
                </div>
                <p class="mt-1 text-sm">
                    <a class="text-leaf-700 underline" href="tel:{{ $message->phone }}">{{ $message->phone }}</a>
                    @if ($message->email) · <a class="break-all text-leaf-700 underline" href="mailto:{{ $message->email }}">{{ $message->email }}</a>@endif
                </p>
                <p class="mt-3 whitespace-pre-line break-words text-sm">{{ $message->message }}</p>
                <div class="mt-4 flex justify-end gap-2">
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
            <div class="card card-body text-center text-ink/50">কোনো বার্তা নেই।</div>
        @endforelse
    </div>
    {{ $messages->links() }}
</x-layouts.admin>
