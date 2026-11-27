<x-layouts.admin :title="$category->exists ? 'ক্যাটাগরি সম্পাদনা' : 'নতুন ক্যাটাগরি'">
    <x-slot:actions>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline btn-sm">← ক্যাটাগরি তালিকা</a>
    </x-slot:actions>

    <form method="POST" enctype="multipart/form-data" class="mx-auto max-w-5xl"
          action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
          x-data="{ look: {{ Illuminate\Support\Js::from(['name' => (string) old('name', $category->name), 'emoji' => (string) old('emoji', $category->emoji), 'color' => (string) old('color', $category->color)]) }} }"
          @input="if ($event.target.name in look) look[$event.target.name] = $event.target.value">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div class="catalog-layout">
            <div class="space-y-5">
                <section class="card card-body space-y-5">
                    <div class="catalog-section-head"><h2 class="admin-heading">সাধারণ তথ্য</h2></div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="name" label="নাম" :value="$category->name" required maxlength="150" />
                        <x-field name="slug" label="স্লাগ (ঐচ্ছিক)" :value="$category->slug" hint="খালি রাখলে স্বয়ংক্রিয়ভাবে তৈরি হবে। ইংরেজি অক্ষর ব্যবহার করুন।" />
                    </div>
                    <x-field name="description" label="বিবরণ" type="textarea" :value="$category->description" maxlength="500" />
                </section>

                <section class="card card-body space-y-5">
                    <div class="catalog-section-head"><h2 class="admin-heading">চেহারা ও প্রদর্শন</h2></div>
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-field name="emoji" label="ইমোজি" :value="$category->emoji" maxlength="16" />
                        <x-field name="color" label="পটভূমির রং" type="color" :value="$category->color" class="h-11 !p-1" />
                        <x-field name="sort_order" label="প্রদর্শনের ক্রম" type="number" :value="$category->sort_order" min="0" />
                    </div>
                    <label class="catalog-switch catalog-switch-box">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="catalog-toggle" name="is_active" value="1" @checked(old('is_active', $category->is_active))> সক্রিয় (দোকানে দেখাবে)
                    </label>
                </section>
            </div>

            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-1">
                <section class="card card-body space-y-4">
                    <h2 class="admin-heading">প্রিভিউ</h2>
                    <div class="flex flex-col items-center gap-3 rounded-3xl p-6 text-center" style="background: {{ old('color', $category->color) }}" :style="`background: ${look.color}`">
                        <span class="sway text-6xl" x-text="look.emoji">{{ old('emoji', $category->emoji) }}</span>
                        <p class="max-w-full break-words font-display text-lg font-bold text-leaf-900" x-text="look.name || 'ক্যাটাগরির নাম'">{{ old('name', $category->name) }}</p>
                    </div>
                </section>

                <section class="card card-body space-y-4">
                    <h2 class="admin-heading">ছবি</h2>
                    <x-catalog-image name="image" label="ছবি (ঐচ্ছিক)" :url="$category->image_url" remove-name="remove_image" />
                </section>
            </div>
        </div>

        <x-catalog-savebar :cancel="route('admin.categories.index')" />
    </form>
</x-layouts.admin>
