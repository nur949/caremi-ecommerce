<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityEvent extends Model
{
    public const TYPES = [
        'sqli' => 'SQL injection',
        'xss' => 'Script injection',
        'traversal' => 'Path traversal',
        'rce' => 'Command injection',
        'scanner' => 'Vulnerability scanner',
        'prompt_injection' => 'AI prompt attack',
        'chat_abuse' => 'Chat abuse',
        'duplicate_order' => 'Duplicate order',
        'fake_order' => 'Fake order details',
        'order_velocity' => 'Too many orders',
        'fraud_history' => 'Bad delivery history',
        'rate_limit' => 'Too many requests',
    ];

    protected $fillable = ['type', 'severity', 'ip', 'device_id', 'phone', 'path', 'detail', 'action'];

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }
}
