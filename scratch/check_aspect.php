<?php
$im1 = imagecreatefromjpeg('C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795524758177_69625da6.jpg');
$im2 = imagecreatefromwebp('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp');

echo "User upload: " . imagesx($im1) . "x" . imagesy($im1) . "\n";
echo "Site image: " . imagesx($im2) . "x" . imagesy($im2) . "\n";

// Let's compare if user upload is a crop or if site image IS the user upload:
// Let's check aspect ratio:
echo "User aspect: " . (imagesx($im1) / imagesy($im1)) . "\n";
echo "Site aspect: " . (imagesx($im2) / imagesy($im2)) . "\n";
