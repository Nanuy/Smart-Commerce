<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCertification extends Model
{
    /** type => [badge label, full name, hint for the seller form] */
    public const TYPES = [
        'halal_mui' => ['Halal MUI', 'Halal certificate (MUI / BPJPH)', 'e.g. ID00410000123450122'],
        'pirt' => ['PIRT', 'PIRT home-industry food permit', 'e.g. 2063205010123-25'],
        'bpom' => ['BPOM', 'BPOM registration (MD / ML)', 'e.g. MD 224510001234'],
    ];

    protected $fillable = ['product_id', 'type', 'number', 'document_path', 'status', 'rejection_reason', 'verified_by', 'verified_at'];

    protected $casts = ['verified_at' => 'datetime'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeVerified(Builder $q): Builder
    {
        return $q->where('status', 'verified');
    }

    public function label(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function fullName(): string
    {
        return self::TYPES[$this->type][1] ?? $this->type;
    }
}
