<?php
$f1 = 'd:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp';
$f2 = 'C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795520224135_fb1effa9.jpg';

echo "F1 exists: " . (file_exists($f1) ? 'YES' : 'NO') . " (" . filesize($f1) . " bytes)\n";
echo "F2 exists: " . (file_exists($f2) ? 'YES' : 'NO') . " (" . filesize($f2) . " bytes)\n";

$s1 = getimagesize($f1);
$s2 = getimagesize($f2);
echo "F1: {$s1[0]}x{$s1[1]}\n";
echo "F2: {$s2[0]}x{$s2[1]}\n";
