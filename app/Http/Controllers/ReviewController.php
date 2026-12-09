<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;

/** Buyers review a product once, and only from one of their completed orders that contains it. */
class ReviewController extends Controller
{
    public function store(Request $request, Order $order, Product $product)
    {
        $user = $request->user();
        abort_unless($order->buyer_id === $user->id, 404);

        if ($order->status !== 'completed') {
            return back()->with('error', 'You can review products once the order is completed.');
        }
        if (! $order->items()->where('product_id', $product->id)->exists()) {
            abort(404);
        }
        if (ProductReview::where('product_id', $product->id)->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'You have already reviewed this product.');
        }

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:'.ProductReview::MAX_COMMENT,
        ], ['rating.required' => 'Choose a star rating.']);

        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'rating' => $data['rating'],
            'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null,
        ]);

        $product->store->owner->sendNotice(
            'New review',
            "{$user->name} gave {$product->name} {$data['rating']} ".str('star')->plural($data['rating']).'.',
            route('seller.reviews.index'),
        );

        return back()->with('status', 'Thanks for your review!');
    }
}
