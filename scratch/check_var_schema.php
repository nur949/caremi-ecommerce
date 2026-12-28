<?php
$pdo = new PDO('mysql:host=localhost;dbname=caremi', 'root', '');
$cols = $pdo->query('DESCRIBE product_variations')->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo "{$c['Field']} | {$c['Type']} | Null: {$c['Null']} | Default: {$c['Default']}\n";
}
