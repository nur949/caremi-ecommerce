<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();
$res = $cp->uapi('DomainInfo', 'domains_data', ['format' => 'hash']);
echo json_encode($res, JSON_PRETTY_PRINT);
