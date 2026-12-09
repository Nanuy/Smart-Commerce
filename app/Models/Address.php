<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = ['user_id', 'label', 'recipient_name', 'phone', 'street', 'city', 'province', 'postal_code', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function oneLine(): string
    {
        return "{$this->recipient_name} ({$this->phone}), {$this->street}, {$this->city}, {$this->province} {$this->postal_code}";
    }
}
