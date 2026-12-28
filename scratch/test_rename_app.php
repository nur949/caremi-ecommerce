<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
$src = '/home/shohojkena/caremi_app';
$dst = '/home/shohojkena/skinrosy_app';

if (is_dir($dst)) {
    echo "DST ALREADY EXISTS\n";
} elseif (is_dir($src)) {
    $ok = rename($src, $dst);
    echo "RENAME RESULT: " . ($ok ? 'SUCCESS' : 'FAILED') . "\n";
} else {
    echo "SRC DOES NOT EXIST\n";
}
echo "skinrosy_app exists: " . (is_dir($dst) ? 'YES' : 'NO') . "\n";
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'test_rename.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/test_rename.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
