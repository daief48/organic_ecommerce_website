<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StockService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductController extends Controller
{
    /** Upload field => storage folder. */
    private const UPLOADS = ['image' => 'products', 'certificate_image' => 'certificates'];

    /**
     * What the edit form can overwrite. Stock, sold_count and timestamps are left out on purpose:
     * sales and stock movements change them and must not make an open form look stale.
     */
    private const VERSIONED = [
        'category_id', 'name', 'slug', 'emoji', 'image', 'short_description', 'description',
        'origin', 'certificate_info', 'certificate_image', 'harvest_date', 'expiry_date', 'storage_instructions',
        'is_seasonal', 'season_start_month', 'season_end_month', 'is_featured', 'is_active',
    ];

    private const VERSIONED_VARIANT = ['id', 'label', 'price', 'compare_price', 'low_stock_threshold', 'sort_order', 'is_active'];

    public function __construct(private StockService $stock) {}

    public function index(Request $request)
    {
        $products = Product::query()
            ->with(['category', 'variants'])
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%")->orWhere('origin', 'like', "%{$term}%")))
            ->when($request->query('category'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('is_active', $status === 'active'))
            ->when($request->query('flag') === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($request->query('flag') === 'seasonal', fn ($q) => $q->where('is_seasonal', true))
            ->when($request->query('flag') === 'expired', fn ($q) => $q->whereDate('expiry_date', '<', today()))
            ->when($request->query('flag') === 'low', fn ($q) => $q->whereHas('variants', fn ($v) => $v->lowStock()))
            ->latest('id')
            ->paginate(15)->withQueryString();

        $categories = Category::orderBy('sort_order')->orderBy('name')->pluck('name', 'id');

        // read-only counts for the summary tiles, matching the list filters
        $stats = [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(),
            'low' => Product::whereHas('variants', fn ($v) => $v->lowStock())->count(),
            'expired' => Product::whereDate('expiry_date', '<', today())->count(),
        ];

        return view('admin.products.index', compact('products', 'categories', 'stats'));
    }

    public function create()
    {
        return $this->form(new Product(['emoji' => '🥬', 'is_active' => true]));
    }

    public function store(Request $request)
    {
        $this->save($request, new Product);

        return redirect()->route('admin.products.index')->with('success', 'পণ্য যোগ করা হয়েছে।');
    }

    public function edit(Product $product)
    {
        return $this->form($product);
    }

    public function update(Request $request, Product $product)
    {
        $deactivated = $this->save($request, $product);

        $message = 'পণ্য হালনাগাদ হয়েছে।';
        if ($deactivated) {
            $message .= ' অর্ডারের ইতিহাস থাকায় '.bn($deactivated).'টি ভ্যারিয়েন্ট মুছে না ফেলে নিষ্ক্রিয় করা হয়েছে।';
        }

        return redirect()->route('admin.products.index')->with('success', $message);
    }

    public function destroy(Product $product)
    {
        $hasOrders = OrderItem::where('product_id', $product->id)
            ->orWhereIn('product_variant_id', $product->variants()->pluck('id'))
            ->exists();

        if ($hasOrders) {
            $product->update(['is_active' => false]);

            return redirect()->route('admin.products.index')->with('success', 'পণ্যটির অর্ডার ইতিহাস আছে, তাই মুছে না ফেলে নিষ্ক্রিয় করা হয়েছে।');
        }

        $files = array_values(array_filter([$product->image, $product->certificate_image]));
        $product->delete();
        Storage::disk('public')->delete($files);

        return redirect()->route('admin.products.index')->with('success', 'পণ্য মুছে ফেলা হয়েছে।');
    }

    private function form(Product $product)
    {
        $variants = $product->exists ? $product->variants()->get() : collect();
        $ordered = OrderItem::whereIn('product_variant_id', $variants->pluck('id'))->distinct()->pluck('product_variant_id')->all();

        $blank = ['id' => '', 'label' => '', 'price' => '', 'compare_price' => '', 'low_stock_threshold' => 5, 'is_active' => true, 'stock' => 0];

        $rows = old('variants') !== null
            ? collect(old('variants'))->map(fn ($row) => array_merge($blank, (array) $row, ['is_active' => (bool) ($row['is_active'] ?? false)]))
            : $variants->map(fn ($v) => [
                'id' => $v->id,
                'label' => $v->label,
                'price' => (float) $v->price,
                'compare_price' => $v->compare_price === null ? '' : (float) $v->compare_price,
                'low_stock_threshold' => $v->low_stock_threshold,
                'is_active' => $v->is_active,
                'stock' => 0,
            ]);

        if ($rows->isEmpty()) {
            $rows = collect([$blank]);
        }

        // current_stock and has_orders are for display only, never read back from the request
        $rows = $rows->values()->map(function ($row, $i) use ($variants, $ordered) {
            $existing = $row['id'] ? $variants->firstWhere('id', (int) $row['id']) : null;

            return array_merge($row, [
                'key' => $i,
                'current_stock' => $existing ? bn($existing->stock) : '',
                'has_orders' => $existing !== null && in_array($existing->id, $ordered),
            ]);
        });

        return view('admin.products.form', [
            'product' => $product,
            // a form redrawn from old input keeps the version it was first opened with
            'version' => ! $product->exists ? null
                : (array_key_exists('form_version', (array) session()->getOldInput())
                    ? (string) old('form_version')
                    : $this->version($product, $variants)),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->pluck('name', 'id'),
            'rows' => $rows,
            'months' => [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'],
        ]);
    }

    private function version(Product $product, Collection $variants): string
    {
        $pick = fn (Model $model, array $keys) => array_map(
            fn ($key) => (string) ($model->getAttributes()[$key] ?? ''),
            $keys,
        );

        return hash('sha256', json_encode([
            $pick($product, self::VERSIONED),
            $variants->sortBy('id')->values()->map(fn ($v) => $pick($v, self::VERSIONED_VARIANT))->all(),
        ]));
    }

    /**
     * Refuse a form opened before someone else's change: saving it would overwrite that change
     * and delete variants it never listed. Requests that send no form_version are not checked.
     */
    private function ensureNotStale(Request $request, Product $product, bool $lock = false): void
    {
        if (! $product->exists || ! $request->has('form_version')) {
            return;
        }

        // variants are locked before the product, the same order as checkout and cancellation
        $variants = ProductVariant::where('product_id', $product->id)->when($lock, fn ($q) => $q->lockForUpdate())->get();
        $current = Product::whereKey($product->id)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();

        if ($request->input('form_version') !== $this->version($current, $variants)) {
            throw ValidationException::withMessages([
                'form_version' => 'আপনি ফর্মটি খোলার পর এই পণ্যটি অন্য কেউ (বা অন্য ট্যাব থেকে) বদলেছে, তাই আপনার পরিবর্তন সংরক্ষণ করা হয়নি। সর্বশেষ তথ্য দেখে পরিবর্তনগুলো আবার করুন।',
            ])->redirectTo(route('admin.products.edit', $product));
        }
    }

    /** Create or update. Returns how many removed variants were deactivated instead of deleted. */
    private function save(Request $request, Product $product): int
    {
        // before validation, so a variant removed meanwhile does not surface as an "invalid id" error
        $this->ensureNotStale($request, $product);

        $data = $this->validated($request, $product);
        $rows = array_values($data['variants']);

        $attributes = collect($data)->except(['variants', 'image', 'certificate_image', 'remove_image', 'remove_certificate_image'])->all();
        $attributes['slug'] = ($attributes['slug'] ?? null) ?: ($product->slug ?: $this->uniqueSlug($data['name']));
        $attributes['emoji'] = ($attributes['emoji'] ?? null) ?: '🥬';
        foreach (['is_seasonal', 'is_featured', 'is_active'] as $flag) {
            $attributes[$flag] = $request->boolean($flag);
        }
        if (! $attributes['is_seasonal']) {
            $attributes['season_start_month'] = $attributes['season_end_month'] = null;
        }

        $uploaded = [];
        $obsolete = [];
        foreach (self::UPLOADS as $field => $folder) {
            if ($request->hasFile($field)) {
                $attributes[$field] = $uploaded[] = $request->file($field)->store($folder, 'public');
                $obsolete[] = $product->{$field};
            } elseif ($request->boolean('remove_'.$field)) {
                $attributes[$field] = null;
                $obsolete[] = $product->{$field};
            }
        }

        try {
            $deactivated = DB::transaction(function () use ($request, $product, $attributes, $rows) {
                // again under lock: another save may have landed since the check above
                $this->ensureNotStale($request, $product, lock: true);

                $product->fill($attributes)->save();

                $existing = $product->variants()->get()->keyBy('id');
                $submitted = [];

                foreach ($rows as $position => $row) {
                    $values = [
                        'label' => $row['label'],
                        'price' => $row['price'],
                        'compare_price' => $row['compare_price'] ?? null,
                        'low_stock_threshold' => $row['low_stock_threshold'],
                        'is_active' => (bool) ($row['is_active'] ?? false),
                        'sort_order' => $position,
                    ];

                    if (! empty($row['id'])) {
                        // stock of an existing variant is changed only from the stock page
                        $existing[(int) $row['id']]->update($values);
                        $submitted[] = (int) $row['id'];

                        continue;
                    }

                    $variant = $product->variants()->create($values + ['stock' => 0]);
                    if (($initial = (int) ($row['stock'] ?? 0)) > 0) {
                        $this->stock->change($variant, $initial, 'in', $request->user(), 'প্রাথমিক মজুত');
                    }
                }

                $deactivated = 0;
                foreach ($existing->except($submitted) as $variant) {
                    if (! OrderItem::where('product_variant_id', $variant->id)->exists()) {
                        $variant->delete();
                    } elseif ($variant->is_active) {
                        $variant->update(['is_active' => false]);
                        $deactivated++;
                    }
                }

                return $deactivated;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($uploaded);
            throw $e;
        }

        Storage::disk('public')->delete(array_values(array_filter($obsolete)));

        return $deactivated;
    }

    private function validated(Request $request, Product $product): array
    {
        if ($request->filled('slug')) {
            $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);
        }

        // submitted variant ids must belong to this product
        $variantId = $product->exists
            ? ['nullable', 'integer', 'distinct', Rule::exists('product_variants', 'id')->where('product_id', $product->id)]
            : ['prohibited'];

        $higherThanPrice = function (string $attribute, mixed $value, Closure $fail) use ($request) {
            $price = $request->input(str_replace('compare_price', 'price', $attribute));
            if (is_numeric($value) && is_numeric($price) && (float) $value <= (float) $price) {
                $fail('আগের দাম অবশ্যই বর্তমান দামের চেয়ে বেশি হতে হবে।');
            }
        };

        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($product->id)],
            'emoji' => ['nullable', 'string', 'max:16'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'origin' => ['nullable', 'string', 'max:255'],
            'certificate_info' => ['nullable', 'string', 'max:255'],
            'harvest_date' => ['nullable', 'date'],
            'expiry_date' => array_merge(['nullable', 'date'], $request->filled('harvest_date') ? ['after_or_equal:harvest_date'] : []),
            'storage_instructions' => ['nullable', 'string', 'max:500'],
            'season_start_month' => ['nullable', 'required_if_accepted:is_seasonal', 'integer', 'between:1,12'],
            'season_end_month' => ['nullable', 'required_if_accepted:is_seasonal', 'integer', 'between:1,12'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'certificate_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'remove_certificate_image' => ['nullable', 'boolean'],
            'variants' => ['required', 'array', 'min:1', 'max:30'],
            'variants.*.id' => $variantId,
            'variants.*.label' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'variants.*.price' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'variants.*.compare_price' => ['nullable', 'numeric', 'max:99999999', $higherThanPrice],
            'variants.*.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [], [
            'category_id' => 'ক্যাটাগরি', 'name' => 'পণ্যের নাম', 'slug' => 'স্লাগ', 'emoji' => 'ইমোজি',
            'short_description' => 'সংক্ষিপ্ত বিবরণ', 'description' => 'বিস্তারিত বিবরণ', 'origin' => 'উৎস',
            'certificate_info' => 'সনদের তথ্য', 'harvest_date' => 'সংগ্রহের তারিখ', 'expiry_date' => 'মেয়াদ শেষের তারিখ',
            'storage_instructions' => 'সংরক্ষণ পদ্ধতি', 'season_start_month' => 'মৌসুম শুরুর মাস', 'season_end_month' => 'মৌসুম শেষের মাস',
            'image' => 'পণ্যের ছবি', 'certificate_image' => 'সনদের ছবি', 'variants' => 'ভ্যারিয়েন্ট',
            'variants.*.id' => 'ভ্যারিয়েন্ট', 'variants.*.label' => 'ওজন/প্যাকেট', 'variants.*.price' => 'দাম',
            'variants.*.compare_price' => 'আগের দাম', 'variants.*.low_stock_threshold' => 'কম স্টক সীমা', 'variants.*.stock' => 'প্রাথমিক মজুত',
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 150, '') ?: 'product-'.Str::lower(Str::random(6));
        $slug = $base;
        for ($i = 2; Product::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
