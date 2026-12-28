<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPayout extends Model
{
    public const STATUSES = ['requested' => 'Requested', 'paid' => 'Paid', 'rejected' => 'Rejected'];

    protected $fillable = ['vendor_id', 'amount', 'method', 'account', 'status', 'reference', 'note', 'processed_by', 'processed_at'];

    protected $hidden = ['account'];

    protected $casts = ['amount' => 'decimal:2', 'account' => 'encrypted', 'processed_at' => 'datetime'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
