<?php
require __DIR__ . '/test_client.php';

$res = $client->call('Mysql', 'list_databases');
print_r($res);
