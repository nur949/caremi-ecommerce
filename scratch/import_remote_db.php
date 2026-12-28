<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();

// 1. Upload the database dump to /home/shohojkena/skinrosy_database.sql
$sqlContent = file_get_contents(__DIR__ . '/skinrosy_database.sql');
echo "Uploading SQL file (" . strlen($sqlContent) . " bytes)...\n";

$res = $cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena',
    'file' => 'skinrosy_database.sql',
    'content' => $sqlContent,
    'fallback' => 1,
]);
print_r($res);

// 2. Put import runner in public_html/skinrosy
$runner = <<<'EOT'
<?php
header('Content-Type: text/plain');
set_time_limit(300);
ini_set('memory_limit', '512M');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=shohojkena_skinrosy;charset=utf8mb4', 'shohojkena_skinrosy', 'L!9ghlrmy=e(vde.', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $file = '/home/shohojkena/skinrosy_database.sql';
    if (!file_exists($file)) {
        die("Dump file not found: $file\n");
    }

    echo "Reading dump file...\n";
    $sql = file_get_contents($file);
    
    echo "Executing dump via PDO...\n";
    $pdo->exec($sql);
    
    echo "SUCCESS!\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Imported " . count($tables) . " tables successfully.\n";

    // Check superadmin
    $stmt = $pdo->query("SELECT id, name, email, is_admin FROM users WHERE is_admin = 1");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'run_import.php',
    'content' => $runner,
    'fallback' => 1,
]);

// 3. Trigger runner
echo "Triggering import runner...\n";
$ch = curl_init('https://skinrosy.shohojkena.com/run_import.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 60,
]);
$output = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP $code\n$output\n";
