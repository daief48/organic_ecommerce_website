<x-layouts.admin :title="$banner->exists ? 'ব্যানার সম্পাদনা' : 'নতুন ব্যানার'">
    <form method="POST" enctype="multipart/form-data" class="card card-body mx-auto max-w-3xl space-y-5"
          action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
        @csrf
        @if ($banner->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="title" label="শিরোনাম" :value="$banner->title" required maxlength="255" />
            <x-field name="highlight" label="বিশেষ লেখা" :value="$banner->highlight" maxlength="255" />
            <x-field name="button_text" label="বোতামের লেখা" :value="$banner->button_text" maxlength="60" />
            <x-field name="link" label="বোতামের লিংক" :value="$banner->link" maxlength="255" placeholder="/products" hint="/ দিয়ে শুরু হওয়া পাথ অথবা http(s) ঠিকানা" />
            <x-field name="sort_order" label="প্রদর্শনের ক্রম" type="number" :value="$banner->sort_order" min="0" />
            <x-field name="image" label="ছবি" type="file" accept=".jpg,.jpeg,.png,.webp" hint="jpg, png বা webp — সর্বোচ্চ ২ MB" />
        </div>
        <x-field name="subtitle" label="উপশিরোনাম" type="textarea" :value="$banner->subtitle" maxlength="500" />

        @if ($banner->image_url)
            <div class="space-y-2">
                <img src="{{ $banner->image_url }}" alt="" class="max-h-48 w-full rounded-2xl object-cover">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="remove_image" value="1"> ছবি মুছুন</label>
            </div>
        @endif

        <label class="flex items-center gap-2 text-sm font-semibold">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" class="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))> সক্রিয় (হোম পেজে দেখাবে)
        </label>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.banners.index') }}" class="btn btn-outline">বাতিল</a>
            <button class="btn btn-primary"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
        </div>
    </form>
</x-layouts.admin>
