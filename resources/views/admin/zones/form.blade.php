<x-layouts.admin :title="$zone->exists ? 'ডেলিভারি এলাকা সম্পাদনা' : 'নতুন ডেলিভারি এলাকা'">
    <form method="POST" class="card card-body mx-auto max-w-xl space-y-5"
          action="{{ $zone->exists ? route('admin.zones.update', $zone) : route('admin.zones.store') }}">
        @csrf
        @if ($zone->exists) @method('PUT') @endif

        <div class="ops-section-title border-b border-leaf-100 pb-4">
            <span class="ops-section-icon"><x-icon name="truck" /></span>
            <h2 class="font-bold text-leaf-900">এলাকা ও চার্জ</h2>
        </div>

        <x-field name="name" label="এলাকার নাম" :value="$zone->name" required maxlength="255" />
        <x-field name="fee" label="ডেলিভারি চার্জ (৳)" type="number" :value="$zone->fee" step="0.01" min="0" required />

        <label class="ops-toggle">
            <span>সক্রিয় (চেকআউটে দেখাবে)</span>
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" class="ops-switch" name="is_active" value="1" @checked(old('is_active', $zone->is_active))>
        </label>

        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ route('admin.zones.index') }}" class="btn btn-outline">বাতিল</a>
            <button class="btn btn-primary"><x-icon name="check" class="size-4" /> সংরক্ষণ করুন</button>
        </div>
    </form>
</x-layouts.admin>
