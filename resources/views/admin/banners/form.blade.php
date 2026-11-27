@php
    $text = collect(['title', 'highlight', 'subtitle', 'button_text'])->mapWithKeys(fn ($key) => [$key => (string) old($key, $banner->{$key})]);
@endphp
<x-layouts.admin :title="$banner->exists ? 'ব্যানার সম্পাদনা' : 'নতুন ব্যানার'">
    <x-slot:actions>
        <a href="{{ route('admin.banners.index') }}" class="btn btn-outline btn-sm">← ব্যানার তালিকা</a>
    </x-slot:actions>

    <form method="POST" enctype="multipart/form-data" class="mx-auto max-w-5xl"
          action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
          x-data="{ text: {{ Illuminate\Support\Js::from($text) }} }"
          @input="if ($event.target.name in text) text[$event.target.name] = $event.target.value">
        @csrf
        @if ($banner->exists) @method('PUT') @endif

        <div class="catalog-layout">
            <div class="space-y-5">
                <section class="card card-body space-y-5">
                    <div class="catalog-section-head"><h2 class="admin-heading">ব্যানারের লেখা</h2></div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="title" label="শিরোনাম" :value="$banner->title" required maxlength="255" />
                        <x-field name="highlight" label="বিশেষ লেখা" :value="$banner->highlight" maxlength="255" />
                    </div>
                    <x-field name="subtitle" label="উপশিরোনাম" type="textarea" :value="$banner->subtitle" maxlength="500" />
                </section>

                <section class="card card-body space-y-5">
                    <div class="catalog-section-head"><h2 class="admin-heading">বোতাম ও প্রদর্শন</h2></div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="button_text" label="বোতামের লেখা" :value="$banner->button_text" maxlength="60" />
                        <x-field name="link" label="বোতামের লিংক" :value="$banner->link" maxlength="255" placeholder="/products" hint="/ দিয়ে শুরু হওয়া পাথ অথবা http(s) ঠিকানা" />
                        <x-field name="sort_order" label="প্রদর্শনের ক্রম" type="number" :value="$banner->sort_order" min="0" />
                    </div>
                    <label class="catalog-switch catalog-switch-box">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="catalog-toggle" name="is_active" value="1" @checked(old('is_active', $banner->is_active))> সক্রিয় (হোম পেজে দেখাবে)
                    </label>
                </section>
            </div>

            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-1">
                <section class="card card-body space-y-4">
                    <h2 class="admin-heading">ছবি</h2>
                    <x-catalog-image name="image" label="ছবি" :url="$banner->image_url" remove-name="remove_image" :wide="true" />
                </section>

                <section class="card card-body space-y-4">
                    <h2 class="admin-heading">লেখার প্রিভিউ</h2>
                    <div class="catalog-preview hero-forest">
                        <div class="dot-grid pointer-events-none absolute inset-0"></div>
                        <div class="relative space-y-2">
                            <p class="font-display text-xl font-bold" x-text="text.title || 'শিরোনাম'">{{ $text['title'] }}</p>
                            <p class="font-display text-lg font-bold text-sun-300" x-show="text.highlight" x-text="text.highlight">{{ $text['highlight'] }}</p>
                            <p class="text-sm text-leaf-100/80" x-show="text.subtitle" x-text="text.subtitle">{{ $text['subtitle'] }}</p>
                            <span class="btn btn-accent btn-sm" x-show="text.button_text" x-text="text.button_text">{{ $text['button_text'] }}</span>
                        </div>
                    </div>
                    <p class="text-xs text-ink/50">এটি শুধু লেখাগুলো মিলিয়ে দেখার জন্য; হোম পেজের সাজ আলাদা হতে পারে।</p>
                </section>
            </div>
        </div>

        <x-catalog-savebar :cancel="route('admin.banners.index')" />
    </form>
</x-layouts.admin>
