<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();

// Let's test UAPI SubDomain delsubdomain
$res = $cp->uapi('SubDomain', 'delsubdomain', ['domain' => 'skinrosy_shohojkena.com']);
print_r($res);
if (empty($res['status'])) {
    $res2 = $cp->uapi('SubDomain', 'delsubdomain', ['domain' => 'skinrosy.shohojkena.com']);
    print_r($res2);
}
