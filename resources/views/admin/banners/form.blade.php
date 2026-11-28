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

        <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
            <div class="relative flex flex-wrap items-center gap-4 lg:pr-16">
                @if ($banner->image_url)
                    <img src="{{ $banner->image_url }}" alt="" class="pform-hero-photo">
                @else
                    <span class="mkt-hero-icon" aria-hidden="true"><x-icon name="image" class="size-8" /></span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="break-words font-display text-xl sm:text-2xl">{{ $banner->exists ? $banner->title : 'নতুন ব্যানার যোগ করুন' }}</p>
                    @if ($banner->exists)
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="badge badge-dot {{ $banner->is_active ? 'badge-green' : 'badge-gray' }}">{{ $banner->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                            <span class="badge badge-yellow">ক্রম {{ bn($banner->sort_order) }}</span>
                        </div>
                    @else
                        <p class="mt-1 text-sm text-leaf-100/75">শিরোনাম দিলেই ব্যানার তৈরি, ছবি পরেও দেওয়া যাবে।</p>
                    @endif
                </div>
                @if ($banner->exists && $banner->is_active)
                    <a href="{{ route('home') }}" target="_blank" class="btn btn-accent"><x-icon name="eye" class="size-4" /> হোম পেজ দেখুন</a>
                @endif
            </div>
        </section>

        <div class="catalog-layout">
            <div class="space-y-5">
                <section class="card card-body space-y-5">
                    <div class="mkt-head">
                        <span class="mkt-head-icon" aria-hidden="true"><x-icon name="edit" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">ব্যানারের লেখা</h2><p class="text-xs text-ink/55">হোম পেজের ওপরের বড় অংশে এই লেখাগুলো দেখা যায়।</p></div>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="title" label="শিরোনাম" :value="$banner->title" required maxlength="255" />
                        <x-field name="highlight" label="বিশেষ লেখা" :value="$banner->highlight" maxlength="255" />
                    </div>
                    <x-field name="subtitle" label="উপশিরোনাম" type="textarea" :value="$banner->subtitle" maxlength="500" />
                </section>

                <section class="card card-body space-y-5">
                    <div class="mkt-head">
                        <span class="mkt-head-icon" aria-hidden="true"><x-icon name="settings" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">বোতাম ও প্রদর্শন</h2><p class="text-xs text-ink/55">বোতাম কোথায় নেবে আর ব্যানার কোন ক্রমে আসবে।</p></div>
                    </div>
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
                    <div class="mkt-head">
                        <span class="mkt-head-icon" aria-hidden="true"><x-icon name="image" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">ছবি</h2><p class="text-xs text-ink/55">ব্যানারের সাথে যে ছবিটি দেখাবে।</p></div>
                    </div>
                    <x-catalog-image name="image" label="ছবি" :url="$banner->image_url" remove-name="remove_image" :wide="true" />
                </section>

                <section class="card card-body space-y-4">
                    <div class="mkt-head">
                        <span class="mkt-head-icon" aria-hidden="true"><x-icon name="eye" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">লেখার প্রিভিউ</h2><p class="text-xs text-ink/55">লিখতে লিখতেই বদলায়।</p></div>
                    </div>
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
