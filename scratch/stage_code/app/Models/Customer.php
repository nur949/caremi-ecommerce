<?php

namespace App\Models;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/** Storefront shopper account (separate from admin users). */
class Customer extends Authenticatable
{
    use Notifiable;

    public const WHOLESALE_STATUSES = ['pending' => 'Waiting for approval', 'approved' => 'Approved', 'rejected' => 'Not approved'];

    protected $fillable = ['name', 'phone', 'email', 'password', 'address', 'city', 'area', 'is_active', 'business_name', 'business_address'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'wholesale_requested_at' => 'datetime',
            'wholesale_approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Accounts added from the admin panel get a random password; the shopper resets it.
        static::creating(function (Customer $c) {
            if (! $c->password) {
                $c->password = Str::random(32);
            }
            $c->phone = bd_phone($c->phone) ?? $c->phone;
        });
    }

    /** Approved by admin to buy at wholesale prices. */
    public function isWholesale(): bool
    {
        return $this->is_active !== false && $this->wholesale_status === 'approved';
    }

    public function getWholesaleStatusLabelAttribute(): ?string
    {
        return self::WHOLESALE_STATUSES[$this->wholesale_status] ?? null;
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function sendPasswordResetNotification($token): void
    {
        ResetPassword::createUrlUsing(fn ($user, string $token) => route('account.reset', ['token' => $token, 'email' => $user->email]));
        $this->notify(new ResetPassword($token));
    }
}
