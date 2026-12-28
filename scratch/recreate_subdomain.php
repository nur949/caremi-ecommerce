<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();

// Delete current skinrosy
$del = $cp->api2('SubDomain', 'delsubdomain', ['domain' => 'skinrosy_shohojkena.com']);
echo "Del skinrosy:\n";
print_r($del);

// Add skinrosy with dir = skinrosy_public
$add = $cp->uapi('SubDomain', 'addsubdomain', [
    'domain' => 'skinrosy',
    'rootdomain' => 'shohojkena.com',
    'dir' => 'skinrosy_public',
]);
echo "Add skinrosy (dir: skinrosy_public):\n";
print_r($add);
