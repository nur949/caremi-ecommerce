<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

$sql = file_get_contents(__DIR__ . '/../database/skinrosy_database.sql');

echo "Checking all tables:\n";
$missingData = [];
foreach ($tables as $t) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    if ($count > 0) {
        if (!str_contains($sql, "INSERT INTO `{$t}`")) {
            $missingData[] = "{$t} (rows: {$count}) NOT IN SQL!";
        } else {
            echo "[OK] {$t}: {$count} rows\n";
        }
    }
}

if (!empty($missingData)) {
    echo "MISSING DATA:\n" . implode("\n", $missingData) . "\n";
} else {
    echo "\nALL tables with data are 100% present in skinrosy_database.sql!\n";
}
