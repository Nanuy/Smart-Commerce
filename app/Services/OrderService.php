<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place order status changes. Enforces the lifecycle:
 * unpaid -> paid -> processing -> shipped -> completed, with cancelled allowed from unpaid/paid.
 */
class OrderService
{
    private const ALLOWED = [
        'unpaid' => ['paid', 'cancelled'],
        'paid' => ['processing', 'cancelled'],
        'processing' => ['shipped'],
        'shipped' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function advance(Order $order, string $to, ?string $tracking = null): Order
    {
        if (! in_array($to, self::ALLOWED[$order->status] ?? [], true)) {
            throw new InvalidArgumentException("An order cannot move from {$order->status} to {$to}.");
        }
        if ($to === 'shipped' && ! $tracking) {
            throw new InvalidArgumentException('A tracking number is required to mark an order as shipped.');
        }
        if ($to === 'cancelled') {
            throw new InvalidArgumentException('Use cancel() to cancel an order.');
        }

        $order->update(array_filter([
            'status' => $to,
            "{$to}_at" => now(),
            'tracking_number' => $tracking,
        ], fn ($v) => $v !== null));

        $order->loadMissing('store.owner', 'buyer');

        match ($to) {
            'paid' => $order->store->owner->sendNotice('New paid order', "Order {$order->code} is paid and ready to pack.", route('seller.orders.show', $order)),
            'processing' => $order->buyer->sendNotice('Order being packed', "{$order->store->name} is packing order {$order->code}.", route('orders.show', $order)),
            'shipped' => $order->buyer->sendNotice('Order shipped', "Order {$order->code} is on its way. Tracking: {$tracking}.", route('orders.show', $order)),
            'completed' => $order->store->owner->sendNotice('Order completed', "Order {$order->code} was received by the buyer.", route('seller.orders.show', $order)),
            default => null,
        };

        return $order;
    }

    /** Cancels and releases the reserved stock. */
    public function cancel(Order $order, string $by, string $reason): Order
    {
        if (! in_array('cancelled', self::ALLOWED[$order->status] ?? [], true)) {
            throw new InvalidArgumentException('This order can no longer be cancelled.');
        }

        DB::transaction(function () use ($order, $by, $reason) {
            $wasPaid = $order->status === 'paid';

            foreach ($order->items as $item) {
                $item->product?->increment('stock', $item->quantity);
                if ($wasPaid) {
                    $item->product?->decrement('sold_count', min($item->quantity, $item->product->sold_count));
                }
            }

            $order->update([
                'status' => 'cancelled', 'cancelled_at' => now(),
                'cancelled_by' => $by, 'cancel_reason' => $reason,
            ]);
        });

        $order->loadMissing('store.owner', 'buyer');
        if ($by === 'buyer' && $order->paid_at) {
            $order->store->owner->sendNotice('Order cancelled', "The buyer cancelled order {$order->code}.", route('seller.orders.show', $order));
        }
        if ($by === 'seller') {
            $order->buyer->sendNotice('Order cancelled by seller', "{$order->store->name} cancelled order {$order->code}: {$reason}", route('orders.show', $order));
        }

        return $order;
    }
}
