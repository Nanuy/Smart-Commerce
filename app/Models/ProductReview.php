<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReview extends Model
{
    public const MAX_COMMENT = 500;

    protected $fillable = ['product_id', 'user_id', 'order_id', 'rating', 'comment', 'seller_reply', 'replied_at'];

    protected $casts = ['rating' => 'integer', 'replied_at' => 'datetime'];

    protected static function booted(): void
    {
        // Keep the cached summary on products in sync.
        static::saved(fn (ProductReview $r) => $r->product?->refreshRating());
        static::deleted(fn (ProductReview $r) => $r->product?->refreshRating());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function hasReply(): bool
    {
        return $this->seller_reply !== null;
    }
}
