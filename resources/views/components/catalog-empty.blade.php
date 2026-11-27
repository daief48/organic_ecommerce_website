{{-- <x-catalog-empty icon="box" title="কোনো ... পাওয়া যায়নি।">optional buttons</x-catalog-empty> --}}
@props(['title', 'icon' => 'box'])
<div {{ $attributes->merge(['class' => 'catalog-empty']) }}>
    <span class="catalog-empty-icon hexagon"><x-icon :name="$icon" class="size-7" /></span>
    <p class="font-semibold text-ink/60">{{ $title }}</p>
    @if (trim($slot))<div class="mt-1 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
