<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\ImportedHtml;
use Illuminate\Console\Command;

class CleanDescriptions extends Command
{
    protected $signature = 'caremi:clean-descriptions';

    protected $description = 'Tidy imported product descriptions into plain HTML (one-off, safe to repeat)';

    public function handle(): int
    {
        $changed = 0;
        Product::query()->whereNotNull('description')->select(['id', 'name', 'description'])->chunkById(100, function ($products) use (&$changed) {
            foreach ($products as $product) {
                $product->description = ImportedHtml::clean($product->description, $product->name);
                if ($product->isDirty('description')) {
                    $product->saveQuietly();
                    $changed++;
                }
            }
        });
        $this->info("$changed descriptions cleaned.");

        return self::SUCCESS;
    }
}
