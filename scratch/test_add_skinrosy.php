<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();
$res = $cp->uapi('SubDomain', 'addsubdomain', [
    'domain' => 'skinrosy',
    'rootdomain' => 'shohojkena.com',
    'dir' => 'public_html/skinrosy',
]);
print_r($res);
