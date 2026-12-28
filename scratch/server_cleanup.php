<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

$tempFiles = [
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

$res = $cp->uapi('Fileman', 'delete_files', [
    'files' => implode(',', $tempFiles),
]);

echo "Cleanup response:\n";
print_r($res);
