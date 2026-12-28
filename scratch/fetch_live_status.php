<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
$pdo = new PDO('mysql:host=localhost;dbname=shohojkena_skinrosy;charset=utf8mb4', 'shohojkena_skinrosy', 'L!9ghlrmy=e(vde.', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Live tables: " . count($tables) . "\n";
$orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$variations = $pdo->query("SELECT COUNT(*) FROM product_variations")->fetchColumn();
echo "Orders: $orders\nProducts: $products\nVariations: $variations\n";

$lastOrder = $pdo->query("SELECT id, order_number, total, created_at FROM orders ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
echo "Last orders:\n";
print_r($lastOrder);
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'check_live_data.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/check_live_data.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 10,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
