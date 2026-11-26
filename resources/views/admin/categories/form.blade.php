<x-layouts.admin :title="$category->exists ? 'ক্যাটাগরি সম্পাদনা' : 'নতুন ক্যাটাগরি'">
    <form method="POST" enctype="multipart/form-data" class="card card-body mx-auto max-w-3xl space-y-5"
          action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="name" label="নাম" :value="$category->name" required maxlength="150" />
            <x-field name="slug" label="স্লাগ (ঐচ্ছিক)" :value="$category->slug" hint="খালি রাখলে স্বয়ংক্রিয়ভাবে তৈরি হবে। ইংরেজি অক্ষর ব্যবহার করুন।" />
            <x-field name="emoji" label="ইমোজি" :value="$category->emoji" maxlength="16" />
            <x-field name="color" label="পটভূমির রং" type="color" :value="$category->color" class="h-11 !p-1" />
            <x-field name="sort_order" label="প্রদর্শনের ক্রম" type="number" :value="$category->sort_order" min="0" />
            <div>
                <x-field name="image" label="ছবি (ঐচ্ছিক)" type="file" accept=".jpg,.jpeg,.png,.webp" hint="jpg, png বা webp — সর্বোচ্চ ২ MB" />
                @if ($category->image_url)
                    <div class="mt-3 flex items-center gap-3">
                        <img src="{{ $category->image_url }}" alt="" class="size-16 rounded-2xl object-cover">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="checkbox" name="remove_image" value="1"> ছবি মুছুন</label>
                    </div>
                @endif
            </div>
        </div>
        <x-field name="description" label="বিবরণ" type="textarea" :value="$category->description" maxlength="500" />

        <label class="flex items-center gap-2 text-sm font-semibold">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" class="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> সক্রিয় (দোকানে দেখাবে)
        </label>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">বাতিল</a>
            <button class="btn btn-primary"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
        </div>
    </form>
</x-layouts.admin>
