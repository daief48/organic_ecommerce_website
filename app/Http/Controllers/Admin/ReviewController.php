<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::query()
            ->with(['product', 'user'])
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('comment', 'like', "%{$term}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"))
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))))
            ->when($request->query('status'), fn ($q, $status) => $q->where('is_approved', $status === 'approved'))
            ->when($request->query('rating'), fn ($q, $rating) => $q->where('rating', $rating))
            ->latest()->latest('id')
            ->paginate(15)->withQueryString();

        $pendingCount = Review::where('is_approved', false)->count();

        $stats = [
            'total' => Review::count(),
            'average' => Review::where('is_approved', true)->avg('rating'),
        ];

        // approved reviews per star, for the breakdown bars
        $ratingCounts = Review::where('is_approved', true)->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');

        return view('admin.reviews.index', compact('reviews', 'pendingCount', 'stats', 'ratingCounts'));
    }

    /**
     * Show or hide on the product page. The form says which, so a double click or a stale page
     * can not undo it; without it the state is toggled.
     */
    public function approve(Request $request, Review $review)
    {
        $review->update(['is_approved' => $request->has('approved') ? $request->boolean('approved') : ! $review->is_approved]);

        return back()->with('success', $review->is_approved ? 'মতামতটি অনুমোদন করা হয়েছে।' : 'মতামতটির অনুমোদন তুলে নেওয়া হয়েছে।');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'মতামত মুছে ফেলা হয়েছে।');
    }
}
