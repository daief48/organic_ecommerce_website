{{-- file input with preview; shows the newly picked file before saving --}}
@props(['name', 'label', 'url' => null, 'removeName', 'removeLabel' => 'ছবি মুছুন', 'alt' => '', 'wide' => false, 'link' => false])
<div x-data="{
        picked: null,
        pick(event) {
            if (event.target.type !== 'file') return;
            if (this.picked) URL.revokeObjectURL(this.picked);
            this.picked = event.target.files[0] ? URL.createObjectURL(event.target.files[0]) : null;
        },
     }" @change="pick($event)" class="space-y-3">
    <div class="catalog-drop {{ $wide ? 'is-wide' : '' }}">
        <span class="flex flex-col items-center gap-1 text-xs font-semibold"><x-icon name="image" class="size-8" /> ছবি নেই</span>
        @if ($url)
            @if ($link)
                <a href="{{ $url }}" target="_blank" rel="noopener" x-show="!picked" class="absolute inset-0"><img src="{{ $url }}" alt="{{ $alt }}"></a>
            @else
                <img src="{{ $url }}" alt="{{ $alt }}" x-show="!picked">
            @endif
        @endif
        <template x-if="picked"><img :src="picked" alt=""></template>
    </div>
    <x-field :name="$name" :label="$label" type="file" accept=".jpg,.jpeg,.png,.webp" hint="jpg, png বা webp — সর্বোচ্চ ২ MB" class="catalog-file" />
    @if ($url)
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="{{ $removeName }}" value="1"> {{ $removeLabel }}</label>
    @endif
</div>
