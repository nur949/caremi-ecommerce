<?php
$im = imagecreatefromjpeg('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.jpg');
$w = imagesx($im);
$h = imagesy($im);

$check = [
    'Pin 1 (Eye/Under-eye)' => [52.0, 39.0],
    'Pin 2 (Cheek / Gal)' => [44.0, 46.0],
    'Pin 3 (Lips)' => [57.5, 59.5],
    'Pin 4 (Bottle)' => [73.0, 68.0],
];

foreach ($check as $label => [$xPct, $yPct]) {
    $x = (int) round($w * ($xPct / 100));
    $y = (int) round($h * ($yPct / 100));
    $rgb = imagecolorat($im, $x, $y);
    $r = ($rgb >> 16) & 0xFF;
    $g = ($rgb >> 8) & 0xFF;
    $b = $rgb & 0xFF;
    echo "$label at ($xPct%, $yPct%) -> ($x, $y): rgb($r, $g, $b)\n";
}
