<?php
require __DIR__ . '/test_client.php';

$res = $client->call('SubDomain', 'addsubdomain', [
    'domain' => 'skinrosy',
    'rootdomain' => 'shohojkena.com',
    'dir' => 'public_html/skinrosy',
]);

echo "Add SubDomain result:\n";
print_r($res);
