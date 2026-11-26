{{-- $rating (0-5) --}}
<span class="inline-flex items-center gap-0.5" role="img" aria-label="৫ এর মধ্যে {{ bn($rating) }} রেটিং">
    @for ($i = 1; $i <= 5; $i++)
        <x-icon name="star" class="size-4 {{ $i <= round($rating) ? 'fill-current text-sun-400' : 'text-leaf-200' }}" />
    @endfor
</span>
