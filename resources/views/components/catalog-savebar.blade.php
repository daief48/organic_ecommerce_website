{{-- sticky cancel / save bar at the bottom of a form --}}
@props(['cancel'])
<div class="catalog-savebar no-print">
    <p class="mr-auto hidden items-center gap-2 text-xs font-medium text-ink/50 md:flex"><span class="text-clay-500">*</span> চিহ্নিত ঘরগুলো পূরণ করতেই হবে</p>
    <a href="{{ $cancel }}" class="btn btn-outline">বাতিল</a>
    <button class="btn btn-primary"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
</div>
