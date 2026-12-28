<?php

namespace App\Models;

use App\Services\Ai\QuickAnswers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A saved answer to a common shopper question. The chat replies with it straight away,
 * without calling the AI model. Placeholders like {inside_fee} and {hotline} are filled
 * from settings at reply time, and "products" answers run a live catalogue search.
 */
class ChatAnswer extends Model
{
    public const LANGUAGES = ['en' => 'English', 'banglish' => 'Banglish', 'bn' => 'Bangla'];

    public const SOURCES = ['seed' => 'Built in', 'learned' => 'Learned from AI', 'manual' => 'Added by admin'];

    protected $fillable = ['question', 'language', 'answer', 'action', 'action_args', 'source', 'hits', 'is_active'];

    protected $casts = ['action_args' => 'array', 'is_active' => 'boolean', 'hits' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (ChatAnswer $answer) {
            $answer->normalized = QuickAnswers::normalize($answer->question);
            $answer->source ??= 'manual';
        });
        static::saved(fn () => Cache::forget(QuickAnswers::CACHE_KEY));
        static::deleted(fn () => Cache::forget(QuickAnswers::CACHE_KEY));
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Settings changed: learned answers may quote old fees or phone numbers. */
    public static function forgetLearned(): void
    {
        static::where('source', 'learned')->delete();
        Cache::forget(QuickAnswers::CACHE_KEY);
    }
}
