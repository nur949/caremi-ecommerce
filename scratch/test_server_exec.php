<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
echo "ZIP: " . (class_exists('ZipArchive') ? 'YES' : 'NO') . "\n";
echo "PDO: " . (class_exists('PDO') ? 'YES' : 'NO') . "\n";
echo "GD: " . (extension_loaded('gd') ? 'YES' : 'NO') . "\n";
echo "CURL: " . (extension_loaded('curl') ? 'YES' : 'NO') . "\n";
echo "MBSTRING: " . (extension_loaded('mbstring') ? 'YES' : 'NO') . "\n";
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'test_exec.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/test_exec.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
