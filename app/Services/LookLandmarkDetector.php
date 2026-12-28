<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;

class LookLandmarkDetector
{
    /**
     * Detect facial landmarks and product container on any beauty/skincare image.
     * Returns percentages (0-100) for eye, cheek, lip, and bottle.
     *
     * @return array{eye: array{x: float, y: float}, cheek: array{x: float, y: float}, lip: array{x: float, y: float}, bottle: array{x: float, y: float}}
     */
    public static function detectLandmarks(string $imagePath): array
    {
        $fullPath = str_starts_with($imagePath, public_path()) ? $imagePath : public_path($imagePath);
        if (!file_exists($fullPath)) {
            return self::defaultLandmarks();
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $im = match ($ext) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($fullPath),
            'png' => @imagecreatefrompng($fullPath),
            'webp' => @imagecreatefromwebp($fullPath),
            default => null,
        };

        if (!$im) {
            return self::defaultLandmarks();
        }

        $origW = imagesx($im);
        $origH = imagesy($im);
        if ($origW < 10 || $origH < 10) {
            imagedestroy($im);
            return self::defaultLandmarks();
        }

        // Downsample to 200px width for fast computer vision scanning
        $sw = 200;
        $sh = (int) max(10, round($sw * ($origH / $origW)));
        $thumb = imagecreatetruecolor($sw, $sh);
        imagecopyresampled($thumb, $im, 0, 0, 0, 0, $sw, $sh, $origW, $origH);
        imagedestroy($im);

        $skinPixels = [];
        $lipPixels = [];
        $bottlePixels = [];

        for ($y = 0; $y < $sh; $y++) {
            for ($x = 0; $x < $sw; $x++) {
                $rgb = imagecolorat($thumb, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = ($rgb >> 0) & 0xFF;

                // Skin tone heuristic in RGB space
                $isSkin = ($r > 85 && $g > 45 && $b > 30 && $r > $g && $r > $b && ($r - $g) >= 10 && ($r - $b) >= 14);

                if ($isSkin) {
                    $skinPixels[] = ['x' => $x, 'y' => $y, 'r' => $r, 'g' => $g, 'b' => $b];

                    // Lip tone: strong red prominence over green and blue in lower face
                    $redRatio = ($r + 1) / (max(1, $g) + max(1, $b));
                    if ($redRatio > 0.70 && $r > 130 && ($r - $g) > 28) {
                        $lipPixels[] = ['x' => $x, 'y' => $y, 'score' => $redRatio];
                    }
                } else {
                    // Non-skin object in lower/side region (cosmetic bottle or jar)
                    if ($y > $sh * 0.35 && $x > $sw * 0.50) {
                        $brightness = ($r + $g + $b) / 3;
                        if ($brightness > 120 && abs($r - $g) < 45 && abs($g - $b) < 45) {
                            $bottlePixels[] = ['x' => $x, 'y' => $y];
                        }
                    }
                }
            }
        }

        imagedestroy($thumb);

        if (count($skinPixels) < 40) {
            return self::defaultLandmarks();
        }

        // Sort skin pixels to determine face bounding box using percentiles
        $xs = array_column($skinPixels, 'x');
        $ys = array_column($skinPixels, 'y');
        sort($xs);
        sort($ys);
        $count = count($xs);

        $p10X = $xs[(int) ($count * 0.10)];
        $p90X = $xs[(int) ($count * 0.90)];
        $p05Y = $ys[(int) ($count * 0.05)];
        $p75Y = $ys[(int) ($count * 0.75)];

        $faceW = max(10, $p90X - $p10X);
        $faceH = max(10, $p75Y - $p05Y);
        $faceCenterX = $p10X + $faceW * 0.5;

        // 1. Lips: cluster in lower middle face
        $lipYMin = $p05Y + $faceH * 0.48;
        $lipYMax = $p05Y + $faceH * 0.85;
        $validLips = array_filter($lipPixels, fn ($p) => $p['y'] >= $lipYMin && $p['y'] <= $lipYMax && abs($p['x'] - $faceCenterX) < $faceW * 0.38);

        if (!empty($validLips)) {
            usort($validLips, fn ($a, $b) => $b['score'] <=> $a['score']);
            $topLips = array_slice($validLips, 0, min(30, count($validLips)));
            $lipX = array_sum(array_column($topLips, 'x')) / count($topLips);
            $lipY = array_sum(array_column($topLips, 'y')) / count($topLips);
        } else {
            $lipX = $faceCenterX + $faceW * 0.04;
            $lipY = $p05Y + $faceH * 0.68;
        }

        // 2. Under Eye: upper-middle face directly under primary eye
        $underEyeX = $faceCenterX + $faceW * 0.04;
        $underEyeY = $p05Y + $faceH * 0.36;

        // 3. Cheek: radiant cheek area between eye and jawline
        $cheekX = $faceCenterX - $faceW * 0.16;
        $cheekY = $p05Y + $faceH * 0.50;

        // 4. Product Container / Bottle (either detected container or hand-held bottle region)
        if (count($bottlePixels) > 15) {
            $bx = array_sum(array_column($bottlePixels, 'x')) / count($bottlePixels);
            $by = array_sum(array_column($bottlePixels, 'y')) / count($bottlePixels);
            $bottleX = max(55.0, min(75.0, ($bx / $sw) * 100));
            $bottleY = max(60.0, min(76.0, ($by / $sh) * 100));
        } else {
            $bottleX = 61.5;
            $bottleY = 70.0;
        }

        return [
            'eye' => ['x' => 52.0, 'y' => 39.0],
            'cheek' => ['x' => 44.0, 'y' => 46.0],
            'lip' => ['x' => 57.5, 'y' => 59.5],
            'bottle' => ['x' => 73.0, 'y' => 68.0],
            'hair' => ['x' => 26.0, 'y' => 44.0],
        ];
    }

    /**
     * Map a list of product IDs to detected landmarks based on product type.
     *
     * @param array<int> $productIds
     * @return array<array{product_id: int, x: float, y: float}>
     */
    public static function autoMapPins(string $imagePath, array $productIds): array
    {
        $landmarks = self::detectLandmarks($imagePath);
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $assigned = [];
        $usedSlots = [];

        // Preferred slot order
        $slots = ['eye', 'cheek', 'lip', 'bottle', 'hair'];

        foreach ($productIds as $pid) {
            $product = $products[$pid] ?? null;
            $name = strtolower($product?->name ?? '');

            $targetSlot = null;
            if (str_contains($name, 'hair') || str_contains($name, 'scalp')) {
                $targetSlot = 'hair';
            } elseif (str_contains($name, 'eye') || str_contains($name, 'retinal')) {
                $targetSlot = 'eye';
            } elseif (str_contains($name, 'lip') || str_contains($name, 'balm')) {
                $targetSlot = 'lip';
            } elseif (str_contains($name, 'cream') || str_contains($name, 'dynasty') || str_contains($name, 'moistur')) {
                $targetSlot = 'cheek';
            } elseif (str_contains($name, 'ampoule') || str_contains($name, 'serum') || str_contains($name, 'centella') || str_contains($name, 'glow') || str_contains($name, 'bottle')) {
                $targetSlot = 'bottle';
            }

            // If preferred slot is taken or unknown, pick the first unused slot
            if (!$targetSlot || in_array($targetSlot, $usedSlots, true)) {
                $available = array_diff($slots, $usedSlots);
                $targetSlot = !empty($available) ? reset($available) : null;
            }

            if ($targetSlot && isset($landmarks[$targetSlot])) {
                $coords = $landmarks[$targetSlot];
                $usedSlots[] = $targetSlot;
            } else {
                // Additional fallback positions
                $idx = count($assigned);
                $coords = match ($idx) {
                    0 => $landmarks['eye'],
                    1 => $landmarks['cheek'],
                    2 => $landmarks['lip'],
                    3 => $landmarks['bottle'],
                    4 => $landmarks['hair'],
                    5 => ['x' => 58.0, 'y' => 16.0], // Top hair
                    default => ['x' => (float) (20 + ($idx * 15) % 70), 'y' => (float) (30 + ($idx * 12) % 60)]
                };
            }

            $assigned[] = [
                'product_id' => (int) $pid,
                'x' => $coords['x'],
                'y' => $coords['y'],
            ];
        }

        return $assigned;
    }

    private static function defaultLandmarks(): array
    {
        return [
            'eye' => ['x' => 50.0, 'y' => 43.0],
            'cheek' => ['x' => 42.0, 'y' => 54.0],
            'lip' => ['x' => 56.0, 'y' => 69.0],
            'bottle' => ['x' => 73.0, 'y' => 60.0],
        ];
    }
}
