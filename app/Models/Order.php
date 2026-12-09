<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** The lifecycle, in order. Cancelled sits outside it. */
    public const FLOW = ['unpaid', 'paid', 'processing', 'shipped', 'completed'];

    public const LABELS = [
        'unpaid' => 'Waiting for payment',
        'paid' => 'Paid',
        'processing' => 'Being packed',
        'shipped' => 'Shipped',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    /** Buyers may cancel only before the seller starts packing. */
    public const BUYER_CANCELLABLE = ['unpaid', 'paid'];

    /** Days after shipping before the system marks an order completed. */
    public const AUTO_COMPLETE_DAYS = 7;

    protected $fillable = [
        'checkout_id', 'store_id', 'buyer_id', 'code', 'status', 'subtotal', 'shipping_fee', 'total',
        'tracking_number', 'cancelled_by', 'cancel_reason',
        'paid_at', 'processing_at', 'shipped_at', 'completed_at', 'cancelled_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime', 'processing_at' => 'datetime', 'shipped_at' => 'datetime',
        'completed_at' => 'datetime', 'cancelled_at' => 'datetime',
    ];

    public function checkout(): BelongsTo
    {
        return $this->belongsTo(Checkout::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function canBeCancelledByBuyer(): bool
    {
        return in_array($this->status, self::BUYER_CANCELLABLE, true);
    }

    /** Next status the SELLER can move this order to, or null. */
    public function nextSellerStatus(): ?string
    {
        return match ($this->status) {
            'paid' => 'processing',
            'processing' => 'shipped',
            default => null,
        };
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
