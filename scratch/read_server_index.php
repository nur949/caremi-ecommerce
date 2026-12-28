<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$res = $cp->uapi('Fileman', 'get_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'index.php',
]);
echo $res['data']['content'] ?? 'NO CONTENT';
