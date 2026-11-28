@php
    $look = ['name' => (string) old('name', $zone->name), 'fee' => (string) old('fee', $zone->fee)];
@endphp
<x-layouts.admin :title="$zone->exists ? 'ডেলিভারি এলাকা সম্পাদনা' : 'নতুন ডেলিভারি এলাকা'">
    <x-slot:actions>
        <a href="{{ route('admin.zones.index') }}" class="btn btn-outline btn-sm">← এলাকা তালিকা</a>
    </x-slot:actions>

    <form method="POST" class="mx-auto max-w-5xl"
          x-data="{
              look: {{ Illuminate\Support\Js::from($look) }},
              taka(amount) {
                  const n = Number(amount) || 0;
                  return '৳ ' + n.toLocaleString('en-US', { minimumFractionDigits: Number.isInteger(n) ? 0 : 2, maximumFractionDigits: 2 }).replace(/[0-9]/g, d => '০১২৩৪৫৬৭৮৯'[d]);
              },
          }"
          @input="if ($event.target.name in look) look[$event.target.name] = $event.target.value"
          action="{{ $zone->exists ? route('admin.zones.update', $zone) : route('admin.zones.store') }}">
        @csrf
        @if ($zone->exists) @method('PUT') @endif

        <section class="hero-forest relative mb-5 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6">
            <div class="dot-grid pointer-events-none absolute inset-0"></div>
            <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
            <div class="relative flex flex-wrap items-center gap-4 lg:pr-16">
                <span class="mkt-hero-icon" aria-hidden="true"><x-icon name="truck" class="size-8" /></span>
                <div class="min-w-0 flex-1">
                    <p class="break-words font-display text-xl sm:text-2xl">{{ $zone->exists ? $zone->name : 'নতুন ডেলিভারি এলাকা যোগ করুন' }}</p>
                    @if ($zone->exists)
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="badge badge-dot {{ $zone->is_active ? 'badge-green' : 'badge-gray' }}">{{ $zone->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                        </div>
                    @else
                        <p class="mt-1 text-sm text-leaf-100/75">এলাকার নাম আর চার্জ দিলেই যোগ হয়ে যাবে।</p>
                    @endif
                </div>
            </div>
            @if ($zone->exists)
                <dl class="ord-figures relative mt-5 md:!grid-cols-2">
                    <div><dt>ডেলিভারি চার্জ</dt><dd>{{ money($zone->fee) }}</dd></div>
                    <div><dt>এই এলাকার অর্ডার</dt><dd>{{ bn($zone->orders_count) }}টি</dd></div>
                </dl>
            @endif
        </section>

        <div class="mkt-layout">
            <section class="card card-body space-y-5">
                <div class="mkt-head">
                    <span class="mkt-head-icon" aria-hidden="true"><x-icon name="truck" class="size-5" /></span>
                    <div class="min-w-0"><h2 class="font-bold text-leaf-900">এলাকা ও চার্জ</h2><p class="text-xs text-ink/55">অর্ডারের সময় ক্রেতা এখান থেকে নিজের এলাকা বেছে নেন।</p></div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="name" label="এলাকার নাম" :value="$zone->name" required maxlength="255" />
                    <x-field name="fee" label="ডেলিভারি চার্জ (৳)" type="number" :value="$zone->fee" step="0.01" min="0" required />
                </div>

                <label class="ops-toggle">
                    <span>সক্রিয় (চেকআউটে দেখাবে)</span>
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" class="ops-switch" name="is_active" value="1" @checked(old('is_active', $zone->is_active))>
                </label>
            </section>

            <section class="card card-body mkt-aside space-y-4">
                <div class="mkt-head">
                    <span class="mkt-head-icon" aria-hidden="true"><x-icon name="eye" class="size-5" /></span>
                    <div class="min-w-0"><h2 class="font-bold text-leaf-900">প্রিভিউ</h2><p class="text-xs text-ink/55">লিখতে লিখতেই বদলায়।</p></div>
                </div>
                <div class="mkt-preview-zone">
                    <span class="mkt-pin" aria-hidden="true"><x-icon name="pin" class="size-5" /></span>
                    <p class="max-w-full break-words font-bold text-leaf-900" x-text="look.name || 'এলাকার নাম'">{{ $look['name'] ?: 'এলাকার নাম' }}</p>
                    <p class="font-display text-2xl text-leaf-700" x-text="taka(look.fee)">{{ money($look['fee']) }}</p>
                </div>
            </section>
        </div>

        <x-catalog-savebar :cancel="route('admin.zones.index')" />
    </form>
</x-layouts.admin>
