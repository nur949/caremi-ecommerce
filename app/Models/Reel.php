<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reel extends Model
{
    public const TAGS = [
        'routine' => 'Routine',
        'demo' => 'Product demo',
        'ingredient' => 'Ingredient',
        'texture' => 'Texture check',
        'unboxing' => 'Unboxing',
        'campaign' => 'Campaign',
    ];

    protected $fillable = ['title', 'caption', 'tag', 'video', 'youtube_url', 'poster', 'product_id', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($sq) => $sq->whereNotNull('video')->orWhereNotNull('youtube_url'))
            ->orderBy('sort_order')
            ->latest('id');
    }

    public function getTagLabelAttribute(): string
    {
        return self::TAGS[$this->tag] ?? ucfirst((string) $this->tag);
    }

    public function isYouTube(): bool
    {
        if (! empty($this->video)) {
            return false;
        }
        $target = $this->youtube_url;
        return $target && (bool) preg_match('#(?:youtube\.com|youtu\.be)#i', (string) $target);
    }

    public function getYouTubeIdAttribute(): ?string
    {
        $url = $this->youtube_url ?: $this->video;
        if (! $url) {
            return null;
        }
        if (preg_match('#(?:youtu\.be/|youtube\.com/(?:embed/|v/|shorts/|watch\?v=|watch\?.+&v=))([\w-]{11})#i', $url, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public function getYouTubeEmbedUrlAttribute(): ?string
    {
        $id = $this->youtube_id;
        if (! $id) {
            return null;
        }
        return 'https://www.youtube-nocookie.com/embed/'.$id.'?autoplay=1&mute=1&playsinline=1&rel=0&modestbranding=1&loop=1&playlist='.$id;
    }

    public function getPosterUrlAttribute(): ?string
    {
        if ($this->poster) {
            return media($this->poster);
        }
        if ($this->youtube_id) {
            return 'https://img.youtube.com/vi/'.$this->youtube_id.'/hqdefault.jpg';
        }
        return null;
    }
}
