<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Look extends Model
{
    protected $fillable = ['title', 'subtitle', 'image', 'hotspots', 'is_active', 'sort_order'];

    protected $casts = ['hotspots' => 'array', 'is_active' => 'boolean'];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Pins with their products, in the order they were placed. Pins whose product is hidden,
     * deleted or out of stock are left out so the look never offers what cannot be bought.
     *
     * @return array<int, array{x: float, y: float, product: Product}>
     */
    public function pins(): array
    {
        $spots = collect($this->hotspots ?? []);
        /** @var Collection<int, Product> $products */
        $products = Product::active()->whereIn('id', $spots->pluck('product_id'))->get()->keyBy('id');

        return $spots->map(fn ($s) => isset($products[$s['product_id']]) && $products[$s['product_id']]->in_stock
            ? ['x' => (float) $s['x'], 'y' => (float) $s['y'], 'product' => $products[$s['product_id']]]
            : null)->filter()->values()->all();
    }
}
