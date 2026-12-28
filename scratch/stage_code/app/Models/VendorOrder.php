<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The part of a customer order that one vendor has to pack, with its commission and earning. */
class VendorOrder extends Model
{
    public const FULFILLMENT = ['new' => 'New', 'packed' => 'Packed', 'handed_over' => 'Handed to Skin Rosy'];

    protected $fillable = ['order_id', 'vendor_id', 'items_total', 'commission', 'earning', 'fulfillment', 'settled_at'];

    protected $casts = ['items_total' => 'decimal:2', 'commission' => 'decimal:2', 'earning' => 'decimal:2', 'settled_at' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** This vendor's lines; load order.items first in lists to avoid a query per row. */
    public function lines()
    {
        return $this->order->items->where('vendor_id', $this->vendor_id)->values();
    }
}
