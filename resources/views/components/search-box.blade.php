{{-- Product search with a suggestion dropdown (Alpine "search" in app.js). Without JS it is a plain search form. --}}
<div {{ $attributes->merge(['class' => 'relative']) }} x-data="search('{{ route('search.suggest') }}')" @click.outside="show = false" @focusout="if (! $el.contains($event.relatedTarget)) show = false">
    <form action="{{ route('products.index') }}">
        <input x-ref="input" x-model="term" type="search" name="q" value="{{ is_string($q = request('q')) ? $q : '' }}" placeholder="পণ্য খুঁজুন..." autocomplete="off" aria-label="পণ্য খুঁজুন" class="input rounded-full pr-10"
               @focus="focus()" @input="type()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter="go($event)" @keydown.escape.prevent="show = false">
        <button class="absolute right-3 top-1/2 -translate-y-1/2 text-leaf-600" aria-label="খুঁজুন"><x-icon name="search" class="size-4" /></button>
    </form>

    {{-- mousedown.prevent keeps focus in the input, so Safari does not close the list before the click lands --}}
    <div x-show="show && loaded !== null" x-cloak x-transition.opacity @mousedown.prevent
         class="absolute right-0 top-full z-50 mt-2 max-h-[60vh] w-full min-w-72 overflow-y-auto rounded-2xl border border-leaf-100 bg-white p-2 text-left shadow-lift">
        <div x-show="categories.length">
            <p class="px-2 pb-1.5 pt-1 text-xs font-bold text-ink/40">বিভাগ</p>
            <div class="flex flex-wrap gap-1.5 px-2 pb-2">
                <template x-for="(category, i) in categories" :key="category.url">
                    <a :href="category.url" x-text="category.name" class="rounded-full border border-leaf-200 px-3 py-1 text-xs font-semibold text-leaf-800 hover:bg-leaf-100" :class="active === i && 'bg-leaf-100'"></a>
                </template>
            </div>
        </div>

        <div x-show="products.length">
            <p class="px-2 pb-1 pt-1 text-xs font-bold text-ink/40" x-text="loaded ? 'পণ্য' : 'জনপ্রিয় পণ্য'"></p>
            <template x-for="(product, i) in products" :key="product.url">
                <a :href="product.url" class="flex items-center gap-3 rounded-xl p-2 hover:bg-leaf-50" :class="active === categories.length + i && 'bg-leaf-50'">
                    <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-xl text-xl" :style="`background:${product.color}`">
                        <template x-if="product.image"><img :src="product.image" alt="" class="size-full object-cover"></template>
                        <template x-if="! product.image"><span x-text="product.emoji" aria-hidden="true"></span></template>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold text-ink" x-text="product.name"></span>
                        <span class="block text-xs font-medium text-leaf-600" x-text="product.price"></span>
                    </span>
                </a>
            </template>
        </div>

        <p x-show="! products.length && ! categories.length" class="px-2 py-3 text-center text-sm text-ink/50">কিছু পাওয়া যায়নি</p>
    </div>
</div>
