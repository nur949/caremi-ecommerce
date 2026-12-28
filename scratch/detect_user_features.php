<?php
$userImg = imagecreatefromjpeg('C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795524758177_69625da6.jpg');
$w = imagesx($userImg);
$h = imagesy($userImg);

// Let's find the pin positions in userImg:
// Pins are circles with numbers inside.
// We know pin 1 has text "1", pin 2 has "2", pin 3 has "3", pin 4 has "4".
// Let's search for pin 1, 2, 3, 4 centers in userImg:
// Pin circles have white border rgba(255, 255, 255, 0.95).

// Also let's find the most red/pink pixels (which are her lips and blush) in userImg:
$maxRedRatio = 0;
$lipPixels = [];
for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $rgb = imagecolorat($userImg, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $redness = ($r + 1) / (max(1, $g) + max(1, $b));
        if ($r > 150 && $redness > 0.8 && ($r - $g) > 40 && ($r - $b) > 40) {
            $lipPixels[] = ['x' => $x, 'y' => $y, 'r' => $r, 'score' => $redness];
        }
    }
}

if (!empty($lipPixels)) {
    usort($lipPixels, fn($a, $b) => $b['score'] <=> $a['score']);
    $topLips = array_slice($lipPixels, 0, 50);
    $avgX = array_sum(array_column($topLips, 'x')) / count($topLips);
    $avgY = array_sum(array_column($topLips, 'y')) / count($topLips);
    echo "Lips detected in userImg at x={$avgX} (" . round($avgX/$w*100, 1) . "%), y={$avgY} (" . round($avgY/$h*100, 1) . "%)\n";
}

// Let's find the bottle label "LUMINA GLOW" or bottle in userImg:
// Bottle is on the right side.
