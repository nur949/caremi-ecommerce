<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$testDbScript = <<<'EOT'
<?php
header('Content-Type: text/plain');
try {
    $pdo = new PDO('mysql:host=localhost;dbname=shohojkena_skinrosy;charset=utf8mb4', 'shohojkena_skinrosy', 'L!9ghlrmy=e(vde.', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "DB CONNECT SUCCESS!\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables count: " . count($tables) . "\n";
    print_r($tables);
} catch (Exception $e) {
    echo "DB ERROR: " . $e->getMessage() . "\n";
}
EOT;

$saveRes = $cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'test_db.php',
    'content' => $testDbScript,
    'fallback' => 1,
]);
print_r($saveRes);

$ch = curl_init('https://skinrosy.shohojkena.com/test_db.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 10,
]);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "HTTP: $code\nResult:\n" . $res;
