<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    public const TYPES = ['order' => 'Order Update', 'shipping' => 'Shipping', 'delivered' => 'Delivered', 'promotion' => 'Promotion', 'manual' => 'Manual'];

    protected $fillable = ['phone', 'message', 'type', 'status', 'parts', 'response', 'order_id', 'user_id'];
}
