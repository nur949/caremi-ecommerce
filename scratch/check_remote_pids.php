<?php
require 'd:/my project/caremi/scratch/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
$pdo = new PDO("mysql:host=localhost;dbname=shohojkena_skinrosy", "shohojkena_skinrosy", "L!9ghlrmy=e(vde.");

$names = [
    'K-SECRET Seoul 1988 Eye Cream%',
    'SKIN1004 Madagascar Centella Poremizing Fresh Ampoule (30ml)%',
    'Laneige Lip Sleeping Mask%',
    'Beauty of Joseon Dynasty Cream%',
];

foreach ($names as $name) {
    $stmt = $pdo->prepare("SELECT id, name FROM products WHERE name LIKE ? LIMIT 1");
    $stmt->execute([$name]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($p) {
        echo "Found: ID {$p['id']} | {$p['name']}\n";
    } else {
        echo "NOT FOUND for pattern: $name\n";
    }
}
@unlink(__FILE__);
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'check_remote_prods.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/check_remote_prods.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$res = curl_exec($ch);
curl_close($ch);
echo "Remote check:\n$res\n";
