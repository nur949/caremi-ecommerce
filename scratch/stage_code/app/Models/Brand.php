<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    protected $fillable = [
        'name', 'slug', 'country', 'tagline', 'description', 'logo', 'banner',
        'is_featured', 'sort_order', 'is_active', 'meta_title', 'meta_description',
    ];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean'];

    protected static function booted(): void
    {
        // products.brand mirrors the name so search and the card label keep working without a join.
        static::saved(function (Brand $brand) {
            if ($brand->wasChanged('name')) {
                $brand->products()->update(['brand' => $brand->name]);
            }
        });
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function getUrlAttribute(): string
    {
        return route('brand', $this->slug);
    }
}
