<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$res = $cp->uapi('Fileman', 'list_files', ['dir' => '/home/shohojkena/public_html/skinrosy']);
print_r($res);
