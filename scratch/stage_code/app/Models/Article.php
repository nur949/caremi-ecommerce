<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Article extends Model
{
    public const CATEGORIES = [
        'routine' => 'Skincare Routine',
        'ingredients' => 'Ingredients Guide',
        'review' => 'Product Review',
        'concern' => 'Skin Concern',
        'tips' => 'K-Beauty Tips',
        'news' => 'News and Launches',
    ];

    protected $fillable = [
        'title', 'slug', 'category', 'excerpt', 'body', 'image', 'author', 'read_minutes',
        'is_featured', 'is_active', 'published_at', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_active', true)->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderByDesc('published_at')->latest('id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function getUrlAttribute(): string
    {
        return route('journal.show', $this->slug);
    }
}
