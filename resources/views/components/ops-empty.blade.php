{{-- empty state: <x-ops-empty icon="bag" title="..."> optional extra line or buttons </x-ops-empty> --}}
@props(['title', 'icon' => 'search'])
<div {{ $attributes->merge(['class' => 'ops-empty flex flex-col items-center px-4 py-10 text-center']) }}>
    <span class="hexagon grid size-16 place-items-center bg-sun-100 text-sun-600"><x-icon :name="$icon" class="size-7" /></span>
    <p class="mt-3 font-semibold text-leaf-900">{{ $title }}</p>
    @if ($slot->isNotEmpty())<div class="mt-2 text-sm text-ink/55">{{ $slot }}</div>@endif
</div>
