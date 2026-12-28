<?php
require __DIR__ . '/CPanel.php';
$cp = new CPanel();
$cp->uapi('Fileman', 'delete_files', [
    'files' => '/home/shohojkena/skinrosy_database.sql,/home/shohojkena/public_html/skinrosy/run_import.php,/home/shohojkena/public_html/skinrosy/test_db.php',
]);
echo "Cleaned up.\n";
