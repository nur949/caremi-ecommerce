<?php
$im = imagecreatefromwebp('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp');

function inspectPixel($im, $x, $y, $name) {
    $rgb = imagecolorat($im, (int)$x, (int)$y);
    $r = ($rgb >> 16) & 0xFF;
    $g = ($rgb >> 8) & 0xFF;
    $b = ($rgb >> 0) & 0xFF;
    $hex = sprintf("#%02x%02x%02x", $r, $g, $b);
    $pctX = round($x / imagesx($im) * 100, 1);
    $pctY = round($y / imagesy($im) * 100, 1);
    echo sprintf("%-20s @ (%4d, %4d) [%5.1f%%, %5.1f%%] -> RGB(%3d, %3d, %3d) %s\n", $name, $x, $y, $pctX, $pctY, $r, $g, $b, $hex);
}

echo "Sampling coordinates on 1200 x 896:\n";
// Under-eye search around x: 550-620, y: 330-380
inspectPixel($im, 590, 360, "Under Eye");
inspectPixel($im, 570, 350, "Under Eye alt");

// Cheek search around x: 440-500, y: 400-470
inspectPixel($im, 470, 430, "Cheek Glow");
inspectPixel($im, 450, 440, "Cheek Glow alt");

// Lips search around x: 540-620, y: 500-560
inspectPixel($im, 570, 525, "Lips Center");
inspectPixel($im, 580, 535, "Lips Lower");
inspectPixel($im, 560, 520, "Lips Upper");

// Bottle search around x: 700-780, y: 600-700
inspectPixel($im, 730, 640, "Bottle Body");
inspectPixel($im, 740, 600, "Bottle Shoulder");
