<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Illuminate\Http\Request;

/** Reviews of the seller's products. The seller may reply once to each. */
class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user()->store;
        $filter = $request->query('filter') === 'unanswered' ? 'unanswered' : 'all';

        $reviews = ProductReview::with('product', 'user')
            ->whereHas('product', fn ($q) => $q->where('store_id', $store->id))
            ->when($filter === 'unanswered', fn ($q) => $q->whereNull('seller_reply'))
            ->latest()->paginate(15)->withQueryString();

        $summary = $store->products()->where('rating_count', '>', 0)
            ->selectRaw('sum(rating_count) as n, sum(rating_avg * rating_count) as total')->first();

        return view('seller.reviews', [
            'reviews' => $reviews,
            'filter' => $filter,
            'count' => (int) $summary->n,
            'average' => $summary->n ? round($summary->total / $summary->n, 1) : null,
            'unanswered' => ProductReview::whereHas('product', fn ($q) => $q->where('store_id', $store->id))->whereNull('seller_reply')->count(),
        ]);
    }

    public function reply(Request $request, ProductReview $review)
    {
        abort_unless($review->product->store_id === $request->user()->store->id, 404);

        if ($review->hasReply()) {
            return back()->with('error', 'You have already replied to this review.');
        }

        $reply = $request->validate(['reply' => 'required|string|max:500'])['reply'];
        $review->update(['seller_reply' => trim($reply), 'replied_at' => now()]);

        $review->user->sendNotice(
            'The seller replied',
            "{$review->product->store->name} replied to your review of {$review->product->name}.",
            route('products.show', $review->product).'#reviews',
        );

        return back()->with('status', 'Reply posted.');
    }
}
