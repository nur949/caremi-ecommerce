<?php
require 'd:/my project/caremi/vendor/autoload.php';
$app = require 'd:/my project/caremi/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$prods = \App\Models\Product::with('category')->where('is_active', true)->get();
foreach ($prods as $p) {
    echo "ID: {$p->id} | {$p->name} | Cat: " . ($p->category->name ?? 'None') . PHP_EOL;
}
