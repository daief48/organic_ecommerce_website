<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $products = ProductController::visible()
            ->with(['category', 'activeVariants'])
            ->whereIn('products.id', $request->user()->wishlist()->select('products.id'))
            ->orderByDesc('id')
            ->paginate(12);

        // removing the last item of the last page must not look like an empty list
        if ($products->currentPage() > $products->lastPage()) {
            $request->session()->reflash();

            return redirect($products->url($products->lastPage()));
        }

        return view('store.wishlist', ['products' => $products]);
    }

    public function toggle(Request $request, Product $product)
    {
        $wishlist = $request->user()->wishlist();

        // removing is always allowed, even if the product was hidden since
        if ($wishlist->detach($product->id)) {
            return back()->with('success', 'পছন্দের তালিকা থেকে সরানো হয়েছে।');
        }

        abort_unless($product->is_active && $product->category?->is_active, 404);
        $wishlist->syncWithoutDetaching([$product->id]);

        return back()->with('success', 'পছন্দের তালিকায় যোগ হয়েছে।');
    }
}
