<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Checkout;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Checkout rules:
 * 1. Re-validate every cart line against live stock and price.
 * 2. Create ONE checkout and ONE order per store.
 * 3. Reserve stock immediately (decrement), so two buyers cannot buy the last item.
 * 4. Unpaid checkouts expire after PAYMENT_WINDOW_MINUTES and release their stock.
 */
class CheckoutService
{
    public const PAYMENT_WINDOW_MINUTES = 60;

    public function __construct(private ShippingCalculator $shipping, private OrderService $orders) {}

    public function placeOrder(User $user, Address $address): Checkout
    {
        return DB::transaction(function () use ($user, $address) {
            $cart = $user->cartOrCreate();
            $items = $cart->items()->with('product.store')->get();

            if ($items->isEmpty()) {
                throw new RuntimeException('Your cart is empty.');
            }

            // Lock product rows so concurrent checkouts cannot oversell.
            $products = Product::whereIn('id', $items->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

            foreach ($items as $item) {
                $p = $products[$item->product_id];
                if ($p->status !== 'active' || $p->store->status !== 'approved') {
                    throw new RuntimeException("{$p->name} is no longer available.");
                }
                if ($p->stock < $item->quantity) {
                    throw new RuntimeException("Only {$p->stock} left of {$p->name}.");
                }
            }

            $checkout = $user->checkouts()->create([
                'code' => 'SC-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
                'shipping_address' => $address->oneLine(),
                'shipping_province' => $address->province,
                'subtotal' => 0, 'shipping_total' => 0, 'grand_total' => 0, 'payment_status' => 'unpaid',
                'expires_at' => now()->addMinutes(self::PAYMENT_WINDOW_MINUTES),
            ]);

            $subtotal = 0;
            $shippingTotal = 0;

            foreach ($items->groupBy(fn ($i) => $i->product->store_id) as $storeItems) {
                $store = $storeItems->first()->product->store;
                $orderSubtotal = $storeItems->sum(fn ($i) => $products[$i->product_id]->price * $i->quantity);
                $fee = $this->shipping->fee($store, $address);

                $order = $checkout->orders()->create([
                    'store_id' => $store->id,
                    'buyer_id' => $user->id,
                    'code' => 'ORD-'.strtoupper(Str::random(8)),
                    'status' => 'unpaid',
                    'subtotal' => $orderSubtotal,
                    'shipping_fee' => $fee,
                    'total' => $orderSubtotal + $fee,
                ]);

                foreach ($storeItems as $item) {
                    $p = $products[$item->product_id];
                    $order->items()->create([
                        'product_id' => $p->id,
                        'product_name' => $p->name,
                        'price_at_purchase' => $p->price,
                        'quantity' => $item->quantity,
                        'line_total' => $p->price * $item->quantity,
                    ]);
                    $p->decrement('stock', $item->quantity); // Reserve
                }

                $subtotal += $orderSubtotal;
                $shippingTotal += $fee;
            }

            $checkout->update([
                'subtotal' => $subtotal,
                'shipping_total' => $shippingTotal,
                'grand_total' => $subtotal + $shippingTotal,
            ]);

            $cart->items()->delete();

            return $checkout;
        });
    }

    /** Simulated payment success. */
    public function pay(Checkout $checkout, string $method): void
    {
        if ($checkout->payment_status !== 'unpaid') {
            throw new RuntimeException('This checkout is no longer waiting for payment.');
        }
        if ($checkout->expires_at->isPast()) {
            $this->expire($checkout);
            throw new RuntimeException('The payment window has expired and the order was cancelled.');
        }

        DB::transaction(function () use ($checkout, $method) {
            $checkout->update(['payment_status' => 'paid', 'payment_method' => $method, 'paid_at' => now()]);

            foreach ($checkout->orders()->with('items')->get() as $order) {
                $this->orders->advance($order, 'paid');
                foreach ($order->items as $item) {
                    $item->product?->increment('sold_count', $item->quantity);
                }
            }
        });
    }

    /** Simulated payment failure: the buyer may try again until the window closes. */
    public function failPayment(Checkout $checkout): void
    {
        // Nothing changes in the data; failure is shown to the buyer, who can retry.
    }

    public function cancel(Checkout $checkout, string $by = 'buyer', string $reason = 'Cancelled before payment'): void
    {
        DB::transaction(function () use ($checkout, $by, $reason) {
            $checkout->update(['payment_status' => 'cancelled']);
            foreach ($checkout->orders as $order) {
                if ($order->status === 'unpaid') {
                    $this->orders->cancel($order, $by, $reason);
                }
            }
        });
    }

    public function expire(Checkout $checkout): void
    {
        $this->cancel($checkout, 'system', 'Payment window expired');
    }
}
