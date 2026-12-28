<?php
$im = imagecreatefromwebp('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp');
$w = imagesx($im);
$h = imagesy($im);

$pins = [
    1 => ['name' => 'Eye Cream', 'x' => 50.5, 'y' => 38.0],
    2 => ['name' => 'Dynasty Cream', 'x' => 39.5, 'y' => 48.5],
    3 => ['name' => 'Lip Mask', 'x' => 48.0, 'y' => 58.5],
    4 => ['name' => 'Ampoule Bottle', 'x' => 61.5, 'y' => 70.0],
];

$white = imagecolorallocate($im, 255, 255, 255);
$berry = imagecolorallocate($im, 178, 58, 91); // #B23A5B

foreach ($pins as $num => $p) {
    $cx = (int)($w * $p['x'] / 100);
    $cy = (int)($h * $p['y'] / 100);
    
    // Outer white ring
    imagefilledellipse($im, $cx, $cy, 46, 46, $white);
    // Inner berry circle
    imagefilledellipse($im, $cx, $cy, 38, 38, $berry);
    // Number text
    imagestring($im, 5, $cx - 4, $cy - 8, (string)$num, $white);
}

imagejpeg($im, 'd:/my project/caremi/scratch/perfect_pins.jpg', 90);
echo "Generated perfect_pins.jpg\n";
