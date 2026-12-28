<?php
$im1 = imagecreatefromwebp('d:/my project/caremi/public/uploads/seed/looks/glow-look.webp');
$im2 = imagecreatefromjpeg('C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795519658059_d7049fd3.jpg');

echo "im1: " . imagesx($im1) . "x" . imagesy($im1) . "\n";
echo "im2: " . imagesx($im2) . "x" . imagesy($im2) . "\n";
