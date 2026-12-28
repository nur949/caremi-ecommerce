<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
@unlink('/home/shohojkena/public_html/skinrosy/flush_cache.php');
@unlink('/home/shohojkena/public_html/skinrosy/check_db_config.php');
@unlink(__FILE__);
echo "Cleaned up.\n";
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'final_clean.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/final_clean.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
