<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();
$res = $cp->api2('SubDomain', 'delsubdomain', ['domain' => 'caremi_shohojkena.com']);
print_r($res);
