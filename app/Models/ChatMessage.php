<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'chat_session_id', 'sender', 'message', 'intent', 'filters', 'product_ids',
        'result_count', 'relaxed', 'rating', 'parser',
    ];

    protected $casts = ['filters' => 'array', 'product_ids' => 'array', 'relaxed' => 'boolean'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
