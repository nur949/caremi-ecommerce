<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$res = $cp->uapi('Fileman', 'list_files', ['dir' => '/home/shohojkena']);
foreach ($res['data'] ?? [] as $f) {
    echo $f['file'] . " (" . ($f['type'] ?? '') . ")\n";
}
