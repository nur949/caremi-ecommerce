<?php
require __DIR__ . '/CPanel.php';

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
$pdo = new PDO('mysql:host=localhost;dbname=shohojkena_skinrosy;charset=utf8mb4', 'shohojkena_skinrosy', 'L!9ghlrmy=e(vde.', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$stmt = $pdo->query("SELECT `key`, `value` FROM `settings` WHERE `value` LIKE '%Shohojkena%' OR `key` LIKE '%name%' OR `key` LIKE '%title%' OR `key` LIKE '%site%'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['key']} => {$row['value']}\n";
}
EOT;

$cp = new CPanel();
$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'check_settings.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/check_settings.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
