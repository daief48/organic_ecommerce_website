<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\Review;

class HomeController extends Controller
{
    public function index()
    {
        $products = fn () => ProductController::visible()->has('activeVariants')->with(['category', 'activeVariants']);

        // the best discounted packet of each orderable product
        $offers = ProductVariant::query()
            ->with('product.category')
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereColumn('compare_price', '>', 'price')
            ->whereIn('product_id', ProductController::orderableNow(ProductController::visible())->select('products.id'))
            ->get()
            ->filter(fn (ProductVariant $v) => $v->discountPercent() > 0) // a saving that rounds to 0% is not an offer
            ->sortByDesc(fn (ProductVariant $v) => $v->discountPercent())
            ->unique('product_id')
            ->take(4)
            ->values();

        $reviews = Review::query()
            ->where('is_approved', true)
            ->whereIn('product_id', ProductController::visible()->select('products.id'));

        return view('store.home', [
            'banners' => Banner::active()->get(),
            'categories' => Category::active()
                ->withCount(['products' => fn ($q) => $q->active()->has('activeVariants')])
                ->get(),
            'featured' => $products()->where('is_featured', true)->orderByDesc('sold_count')->take(8)->get(),
            'popular' => $products()->orderByDesc('sold_count')->orderByDesc('id')->take(4)->get(),
            'offers' => $offers,
            'productCount' => ProductController::visible()->has('activeVariants')->count(),
            'reviewCount' => (clone $reviews)->count(),
            'rating' => round((float) (clone $reviews)->avg('rating'), 1),
            'reviews' => $reviews->with(['user', 'product'])->latest()->take(6)->get(),
        ]);
    }
}
