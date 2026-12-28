<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Signed money movements for a vendor: earnings are positive, payouts and reversals negative. */
class VendorLedger extends Model
{
    public const TYPES = ['earning' => 'Order earning', 'reversal' => 'Return reversal', 'payout' => 'Payout', 'adjustment' => 'Adjustment'];

    protected $table = 'vendor_ledger';

    protected $fillable = ['vendor_id', 'type', 'amount', 'note', 'order_id', 'vendor_payout_id', 'user_id'];

    protected $casts = ['amount' => 'decimal:2'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
