<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$res = $cp->uapi('DomainInfo', 'single_domain_data', ['domain' => 'skinrosy.shohojkena.com']);
print_r($res);
$res2 = $cp->uapi('DomainInfo', 'single_domain_data', ['domain' => 'pagemanager.shohojkena.com']);
print_r($res2);
