<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$res = $cp->uapi('DomainInfo', 'list_domains');
print_r($res);
