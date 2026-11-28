{{-- section head: <x-comm-head icon="star" title="..." note="..." /> --}}
@props(['title', 'icon', 'note' => null])
<div {{ $attributes->merge(['class' => 'pform-title']) }}>
    <span class="pform-icon" aria-hidden="true"><x-icon :name="$icon" class="size-5" /></span>
    <div class="min-w-0">
        <h2 class="font-bold text-leaf-900">{{ $title }}</h2>
        @if ($note)<p class="text-xs text-ink/55">{{ $note }}</p>@endif
    </div>
</div>
