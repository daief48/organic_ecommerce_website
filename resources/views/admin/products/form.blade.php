<x-layouts.admin :title="$product->exists ? 'পণ্য সম্পাদনা' : 'নতুন পণ্য'">
    <x-slot:actions>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline btn-sm">← পণ্য তালিকা</a>
    </x-slot:actions>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="catalog-layout">
            <div class="space-y-5">
                <section class="card card-body space-y-5">
                    <div class="catalog-section-head">
                        <h2 class="admin-heading">সাধারণ তথ্য</h2>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <x-field name="name" label="পণ্যের নাম" :value="$product->name" required maxlength="150" />
                        <x-field name="category_id" label="ক্যাটাগরি" type="select" :value="$product->category_id" :options="$categories" placeholder="ক্যাটাগরি বেছে নিন" required />
                        <x-field name="slug" label="স্লাগ (ঐচ্ছিক)" :value="$product->slug" hint="খালি রাখলে স্বয়ংক্রিয়ভাবে তৈরি হবে। ইংরেজি অক্ষর ব্যবহার করুন।" />
                        <x-field name="emoji" label="ইমোজি" :value="$product->emoji" maxlength="16" hint="ছবি না থাকলে ইমোজি দেখানো হবে।" />
                    </div>
                    <x-field name="short_description" label="সংক্ষিপ্ত বিবরণ" :value="$product->short_description" maxlength="500" />
                    <x-field name="description" label="বিস্তারিত বিবরণ" type="textarea" :value="$product->description" rows="5" />
                </section>

                <section class="card card-body space-y-4"
                         x-data="{
                            rows: {{ Illuminate\Support\Js::from($rows) }},
                            next: {{ $rows->count() }},
                            add() { this.rows.push({ key: this.next++, id: '', label: '', price: '', compare_price: '', low_stock_threshold: 5, is_active: true, stock: 0, current_stock: '', has_orders: false }) },
                            remove(index) {
                                const row = this.rows[index];
                                if (row.id && !window.confirm(row.has_orders ? 'এই ভ্যারিয়েন্টের অর্ডার ইতিহাস আছে, সংরক্ষণ করলে এটি নিষ্ক্রিয় হবে। সরাবেন?' : 'সংরক্ষণ করলে ভ্যারিয়েন্টটি ও তার মজুত ইতিহাস মুছে যাবে। সরাবেন?')) return;
                                this.rows.splice(index, 1);
                            },
                         }">
                    <div class="catalog-section-head">
                        <div class="min-w-0">
                            <h2 class="admin-heading">ওজন / প্যাকেট ও দাম</h2>
                            <p class="mt-1 text-xs text-ink/50">বিদ্যমান ভ্যারিয়েন্টের মজুত শুধু <a class="font-semibold text-leaf-700 underline" href="{{ route('admin.stock.index') }}">স্টক ব্যবস্থাপনা</a> থেকে বদলানো যায়।</p>
                        </div>
                        <button type="button" class="btn btn-accent btn-sm" @click="add()"><x-icon name="plus" class="size-4" /> ভ্যারিয়েন্ট যোগ করুন</button>
                    </div>

                    <template x-for="(row, index) in rows" :key="row.key">
                        <div class="catalog-variant">
                            <input type="hidden" :name="`variants[${index}][id]`" :value="row.id" :disabled="!row.id">
                            <div class="mb-3 flex flex-wrap items-center gap-3">
                                <span class="catalog-variant-no hexagon" x-text="(index + 1).toLocaleString('bn-BD')"></span>
                                <p class="min-w-0 flex-1 truncate font-semibold text-leaf-900" x-text="row.label"></p>
                                <span class="badge badge-blue" x-show="row.has_orders">অর্ডার ইতিহাস আছে</span>
                            </div>
                            <div class="catalog-variant-grid">
                                <label><span class="label">ওজন/প্যাকেট *</span><input class="input" :name="`variants[${index}][label]`" x-model="row.label" maxlength="60" placeholder="৫০০ গ্রাম" required></label>
                                <label><span class="label">দাম (৳) *</span><input class="input" type="number" step="0.01" min="0.01" :name="`variants[${index}][price]`" x-model="row.price" required></label>
                                <label><span class="label">আগের দাম (৳)</span><input class="input" type="number" step="0.01" min="0" :name="`variants[${index}][compare_price]`" x-model="row.compare_price"></label>
                                <label><span class="label">কম স্টক সীমা *</span><input class="input" type="number" min="0" :name="`variants[${index}][low_stock_threshold]`" x-model="row.low_stock_threshold" required></label>
                                <template x-if="!row.id">
                                    <label><span class="label">প্রাথমিক মজুত</span><input class="input" type="number" min="0" :name="`variants[${index}][stock]`" x-model="row.stock"></label>
                                </template>
                                <template x-if="row.id">
                                    <div><span class="label">বর্তমান মজুত</span><p class="input !bg-leaf-100 font-bold" x-text="row.current_stock"></p></div>
                                </template>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                <label class="catalog-switch">
                                    <input type="hidden" :name="`variants[${index}][is_active]`" value="0">
                                    <input type="checkbox" class="catalog-toggle" value="1" :name="`variants[${index}][is_active]`" x-model="row.is_active"> সক্রিয়
                                </label>
                                <button type="button" class="btn btn-danger btn-sm ml-auto" @click="remove(index)" x-show="rows.length > 1"><x-icon name="trash" class="size-4" /> সরান</button>
                            </div>
                        </div>
                    </template>
                </section>

                <section class="card card-body space-y-5">
                    <div class="catalog-section-head">
                        <h2 class="admin-heading">অর্গানিক তথ্য</h2>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <x-field name="origin" label="উৎস / খামার" :value="$product->origin" maxlength="255" />
                        <x-field name="certificate_info" label="সনদের তথ্য" :value="$product->certificate_info" maxlength="255" />
                        <x-field name="harvest_date" label="সংগ্রহের তারিখ" type="date" :value="$product->harvest_date" />
                        <x-field name="expiry_date" label="মেয়াদ শেষের তারিখ" type="date" :value="$product->expiry_date" />
                    </div>
                    <x-field name="storage_instructions" label="সংরক্ষণ পদ্ধতি" type="textarea" :value="$product->storage_instructions" maxlength="500" />

                    <div x-data="{ seasonal: {{ old('is_seasonal', $product->is_seasonal) ? 'true' : 'false' }} }" class="space-y-4">
                        <label class="catalog-switch catalog-switch-box">
                            <input type="hidden" name="is_seasonal" value="0">
                            <input type="checkbox" class="catalog-toggle" name="is_seasonal" value="1" x-model="seasonal" @checked(old('is_seasonal', $product->is_seasonal))> মৌসুমি পণ্য
                        </label>
                        <div x-show="seasonal" x-cloak class="grid gap-5 md:grid-cols-2">
                            <x-field name="season_start_month" label="মৌসুম শুরুর মাস" type="select" :value="$product->season_start_month" :options="$months" placeholder="মাস বেছে নিন" />
                            <x-field name="season_end_month" label="মৌসুম শেষের মাস" type="select" :value="$product->season_end_month" :options="$months" placeholder="মাস বেছে নিন" />
                        </div>
                    </div>
                </section>
            </div>

            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-1">
                <section class="card card-body space-y-3 md:col-span-2 xl:col-span-1">
                    <h2 class="admin-heading">প্রদর্শন</h2>
                    @foreach (['is_featured' => 'বিশেষ পণ্য (হোম পেজে দেখাবে)', 'is_active' => 'সক্রিয় (দোকানে দেখাবে)'] as $field => $label)
                        <label class="catalog-switch catalog-switch-box">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" class="catalog-toggle" name="{{ $field }}" value="1" @checked(old($field, $product->{$field}))> {{ $label }}
                        </label>
                    @endforeach
                </section>

                <section class="card card-body space-y-4">
                    <h2 class="admin-heading">ছবি</h2>
                    <x-catalog-image name="image" label="পণ্যের ছবি" :url="$product->image_url" remove-name="remove_image" :alt="$product->name ?? ''" />
                </section>

                <section class="card card-body space-y-4">
                    <h2 class="admin-heading">সনদ</h2>
                    <x-catalog-image name="certificate_image" label="সনদের ছবি" :url="$product->certificate_url" remove-name="remove_certificate_image" remove-label="সনদের ছবি মুছুন" alt="সনদ" :link="true" />
                </section>
            </div>
        </div>

        <x-catalog-savebar :cancel="route('admin.products.index')" />
    </form>
</x-layouts.admin>
