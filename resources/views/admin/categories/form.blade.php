<x-layouts.admin :title="$category->exists ? 'ক্যাটাগরি সম্পাদনা' : 'নতুন ক্যাটাগরি'">
    <x-slot:actions>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline btn-sm">← ক্যাটাগরি তালিকা</a>
    </x-slot:actions>

    <form method="POST" enctype="multipart/form-data" class="mx-auto max-w-6xl"
          action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
          x-data="{ look: {{ Illuminate\Support\Js::from(['name' => (string) old('name', $category->name), 'emoji' => (string) old('emoji', $category->emoji), 'color' => (string) old('color', $category->color)]) }} }"
          @input="if ($event.target.name in look) look[$event.target.name] = $event.target.value">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
            <div class="relative flex flex-wrap items-center gap-4 lg:pr-16">
                <span class="pform-hero-photo grid place-items-center text-4xl" style="background: {{ old('color', $category->color) }}" :style="`background: ${look.color}`" aria-hidden="true" x-text="look.emoji">{{ old('emoji', $category->emoji) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="break-words font-display text-xl sm:text-2xl">{{ $category->exists ? $category->name : 'নতুন ক্যাটাগরি যোগ করুন' }}</p>
                    <p class="mt-1 text-sm text-leaf-100/75">{{ $category->exists ? bn($category->products()->count()).'টি পণ্য এই ক্যাটাগরিতে' : 'নাম আর একটি ছবি দিলেই ক্যাটাগরিটি তৈরি।' }}</p>
                </div>
                @if ($category->exists)
                    <a href="{{ route('admin.products.index', ['category' => $category->id]) }}" class="btn btn-accent"><x-icon name="box" class="size-4" /> পণ্যগুলো দেখুন</a>
                @endif
            </div>
        </section>

        <div class="catalog-layout">
            <div class="space-y-5">
                <section class="card card-body space-y-5">
                    <div class="catalog-section-head">
                        <div class="pform-title">
                            <span class="pform-icon" aria-hidden="true"><x-icon name="edit" class="size-5" /></span>
                            <div class="min-w-0"><h2 class="font-bold text-leaf-900">সাধারণ তথ্য</h2><p class="text-xs text-ink/55">দোকানে এই নাম আর বিবরণ দেখা যায়।</p></div>
                        </div>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="name" label="নাম" :value="$category->name" required maxlength="150" />
                        <x-field name="slug" label="স্লাগ (ঐচ্ছিক)" :value="$category->slug" hint="খালি রাখলে স্বয়ংক্রিয়ভাবে তৈরি হবে। ইংরেজি অক্ষর ব্যবহার করুন।" />
                    </div>
                    <x-field name="description" label="বিবরণ" type="textarea" :value="$category->description" maxlength="500" />
                </section>

                <section class="card card-body space-y-5">
                    <div class="catalog-section-head">
                        <div class="pform-title">
                            <span class="pform-icon" aria-hidden="true"><x-icon name="star" class="size-5" /></span>
                            <div class="min-w-0"><h2 class="font-bold text-leaf-900">চেহারা ও প্রদর্শন</h2><p class="text-xs text-ink/55">ইমোজি, রং আর কোথায় বসবে।</p></div>
                        </div>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-field name="emoji" label="ইমোজি" :value="$category->emoji" maxlength="16" />
                        <x-field name="color" label="পটভূমির রং" type="color" :value="$category->color" class="h-11 !p-1" />
                        <x-field name="sort_order" label="প্রদর্শনের ক্রম" type="number" :value="$category->sort_order" min="0" />
                    </div>
                    <div class="space-y-3">
                        <div>
                            <p class="label">ঝটপট ইমোজি</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach (['🍯', '🐝', '🥭', '🥬', '🌾', '🌶️', '🥜', '🥛', '🌿', '🫙'] as $pick)
                                    <button type="button" class="cat-pick" :class="look.emoji === '{{ $pick }}' && 'is-on'" aria-label="ইমোজি {{ $pick }}"
                                            @click="const i = $root.querySelector('[name=emoji]'); i.value = '{{ $pick }}'; i.dispatchEvent(new Event('input', { bubbles: true }))">{{ $pick }}</button>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <p class="label">ঝটপট রং</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach (['#fdf1d3', '#fde4cf', '#fbe0e0', '#e4f0e0', '#d9ece6', '#e0ecf8', '#ebe4f6', '#f1ece2'] as $pick)
                                    <button type="button" class="cat-swatch" style="background: {{ $pick }}" :class="look.color.toLowerCase() === '{{ $pick }}' && 'is-on'" aria-label="রং {{ $pick }}"
                                            @click="const i = $root.querySelector('[name=color]'); i.value = '{{ $pick }}'; i.dispatchEvent(new Event('input', { bubbles: true }))"></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <label class="catalog-switch catalog-switch-box">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="catalog-toggle" name="is_active" value="1" @checked(old('is_active', $category->is_active))> সক্রিয় (দোকানে দেখাবে)
                    </label>
                </section>
            </div>

            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-1">
                <section class="card card-body space-y-4">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="eye" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">প্রিভিউ</h2><p class="text-xs text-ink/55">লিখতে লিখতেই বদলায়।</p></div>
                    </div>
                    <div class="cat-preview" style="background: {{ old('color', $category->color) }}" :style="`background: ${look.color}`">
                        <span class="sway text-6xl" x-text="look.emoji">{{ old('emoji', $category->emoji) }}</span>
                        <p class="max-w-full break-words font-display text-lg font-bold text-leaf-900" x-text="look.name || 'ক্যাটাগরির নাম'">{{ old('name', $category->name) }}</p>
                    </div>
                </section>

                <section class="card card-body space-y-4">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="image" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">ছবি</h2><p class="text-xs text-ink/55">ছবি থাকলে ইমোজির বদলে ছবি দেখা যায়।</p></div>
                    </div>
                    <x-catalog-image name="image" label="ছবি (ঐচ্ছিক)" :url="$category->image_url" remove-name="remove_image" />
                </section>
            </div>
        </div>

        <x-catalog-savebar :cancel="route('admin.categories.index')" />
    </form>
</x-layouts.admin>
