<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ingredient extends Model
{
    protected $fillable = [
        'name', 'slug', 'icon', 'tagline', 'description', 'benefits', 'good_for', 'image',
        'sort_order', 'is_active', 'meta_title', 'meta_description',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /** Benefits are stored one per line. */
    public function getBenefitListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->benefits))));
    }

    public function getUrlAttribute(): string
    {
        return route('ingredient', $this->slug);
    }
}
