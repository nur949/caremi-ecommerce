<?php
$userImg = imagecreatefromjpeg('C:/Users/Nur/.gemini/antigravity/brain/f746ad20-0d0c-44ef-a113-5d422a53f4c0/.user_uploaded/media_1795524758177_69625da6.jpg');
$w = imagesx($userImg);
$h = imagesy($userImg);

// 1. Where is the "LUMINA GLOW" bottle?
// Bottle has a white label with dark text "LUMINA GLOW" in the right lower area (x > 0.60 * w, y > 0.50 * h)
// Let's find the bottle body:
// Dropper cap is white/silver around x = 440-460, y = 330-380.
// Bottle body is around x = 420-460, y = 390-480.
// Let's inspect the text "LUMINA GLOW" or dark text on white bottle:
$bottlePixels = [];
for ($y = (int)($h * 0.55); $y < (int)($h * 0.85); $y++) {
    for ($x = (int)($w * 0.62); $x < (int)($w * 0.85); $x++) {
        $rgb = imagecolorat($userImg, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        // The bottle body is frosted glass/white
        if ($r > 180 && $g > 170 && $b > 165 && abs($r - $g) < 20 && abs($g - $b) < 20) {
            $bottlePixels[] = ['x' => $x, 'y' => $y];
        }
    }
}
if (!empty($bottlePixels)) {
    $bx = array_sum(array_column($bottlePixels, 'x')) / count($bottlePixels);
    $by = array_sum(array_column($bottlePixels, 'y')) / count($bottlePixels);
    echo "Bottle detected in userImg at x={$bx} (" . round($bx/$w*100, 1) . "%), y={$by} (" . round($by/$h*100, 1) . "%)\n";
}

// 2. Where is Cheek (gal) blush?
// Cheek blush is between eyes and lips, on the left side of nose (camera left): x around 240-300, y around 230-310:
$blushPixels = [];
for ($y = (int)($h * 0.35); $y < (int)($h * 0.52); $y++) {
    for ($x = (int)($w * 0.35); $x < (int)($w * 0.55); $x++) {
        $rgb = imagecolorat($userImg, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $blushScore = ($r - $g) + ($r - $b);
        if ($r > 180 && ($r - $g) > 35 && ($r - $b) > 45) {
            $blushPixels[] = ['x' => $x, 'y' => $y, 'score' => $blushScore];
        }
    }
}
if (!empty($blushPixels)) {
    usort($blushPixels, fn($a, $b) => $b['score'] <=> $a['score']);
    $topBlush = array_slice($blushPixels, 0, 40);
    $gx = array_sum(array_column($topBlush, 'x')) / count($topBlush);
    $gy = array_sum(array_column($topBlush, 'y')) / count($topBlush);
    echo "Gal (Cheek blush) detected at x={$gx} (" . round($gx/$w*100, 1) . "%), y={$gy} (" . round($gy/$h*100, 1) . "%)\n";
}

// 3. Where is Hair?
// Hair bun is on the left: x around 120-180 (20-30%), y around 200-300 (35-50%)
// Hair top is x around 280-400 (50-70%), y around 60-120 (10-20%)
echo "Hair bun at x ~ 25%, y ~ 45%\n";
echo "Hair top at x ~ 58%, y ~ 16%\n";

// 4. Where is Eye / Under-eye?
// In userImg:
// Left eye pupil:
$eyePixels = [];
for ($y = (int)($h * 0.30); $y < (int)($h * 0.44); $y++) {
    for ($x = (int)($w * 0.48); $x < (int)($w * 0.58); $x++) {
        $rgb = imagecolorat($userImg, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        if ($r < 60 && $g < 50 && $b < 50) {
            $eyePixels[] = ['x' => $x, 'y' => $y];
        }
    }
}
if (!empty($eyePixels)) {
    $ex = array_sum(array_column($eyePixels, 'x')) / count($eyePixels);
    $ey = array_sum(array_column($eyePixels, 'y')) / count($eyePixels);
    echo "Eye pupil at x={$ex} (" . round($ex/$w*100, 1) . "%), y={$ey} (" . round($ey/$h*100, 1) . "%)\n";
}
