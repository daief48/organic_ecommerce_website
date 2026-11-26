@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 py-3 text-sm no-print" aria-label="পৃষ্ঠা">
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline btn-sm opacity-40">← আগের</span>
        @else
            <a class="btn btn-outline btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">← আগের</a>
        @endif
        <span class="text-ink/60">পৃষ্ঠা {{ bn($paginator->currentPage()) }}@if(method_exists($paginator, 'lastPage')) / {{ bn($paginator->lastPage()) }}@endif</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-outline btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">পরের →</a>
        @else
            <span class="btn btn-outline btn-sm opacity-40">পরের →</span>
        @endif
    </nav>
@endif
