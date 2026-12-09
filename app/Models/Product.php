<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'store_id', 'category_id', 'name', 'slug', 'description', 'local_story',
        'origin_province', 'origin_city', 'price', 'stock', 'weight_grams',
        'image_path', 'status', 'removal_reason', 'sold_count', 'embedding',
    ];

    protected $attributes = ['status' => 'active', 'stock' => 0, 'sold_count' => 0, 'weight_grams' => 250, 'rating_avg' => 0, 'rating_count' => 0];

    protected $casts = ['embedding' => 'array', 'rating_avg' => 'float', 'rating_count' => 'integer'];

    /** Large vector; never send it to views or JSON. */
    protected $hidden = ['embedding'];

    protected static function booted(): void
    {
        // Text the embedding is built from changed: drop the stale vector (rebuilt by EmbeddingService / products:embed).
        static::saving(function (Product $p) {
            if ($p->exists && $p->isDirty(['name', 'description', 'local_story']) && ! $p->isDirty('embedding')) {
                $p->embedding = null;
            }
        });
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(ProductCertification::class);
    }

    /** Only certifications an admin has verified are ever shown to buyers. */
    public function verifiedCertifications(): HasMany
    {
        return $this->hasMany(ProductCertification::class)->where('status', 'verified')->orderBy('type');
    }

    public function verifiedCertification(string $type): ?ProductCertification
    {
        return ($this->relationLoaded('verifiedCertifications') ? $this->verifiedCertifications : $this->verifiedCertifications()->get())
            ->firstWhere('type', $type);
    }

    /** Recalculate the cached rating summary from the reviews table. */
    public function refreshRating(): void
    {
        $agg = $this->reviews()->selectRaw('count(*) as n, avg(rating) as avg')->first();
        $this->forceFill([
            'rating_count' => (int) $agg->n,
            'rating_avg' => round((float) $agg->avg, 2),
        ])->saveQuietly();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(ProductFaq::class);
    }

    /** Products a buyer is allowed to see: active, in an approved store. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereHas('store', fn ($q) => $q->where('status', 'approved'));
    }

    /** Visible and purchasable right now. The chatbot only recommends these. */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->visible()->where('stock', '>', 0);
    }

    public function isPurchasable(): bool
    {
        return $this->status === 'active' && $this->stock > 0 && $this->store?->status === 'approved';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        // Without the public/storage link (php artisan storage:link) the file is served through a route.
        return is_dir(public_path('storage'))
            ? asset('storage/'.$this->image_path)
            : route('media.show', ['path' => $this->image_path]);
    }

    /** Deterministic tile colour for products without photos. */
    public function tileHue(): int
    {
        return crc32($this->category?->slug ?? 'x') % 360;
    }
}
