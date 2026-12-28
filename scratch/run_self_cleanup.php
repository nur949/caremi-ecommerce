<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$script = <<<'EOT'
<?php
header('Content-Type: text/plain');
$files = [
    '/home/shohojkena/skinrosy_code.zip',
    '/home/shohojkena/skinrosy_public.zip',
    '/home/shohojkena/public_html/skinrosy/test_ping.php',
    '/home/shohojkena/public_html/skinrosy/test_exec.php',
    '/home/shohojkena/public_html/skinrosy/test_rename.php',
    '/home/shohojkena/public_html/skinrosy/run_copy_public.php',
    '/home/shohojkena/public_html/skinrosy/upload_receiver.php',
    '/home/shohojkena/public_html/skinrosy/check_settings.php',
    '/home/shohojkena/public_html/skinrosy/artisan_clear.php',
    '/home/shohojkena/public_html/skinrosy/clean_slash.php',
];
foreach ($files as $f) {
    if (file_exists($f)) {
        unlink($f);
        echo "Deleted: $f\n";
    }
}
@unlink(__FILE__);
echo "Self deleted: " . __FILE__ . "\n";
EOT;

$cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'do_cleanup.php',
    'content' => $script,
    'fallback' => 1,
]);

$ch = curl_init('https://skinrosy.shohojkena.com/do_cleanup.php');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 15,
]);
$res = curl_exec($ch);
curl_close($ch);
echo $res;
