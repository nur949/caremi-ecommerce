<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();
$res = $cp->uapi('Fileman', 'save_file_content', [
    'dir' => '/home/shohojkena/public_html/skinrosy',
    'file' => 'test_ping.php',
    'content' => '<?php echo "PONG - PHP " . PHP_VERSION; ?>',
    'fallback' => 1,
]);
print_r($res);
