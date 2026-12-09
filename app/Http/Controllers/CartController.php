<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, CartService $carts)
    {
        $address = $request->user()->addresses()->orderByDesc('is_default')->first();

        return view('cart.index', $carts->summary($request->user(), $address) + ['address' => $address]);
    }

    public function add(Request $request, Product $product)
    {
        $qty = (int) $request->validate(['quantity' => 'nullable|integer|min:1|max:99'])['quantity'] ?: 1;

        if (! $product->isPurchasable()) {
            return $this->respond($request, false, 'Sorry, this product is not available right now.');
        }
        if ($product->store->user_id === $request->user()->id) {
            return $this->respond($request, false, "You can't buy from your own store.");
        }

        $cart = $request->user()->cartOrCreate();
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $wanted = ($item->exists ? $item->quantity : 0) + $qty;
        $newQty = min($wanted, $product->stock);
        $item->fill(['quantity' => $newQty, 'price_when_added' => $product->price])->save();

        $message = $newQty < $wanted
            ? "Added. Only {$product->stock} in stock, so your cart has {$newQty}."
            : ($qty > 1 ? "{$qty} × {$product->name} added to your cart." : "{$product->name} added to your cart.");

        return $this->respond($request, true, $message, $cart->items()->sum('quantity'));
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);
        $qty = (int) $request->validate(['quantity' => 'required|integer|min:0|max:99'])['quantity'];

        if ($qty === 0) {
            $item->delete();
        } else {
            $item->update(['quantity' => min($qty, max(1, $item->product->stock))]);
        }

        return back();
    }

    public function remove(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);
        $item->delete();

        return back()->with('status', 'Item removed.');
    }

    /** Accept the new price shown in a "price changed" warning. */
    public function acceptPrice(Request $request, CartItem $item)
    {
        $this->authorizeItem($request, $item);
        $item->update(['price_when_added' => $item->product->price]);

        return back();
    }

    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
    }

    private function respond(Request $request, bool $ok, string $message, ?int $count = null)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'count' => $count], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'status' : 'error', $message);
    }
}
