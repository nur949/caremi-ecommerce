<?php
$f1 = 'd:/my project/caremi/public/uploads/seed/looks/glow-look.webp';
$s1 = getimagesize($f1);
echo "glow-look.webp: {$s1[0]}x{$s1[1]}\n";

$f2 = 'C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795518446649_816c35e9.jpg';
if (file_exists($f2)) {
    $s2 = getimagesize($f2);
    echo "media_1795518446649_816c35e9.jpg: {$s2[0]}x{$s2[1]}\n";
}

$f3 = 'C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795519658059_d7049fd3.jpg';
if (file_exists($f3)) {
    $s3 = getimagesize($f3);
    echo "media_1795519658059_d7049fd3.jpg: {$s3[0]}x{$s3[1]}\n";
}
