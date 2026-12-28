<?php
$im = imagecreatefromwebp('d:/my project/caremi/public/uploads/looks/skinrosy-glow-routine.webp');
$w = imagesx($im);
$h = imagesy($im);
echo "Image dimensions: {$w}x{$h}\n";

// Let's inspect coordinates on this 1200 x 896 image:
// 1. Under-eye (orbital bone below viewer's left eye):
// Eye center is approx (580, 310) in 1200x896 -> 580/1200 = 48.3%, 310/896 = 34.6%
// Under eye is approx (590, 360) -> 590/1200 = 49.2%, 360/896 = 40.2%

// 2. Cheek (apple of cheek with highlight/glow):
// Apple of cheek is approx (470, 430) -> 470/1200 = 39.2%, 430/896 = 48.0%

// 3. Lips (the pink glossy lips):
// Center of lips is approx (570, 525) -> 570/1200 = 47.5%, 525/896 = 58.6%

// 4. Bottle in hand (Lumina Glow dropper bottle):
// Bottle center/body is approx (730, 640) -> 730/1200 = 60.8%, 640/896 = 71.4%
// Bottle top/dropper is approx (760, 520) -> 760/1200 = 63.3%, 520/896 = 58.0%

echo "Sample coordinates checked.\n";
