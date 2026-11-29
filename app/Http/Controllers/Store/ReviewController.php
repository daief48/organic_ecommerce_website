<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Only customers who have a completed order containing the product may review it. */
    public static function canReview(?User $user, Product $product): bool
    {
        return $user !== null
            && ! $user->isStaff()
            && $user->orders()
                ->where('status', 'completed')
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->exists();
    }

    public function store(Request $request, Product $product)
    {
        abort_unless($product->is_active && $product->category?->is_active, 404);
        abort_unless(self::canReview($request->user(), $product), 403);

        // a line break is one character to the textarea's maxlength, but arrives as two
        if (is_string($comment = $request->input('comment'))) {
            $request->merge(['comment' => str_replace("\r\n", "\n", $comment)]);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        // one review per customer; an edited review needs approval again
        Review::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $request->user()->id],
            ['rating' => (int) $data['rating'], 'comment' => $data['comment'] ?? null, 'is_approved' => false],
        );

        return redirect()->to(route('products.show', $product).'#reviews')
            ->with('success', 'ধন্যবাদ! অনুমোদনের পর আপনার মতামত প্রকাশিত হবে।');
    }
}
