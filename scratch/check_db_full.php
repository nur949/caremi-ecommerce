<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
$dbs = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
echo "Databases on server: " . implode(', ', $dbs) . "\n";

$currentDb = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
echo "Current DB: $currentDb\n";

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Total tables in $currentDb: " . count($tables) . "\n";
$totalRows = 0;
foreach ($tables as $t) {
    $c = (int)$pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    $totalRows += $c;
}
$orders = (int)$pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();
echo "Orders in local: $orders\n";

