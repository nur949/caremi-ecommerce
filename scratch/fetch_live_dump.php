<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$dumpScript = <<<'EOT'
<?php
header('Content-Type: text/plain');
try {
    $pdo = new PDO('mysql:host=localhost;dbname=shohojkena_skinrosy;charset=utf8mb4', 'shohojkena_skinrosy', 'L!9ghlrmy=e(vde.', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    
    $output = "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
        $output .= "DROP TABLE IF EXISTS `{$table}`;\n";
        $output .= $create['Create Table'] . ";\n\n";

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
    echo $output;
} catch (Exception $e) {
    http_response_code(500);
    echo "ERROR: " . $e->getMessage();
}
EOT;

$saveRes = $cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'dump_live_sql.php',
    'content' => $dumpScript,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/dump_live_sql.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 30,
]);
$sql = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200 && strlen($sql) > 10000) {
    file_put_contents(__DIR__ . '/../database/live_skinrosy_database.sql', $sql);
    echo "Saved live DB dump to database/live_skinrosy_database.sql (" . strlen($sql) . " bytes)\n";
} else {
    echo "Error fetching live SQL: HTTP $httpCode\n";
}

// Clean up endpoint on live
$cp->uapi('Fileman', 'fileop', [
    'op' => 'unlink',
    'sourcefiles' => '/home/shohojkena/public_html/skinrosy/dump_live_sql.php',
]);
