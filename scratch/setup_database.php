<?php
require __DIR__ . '/CPanel.php';

$cp = new CPanel();

// Create database
$db = $cp->uapi('Mysql', 'create_database', ['name' => 'shohojkena_skinrosy']);
echo "Create DB:\n";
print_r($db);

// Create user
$user = $cp->uapi('Mysql', 'create_user', [
    'name' => 'shohojkena_skinrosy',
    'password' => 'L!9ghlrmy=e(vde.',
]);
echo "Create User:\n";
print_r($user);

// Set privileges
$priv = $cp->uapi('Mysql', 'set_privileges_on_database', [
    'user' => 'shohojkena_skinrosy',
    'database' => 'shohojkena_skinrosy',
    'privileges' => 'ALL PRIVILEGES',
]);
echo "Set Privileges:\n";
print_r($priv);
