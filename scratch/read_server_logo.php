<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$res = $cp->uapi('Fileman', 'get_file_content', [
    'dir' => '/home/shohojkena/skinrosy_app/resources/views/site/partials',
    'file' => 'logo.blade.php',
]);
echo $res['data']['content'] ?? 'NO CONTENT';
