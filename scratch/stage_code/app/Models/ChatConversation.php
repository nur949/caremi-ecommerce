<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    protected $fillable = [
        'uuid', 'customer_id', 'order_id', 'ip', 'device_id', 'user_agent', 'status',
        'messages_count', 'strikes', 'flag_reason', 'draft', 'draft_token', 'last_message_at',
    ];

    protected $casts = ['draft' => 'array', 'last_message_at' => 'datetime'];

    protected $hidden = ['draft_token'];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }
}
