<?php
require __DIR__ . '/test_client.php';

$res = $client->call('Fileman', 'list_files', [
    'dir' => '/home/shohojkena/caremi_app',
]);

echo "Files in /home/shohojkena/caremi_app:\n";
foreach ($res['data'] ?? [] as $f) {
    echo $f['file'] . " (" . ($f['type'] ?? '') . ")\n";
}
