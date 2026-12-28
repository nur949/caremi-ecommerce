<?php
require 'd:/my project/caremi/vendor/autoload.php';
$app = require 'd:/my project/caremi/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$look = \App\Models\Look::first();
if ($look) {
    echo "Look ID: " . $look->id . PHP_EOL;
    echo "Title: " . $look->title . PHP_EOL;
    echo "Image: " . $look->image . PHP_EOL;
    echo "Raw Hotspots: " . json_encode($look->hotspots, JSON_PRETTY_PRINT) . PHP_EOL;
    
    $spots = collect($look->hotspots ?? []);
    $products = \App\Models\Product::with('category')->whereIn('id', $spots->pluck('product_id'))->get()->keyBy('id');
    foreach ($spots as $idx => $s) {
        $p = $products[$s['product_id']] ?? null;
        if ($p) {
            echo ($idx + 1) . ". Pin #".($idx+1)." [x={$s['x']}%, y={$s['y']}%] => Product ID: {$p->id} | {$p->name} | Brand: {$p->brand} | Category: " . ($p->category->name ?? 'None') . " | Short: {$p->short_description}" . PHP_EOL;
        }
    }
}
