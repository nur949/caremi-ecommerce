<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\Text;
use Illuminate\Console\Command;

class StripEmoji extends Command
{
    protected $signature = 'caremi:strip-emoji';

    protected $description = 'Remove emoji from product names, descriptions and SEO text';

    protected const COLUMNS = [
        'name', 'short_description', 'description', 'how_to_use', 'key_ingredients',
        'full_ingredients', 'meta_title', 'meta_description',
    ];

    public function handle(): int
    {
        $changed = 0;
        Product::query()->select(array_merge(['id'], self::COLUMNS))->chunkById(100, function ($products) use (&$changed) {
            foreach ($products as $product) {
                foreach (self::COLUMNS as $column) {
                    $product->{$column} = Text::stripEmoji($product->{$column});
                }
                if ($product->isDirty()) {
                    $product->saveQuietly();
                    $changed++;
                }
            }
        });
        $this->info("$changed products cleaned.");

        return self::SUCCESS;
    }
}
