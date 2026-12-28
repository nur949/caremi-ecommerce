<?php
$pdo = new PDO("mysql:host=localhost;dbname=caremi", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$stmt = $pdo->query("SELECT id, title, video, youtube_url, poster, product_id, is_active FROM reels");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
