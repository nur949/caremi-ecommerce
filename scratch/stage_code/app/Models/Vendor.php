<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/** A seller on the marketplace. Logs in to the vendor panel with its own guard. */
class Vendor extends Authenticatable
{
    public const STATUSES = ['pending' => 'Waiting for approval', 'approved' => 'Approved', 'suspended' => 'Suspended', 'rejected' => 'Rejected'];

    public const PAYOUT_METHODS = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank transfer'];

    protected $fillable = ['shop_name', 'owner_name', 'email', 'phone', 'password', 'logo', 'address', 'about', 'trade_license', 'payout_method', 'payout_account'];

    protected $hidden = ['password', 'remember_token', 'payout_account'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'payout_account' => 'encrypted',
            'commission_rate' => 'decimal:2',
            'approved_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Vendor $vendor) {
            $vendor->phone = bd_phone($vendor->phone) ?? $vendor->phone;
            $vendor->slug ??= self::uniqueSlug($vendor->shop_name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(VendorOrder::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(VendorLedger::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(VendorPayout::class);
    }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', 'approved');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /** The vendor's own rate, or the marketplace default from settings. */
    public function commissionRate(): float
    {
        return $this->commission_rate !== null ? (float) $this->commission_rate : (float) setting('vendor_commission', 10);
    }

    /** Settled earnings minus payouts and adjustments. */
    public function balance(): float
    {
        return round((float) $this->ledger()->sum('amount'), 2);
    }

    /** What can be requested now: balance minus payouts still waiting for admin. */
    public function availableBalance(): float
    {
        return max(round($this->balance() - (float) $this->payouts()->where('status', 'requested')->sum('amount'), 2), 0);
    }

    /** Earnings from orders that are not delivered yet. */
    public function pendingEarnings(): float
    {
        return round((float) $this->orders()->whereNull('settled_at')
            ->whereHas('order', fn ($o) => $o->whereNotIn('status', Order::RELEASED))->sum('earning'), 2);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
