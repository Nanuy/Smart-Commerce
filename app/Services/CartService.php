<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Builds the cart view: items grouped by store, with re-validation on every load.
 * Warnings tell the buyer when stock or price changed since the item was added.
 */
class CartService
{
    public function __construct(private ShippingCalculator $shipping) {}

    /**
     * @return array{groups: Collection, subtotal: int, shipping: int, total: int, count: int, blocking: bool}
     */
    public function summary(User $user, ?Address $address = null): array
    {
        $items = $user->cartOrCreate()->items()->with('product.store', 'product.category')->get();

        $groups = $items->groupBy(fn ($i) => $i->product->store_id)->map(function ($items) use ($address) {
            $store = $items->first()->product->store;

            $lines = $items->map(function ($item) {
                $p = $item->product;
                $warning = null;
                $blocking = false;

                if (! $p->isPurchasable()) {
                    $warning = 'No longer available. Remove it to continue.';
                    $blocking = true;
                } elseif ($item->quantity > $p->stock) {
                    $warning = "Only {$p->stock} left. Lower the quantity to continue.";
                    $blocking = true;
                } elseif ($item->price_when_added !== $p->price) {
                    $warning = 'Price changed from Rp'.number_format($item->price_when_added, 0, ',', '.')
                        .' to Rp'.number_format($p->price, 0, ',', '.').'.';
                }

                return (object) [
                    'item' => $item,
                    'product' => $p,
                    'line_total' => $p->price * $item->quantity,
                    'warning' => $warning,
                    'blocking' => $blocking,
                ];
            });

            $subtotal = $lines->reject->blocking->sum('line_total');

            return (object) [
                'store' => $store,
                'lines' => $lines,
                'subtotal' => $subtotal,
                'shipping' => $subtotal > 0 ? $this->shipping->fee($store, $address) : 0,
            ];
        })->values();

        $subtotal = $groups->sum('subtotal');
        $shipping = $groups->sum('shipping');

        return [
            'groups' => $groups,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'count' => $items->sum('quantity'),
            'blocking' => $groups->flatMap->lines->contains->blocking,
        ];
    }
}
