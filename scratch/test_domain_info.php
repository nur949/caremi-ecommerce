<?php
require __DIR__ . '/cpanel_helper.php';

$cp = new CPanel();
$domain = $cp->uapi('DomainInfo', 'single_domain_data', ['domain' => 'caremi.shohojkena.com']);
print_r($domain);
