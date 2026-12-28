<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsTemplate extends Model
{
    /** Order events that can send an SMS automatically: key => [label, when]. */
    public const EVENTS = [
        'order_placed' => ['Order Confirmation', 'Send SMS when an order is placed'],
        'shipped' => ['Order Shipped', 'Send SMS when order is shipped'],
        'delivered' => ['Order Delivered', 'Send SMS when order is delivered'],
        'cancelled' => ['Order Cancelled', 'Send SMS when order is cancelled'],
    ];

    public const PLACEHOLDERS = ['{customer_name}', '{order_id}', '{order_status}', '{total}', '{courier}', '{tracking_id}', '{site_name}'];

    protected $fillable = ['name', 'event', 'body'];
}
