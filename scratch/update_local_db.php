<?php
$pdo = new PDO("mysql:host=localhost;dbname=caremi", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// 1. Update Look hotspots
$hotspots = json_encode([
    ['product_id' => 138, 'x' => 50.5, 'y' => 38.0],
    ['product_id' => 122, 'x' => 39.5, 'y' => 48.5],
    ['product_id' => 140, 'x' => 48.0, 'y' => 58.5],
    ['product_id' => 137, 'x' => 61.5, 'y' => 70.0],
]);
$stmt = $pdo->prepare("UPDATE looks SET hotspots = ? WHERE id = 1");
$stmt->execute([$hotspots]);
echo "Local looks updated.\n";

// 2. Update Reel 7: remove dead youtube_url so local video plays
$stmt = $pdo->prepare("UPDATE reels SET youtube_url = NULL WHERE id = 7");
$stmt->execute();
echo "Local reels updated.\n";
