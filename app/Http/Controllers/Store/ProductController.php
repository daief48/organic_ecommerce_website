<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public const SORTS = [
        'new' => 'নতুন আগে',
        'price_asc' => 'দাম: কম থেকে বেশি',
        'price_desc' => 'দাম: বেশি থেকে কম',
        'popular' => 'জনপ্রিয়',
    ];

    /** Products the public may see: active, in an active category. */
    public static function visible(): Builder
    {
        return Product::query()->active()->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    /** Narrow to products that can be ordered today (not expired, in season). */
    public static function orderableNow(Builder $query): Builder
    {
        $month = (int) now()->month;

        return $query
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
            ->where(fn ($q) => $q
                ->where('is_seasonal', false)
                ->orWhereNull('season_start_month')
                ->orWhereNull('season_end_month')
                // season inside one calendar year
                ->orWhere(fn ($s) => $s->whereColumn('season_start_month', '<=', 'season_end_month')
                    ->where('season_start_month', '<=', $month)->where('season_end_month', '>=', $month))
                // season wrapping over new year
                ->orWhere(fn ($s) => $s->whereColumn('season_start_month', '>', 'season_end_month')
                    ->where(fn ($w) => $w->where('season_start_month', '<=', $month)->orWhere('season_end_month', '>=', $month))));
    }

    /** The shop search: product name, short description or category name. */
    public static function matching(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q
            ->where('name', 'like', $like)
            ->orWhere('short_description', 'like', $like)
            ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like)));
    }

    /** JSON for the search box dropdown. An empty term returns the best sellers. */
    public function suggest(Request $request)
    {
        $term = is_string($q = $request->query('q')) ? mb_substr(trim($q), 0, 100) : '';
        $like = '%'.addcslashes($term, '%_\\').'%';
        $query = self::visible()->has('activeVariants')->with(['category', 'activeVariants']);

        if ($term !== '') {
            // names that match come before description or category matches
            self::matching($query, $term)->orderByRaw('case when name like ? then 0 else 1 end', [$like]);
        }

        $categories = Category::active()
            ->when($term !== '', fn ($c) => $c->where('name', 'like', $like))
            ->take($term === '' ? 6 : 3)
            ->get();

        return response()->json([
            'categories' => $categories->map(fn ($c) => [
                'name' => $c->name,
                'url' => route('products.index', ['category' => $c->slug]),
            ]),
            'products' => $query->orderByDesc('sold_count')->take(5)->get()->map(fn ($p) => [
                'name' => $p->name,
                'url' => route('products.show', $p),
                'price' => money($p->default_variant->price).' / '.$p->default_variant->label,
                'image' => $p->image_url,
                'emoji' => $p->emoji,
                'color' => $p->category->color ?: '#e2eee3',
            ]),
        ]);
    }

    public function index(Request $request)
    {
        $text = fn (string $key) => is_string($value = $request->query($key)) ? trim($value) : '';
        $price = function (string $key) use ($text): ?float {
            $value = strtr($text($key), array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)));

            return is_numeric($value) && $value >= 0 ? (float) $value : null;
        };

        $filters = [
            'q' => mb_substr($text('q'), 0, 100),
            'category' => $text('category'),
            'min' => $price('min'),
            'max' => $price('max'),
            'sort' => array_key_exists($text('sort'), self::SORTS) ? $text('sort') : 'new',
            'stock' => $request->boolean('stock'),
            'offer' => $request->boolean('offer'),
        ];
        $request->merge(['q' => $filters['q']]); // the header search box echoes it

        $categories = Category::active()
            ->withCount(['products' => fn ($q) => $q->active()->has('activeVariants')])
            ->get();

        $query = self::visible()
            ->has('activeVariants')
            ->with(['category', 'activeVariants'])
            ->withMin('activeVariants as min_price', 'price');

        if ($filters['q'] !== '') {
            self::matching($query, $filters['q']);
        }

        if ($filters['category'] !== '') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
        }

        // price, offer and stock must all be satisfied by the same packet
        if ($filters['min'] !== null || $filters['max'] !== null || $filters['offer'] || $filters['stock']) {
            $query->whereHas('activeVariants', function ($q) use ($filters) {
                if ($filters['min'] !== null) {
                    $q->where('price', '>=', $filters['min']);
                }
                if ($filters['max'] !== null) {
                    $q->where('price', '<=', $filters['max']);
                }
                if ($filters['offer']) {
                    $q->whereColumn('compare_price', '>', 'price');
                }
                if ($filters['stock']) {
                    $q->where('stock', '>', 0);
                }
            });
        }

        if ($filters['stock']) {
            self::orderableNow($query);
        }

        match ($filters['sort']) {
            'price_asc' => $query->orderBy('min_price'),
            'price_desc' => $query->orderByDesc('min_price'),
            'popular' => $query->orderByDesc('sold_count'),
            default => $query->latest(),
        };

        $products = $query->orderByDesc('id')->paginate(12)->withQueryString();

        // a stale or shared link past the end would say "nothing found" although there are results
        if ($products->currentPage() > $products->lastPage()) {
            return redirect($products->url($products->lastPage()));
        }

        return view('store.products.index', [
            'products' => $products,
            'categories' => $categories,
            'current' => $categories->firstWhere('slug', $filters['category']),
            'filters' => $filters,
            'sorts' => self::SORTS,
        ]);
    }

    public function show(Request $request, Product $product)
    {
        $product->load(['category', 'activeVariants', 'approvedReviews.user']);
        abort_unless($product->is_active && $product->category?->is_active, 404);

        // same category first, then the best sellers
        $related = self::visible()
            ->has('activeVariants')
            ->with(['category', 'activeVariants'])
            ->whereKeyNot($product->id)
            ->orderByRaw('case when category_id = ? then 0 else 1 end', [$product->category_id])
            ->orderByDesc('sold_count')
            ->take(4)
            ->get();

        $user = $request->user();

        return view('store.products.show', [
            'product' => $product,
            'reviews' => $product->approvedReviews,
            'average' => round((float) $product->approvedReviews->avg('rating'), 1),
            'canReview' => ReviewController::canReview($user, $product),
            'myReview' => $user ? $product->reviews()->where('user_id', $user->id)->first() : null,
            'wished' => $user ? $user->wishlist()->whereKey($product->id)->exists() : false,
            'related' => $related,
        ]);
    }
}
