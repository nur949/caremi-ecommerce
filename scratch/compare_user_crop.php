<?php
$userImg = imagecreatefromjpeg('C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795524758177_69625da6.jpg');
$origImg = imagecreatefromjpeg('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.jpg');

$uw = imagesx($userImg);
$uh = imagesy($userImg);
$ow = imagesx($origImg);
$oh = imagesy($origImg);

echo "User: {$uw}x{$uh}, Orig: {$ow}x{$oh}\n";

// Let's sample a few recognizable pixels:
// Does user image contain the whole width of the original image or is it cropped?
// Top-left of user image:
$rgb = imagecolorat($userImg, 10, 10);
$r = ($rgb >> 16) & 0xFF;
$g = ($rgb >> 8) & 0xFF;
$b = $rgb & 0xFF;
echo "User (10, 10): rgb($r, $g, $b)\n";

// In orig image:
$rgb0 = imagecolorat($origImg, 10, 10);
$r0 = ($rgb0 >> 16) & 0xFF;
$g0 = ($rgb0 >> 8) & 0xFF;
$b0 = $rgb0 & 0xFF;
echo "Orig (10, 10): rgb($r0, $g0, $b0)\n";
