<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One image card inside a home section: trending promos, round category pictures, wide offers, brand offers. */
class HomeTile extends Model
{
    protected $fillable = ['home_section_id', 'image', 'title', 'subtitle', 'badge', 'url', 'brand_id', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function section(): BelongsTo
    {
        return $this->belongsTo(HomeSection::class, 'home_section_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Where the card leads: its own link, else the brand page. */
    public function link(): string
    {
        if ($this->url) {
            return $this->url;
        }

        return $this->brand ? route('brand', $this->brand->slug) : route('shop');
    }
}
