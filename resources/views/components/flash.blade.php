<div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 no-print">
    @foreach (['success' => 'bg-leaf-800', 'error' => 'bg-clay-600'] as $type => $bg)
        @if (session($type))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition
                 class="pointer-events-auto flex max-w-md items-center gap-3 rounded-2xl {{ $bg }} px-5 py-3 text-sm font-medium text-white shadow-lift" role="status">
                <span>{{ session($type) }}</span>
                <button type="button" @click="show = false" aria-label="বন্ধ করুন"><x-icon name="close" class="size-4" /></button>
            </div>
        @endif
    @endforeach
</div>
