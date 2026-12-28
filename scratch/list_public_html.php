<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$res = $cp->uapi('Fileman', 'list_files', ['dir' => '/home/shohojkena/public_html']);
print_r(array_column($res['data'] ?? [], 'file'));
