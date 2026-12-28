<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
$dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();

$output = "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n";

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    // Create table statement
    $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
    $output .= "DROP TABLE IF EXISTS `{$table}`;\n";
    $output .= $create['Create Table'] . ";\n\n";

    // Data
    $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rows)) {
        $cols = array_keys($rows[0]);
        $colList = implode('`, `', $cols);
        $output .= "INSERT INTO `{$table}` (`{$colList}`) VALUES\n";
        $valRows = [];
        foreach ($rows as $row) {
            $vals = array_map(function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote((string)$v);
            }, array_values($row));
            $valRows[] = "(" . implode(', ', $vals) . ")";
        }
        $output .= implode(",\n", $valRows) . ";\n\n";
    }
}

$output .= "SET FOREIGN_KEY_CHECKS=1;\n";
$dumpFile = __DIR__ . '/skinrosy_database.sql';
file_put_contents($dumpFile, $output);
echo "Dumped " . count($tables) . " tables to {$dumpFile} (size: " . filesize($dumpFile) . " bytes)\n";
