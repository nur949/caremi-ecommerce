<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();

// Let's test copying caremi_app to skinrosy_app
$res = $cp->uapi('Fileman', 'fileop', [
    'op' => 'copy',
    'sourcefiles' => '/home/shohojkena/caremi_app',
    'destfiles' => '/home/shohojkena/skinrosy_app',
    'overwrite' => 1,
]);
print_r($res);
