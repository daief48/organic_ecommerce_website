<x-layouts.admin :title="$product->exists ? 'পণ্য সম্পাদনা' : 'নতুন পণ্য'">
    <x-slot:actions>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline btn-sm">← পণ্য তালিকা</a>
    </x-slot:actions>

    <section class="hero-forest relative mb-4 overflow-hidden rounded-3xl p-5 text-white shadow-lift sm:p-6">
        <div class="dot-grid pointer-events-none absolute inset-0"></div>
        <x-bee class="sway pointer-events-none absolute right-5 top-4 hidden size-12 lg:block" />
        <div class="relative flex flex-wrap items-center gap-4 lg:pr-16">
            @if ($product->exists && $product->image_url)
                <img src="{{ $product->image_url }}" alt="" class="pform-hero-photo">
            @else
                <span class="pform-hero-photo grid place-items-center bg-white/15" aria-hidden="true"><x-icon :name="$product->exists ? 'box' : 'plus'" class="size-8" /></span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="break-words font-display text-xl sm:text-2xl">{{ $product->exists ? $product->name : 'নতুন পণ্য যোগ করুন' }}</p>
                @if ($product->exists)
                    <p class="mt-1 text-sm text-leaf-100/75">{{ $product->category?->name }} · {{ bn($product->sold_count ?? 0) }}টি বিক্রি</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span class="badge badge-dot {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">{{ $product->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</span>
                        @if ($product->is_featured)<span class="badge badge-yellow"><x-icon name="star" class="size-3" /> বিশেষ</span>@endif
                        @if ($product->isExpired())<span class="badge badge-red">মেয়াদোত্তীর্ণ</span>@endif
                    </div>
                @else
                    <p class="mt-1 text-sm text-leaf-100/75">নাম, দাম আর একটি সুন্দর ছবি দিলেই পণ্যটি দোকানে দেখানোর জন্য তৈরি।</p>
                @endif
            </div>
            @if ($product->exists && $product->is_active && $product->category?->is_active)
                <a href="{{ route('products.show', $product) }}" target="_blank" class="btn btn-accent"><x-icon name="eye" class="size-4" /> দোকানে দেখুন</a>
            @endif
        </div>
    </section>

    <nav class="pform-jumps" aria-label="ফর্মের অংশ">
        @foreach ([['basic', 'edit', 'সাধারণ তথ্য'], ['pricing', 'tag', 'ওজন ও দাম'], ['organic', 'leaf', 'অর্গানিক তথ্য'], ['media', 'image', 'ছবি ও প্রদর্শন']] as [$anchor, $icon, $label])
            <a href="#{{ $anchor }}" class="pform-jump"><x-icon :name="$icon" class="size-4" /> {{ $label }}</a>
        @endforeach
    </nav>

    @error('form_version')
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-2xl bg-clay-100 px-5 py-3 text-sm text-clay-600" role="alert">
            <p class="min-w-0 flex-1">আপনার লেখা তথ্য নিচে রয়ে গেছে, তবে এই পাতা থেকে আর সংরক্ষণ করা যাবে না। সর্বশেষ তথ্য নতুন ট্যাবে খুলে সেখানে পরিবর্তনগুলো করুন। বাছাই করা ছবি আবার দিতে হবে।</p>
            <a href="{{ route('admin.products.edit', $product) }}" target="_blank" class="btn btn-outline btn-sm">সর্বশেষ তথ্য নতুন ট্যাবে খুলুন</a>
        </div>
    @enderror

    {{-- busy: a double click would send the same version twice and report a false conflict --}}
    <form method="POST" enctype="multipart/form-data"
          action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
          x-data="{ busy: false }" @submit="busy ? $event.preventDefault() : (busy = true)" @pageshow.window="busy = false">
        @csrf
        @if ($product->exists)
            @method('PUT')
            <input type="hidden" name="form_version" value="{{ $version }}">
        @endif

        <div class="catalog-layout">
            <div class="space-y-5">
                <section id="basic" class="card card-body pform-section space-y-5">
                    <div class="catalog-section-head">
                        <div class="pform-title">
                            <span class="pform-icon" aria-hidden="true"><x-icon name="edit" class="size-5" /></span>
                            <div class="min-w-0">
                                <h2 class="font-bold text-leaf-900">সাধারণ তথ্য</h2>
                                <p class="text-xs text-ink/55">ক্রেতা প্রথমে এই তথ্যগুলোই দেখেন।</p>
                            </div>
                        </div>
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

                <section id="pricing" class="card card-body pform-section space-y-4"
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
                        <div class="pform-title">
                            <span class="pform-icon" aria-hidden="true"><x-icon name="tag" class="size-5" /></span>
                            <div class="min-w-0">
                                <h2 class="font-bold text-leaf-900">ওজন / প্যাকেট ও দাম</h2>
                                <p class="text-xs text-ink/55">বিদ্যমান ভ্যারিয়েন্টের মজুত শুধু <a class="font-semibold text-leaf-700 underline" href="{{ route('admin.stock.index') }}">স্টক ব্যবস্থাপনা</a> থেকে বদলানো যায়।</p>
                            </div>
                        </div>
                        <button type="button" class="btn btn-accent btn-sm" @click="add()"><x-icon name="plus" class="size-4" /> ভ্যারিয়েন্ট যোগ করুন</button>
                    </div>

                    <template x-for="(row, index) in rows" :key="row.key">
                        <div class="catalog-variant" :class="row.is_active ? '' : 'is-off'">
                            <input type="hidden" :name="`variants[${index}][id]`" :value="row.id" :disabled="!row.id">
                            <div class="mb-3 flex flex-wrap items-center gap-3">
                                <span class="catalog-variant-no hexagon" x-text="(index + 1).toLocaleString('bn-BD')"></span>
                                <p class="min-w-0 flex-1 truncate font-semibold text-leaf-900" x-text="row.label"></p>
                                <span class="badge badge-red" x-show="Number(row.price) > 0 && Number(row.compare_price) > Number(row.price)"
                                      x-text="Math.round((1 - row.price / row.compare_price) * 100).toLocaleString('bn-BD') + '% ছাড় দেখাবে'"></span>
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
                    <button type="button" class="pform-add" @click="add()"><x-icon name="plus" class="size-4" /> আরেকটি ওজন / প্যাকেট যোগ করুন</button>
                </section>

                <section id="organic" class="card card-body pform-section space-y-5">
                    <div class="catalog-section-head">
                        <div class="pform-title">
                            <span class="pform-icon" aria-hidden="true"><x-icon name="leaf" class="size-5" /></span>
                            <div class="min-w-0">
                                <h2 class="font-bold text-leaf-900">অর্গানিক তথ্য</h2>
                                <p class="text-xs text-ink/55">উৎস, সনদ ও মেয়াদ দিলে ক্রেতার আস্থা বাড়ে।</p>
                            </div>
                        </div>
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

            <div id="media" class="pform-section grid content-start gap-5 md:grid-cols-2 xl:grid-cols-1">
                <section class="card card-body space-y-4">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="image" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">পণ্যের ছবি</h2><p class="text-xs text-ink/55">আলোয় তোলা পরিষ্কার ছবি সবচেয়ে ভালো।</p></div>
                    </div>
                    <x-catalog-image name="image" label="পণ্যের ছবি" :url="$product->image_url" remove-name="remove_image" :alt="$product->name ?? ''" />
                </section>

                <section class="card card-body space-y-3">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="eye" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">প্রদর্শন</h2><p class="text-xs text-ink/55">দোকানে কোথায় দেখা যাবে।</p></div>
                    </div>
                    @foreach (['is_featured' => 'বিশেষ পণ্য (হোম পেজে দেখাবে)', 'is_active' => 'সক্রিয় (দোকানে দেখাবে)'] as $field => $label)
                        <label class="catalog-switch catalog-switch-box">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" class="catalog-toggle" name="{{ $field }}" value="1" @checked(old($field, $product->{$field}))> {{ $label }}
                        </label>
                    @endforeach
                </section>

                <section class="card card-body space-y-4 md:col-span-2 xl:col-span-1">
                    <div class="pform-title">
                        <span class="pform-icon" aria-hidden="true"><x-icon name="shield" class="size-5" /></span>
                        <div class="min-w-0"><h2 class="font-bold text-leaf-900">সনদ</h2><p class="text-xs text-ink/55">থাকলে দিন, না থাকলে খালি রাখুন।</p></div>
                    </div>
                    <x-catalog-image name="certificate_image" label="সনদের ছবি" :url="$product->certificate_url" remove-name="remove_certificate_image" remove-label="সনদের ছবি মুছুন" alt="সনদ" :link="true" />
                </section>
            </div>
        </div>

        <x-catalog-savebar :cancel="route('admin.products.index')" />
    </form>
</x-layouts.admin>
