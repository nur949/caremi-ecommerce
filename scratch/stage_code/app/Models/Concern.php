<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Concern extends Model
{
    protected $fillable = [
        'name', 'slug', 'icon', 'tagline', 'description', 'image',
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

    public function getUrlAttribute(): string
    {
        return route('concern', $this->slug);
    }
}
