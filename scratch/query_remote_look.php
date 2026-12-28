<?php
require __DIR__ . '/CPanel.php';

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
$pdo = new PDO("mysql:host=localhost;dbname=shohojkena_skinrosy", "shohojkena_skinrosy", "L!9ghlrmy=e(vde.", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$looks = $pdo->query("SELECT * FROM looks")->fetchAll(PDO::FETCH_ASSOC);
echo "LOOKS:\n";
print_r($looks);

$items = $pdo->query("SELECT li.*, p.title as product_title FROM look_items li LEFT JOIN products p ON p.id = li.product_id")->fetchAll(PDO::FETCH_ASSOC);
echo "LOOK ITEMS:\n";
print_r($items);
EOT;

$cp = new CPanel();
$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'query_look.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/query_look.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
