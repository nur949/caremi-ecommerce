<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LookLandmarkDetector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookController extends Controller
{
    /**
     * Auto-detect facial landmarks and product pin coordinates for any image.
     */
    public function detectPins(Request $request): JsonResponse
    {
        $imagePath = null;
        $tempFile = null;

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $tempFile = $file->getPathname();
            $imagePath = $tempFile;
        } elseif ($path = $request->input('image_path')) {
            $cleanPath = ltrim(parse_url((string) $path, PHP_URL_PATH) ?? '', '/');
            $imagePath = public_path($cleanPath);
        }

        if (!$imagePath || !file_exists($imagePath)) {
            $landmarks = [
                'eye' => ['x' => 59.0, 'y' => 35.0],
                'cheek' => ['x' => 48.0, 'y' => 41.0],
                'lip' => ['x' => 58.0, 'y' => 56.0],
                'bottle' => ['x' => 74.0, 'y' => 64.0],
            ];
        } else {
            $landmarks = LookLandmarkDetector::detectLandmarks($imagePath);
        }

        $productIds = (array) $request->input('product_ids', []);
        $productIds = array_filter(array_map('intval', $productIds));

        $pins = !empty($productIds) && $imagePath && file_exists($imagePath)
            ? LookLandmarkDetector::autoMapPins($imagePath, $productIds)
            : [];

        return response()->json([
            'status' => 'success',
            'landmarks' => $landmarks,
            'pins' => $pins,
        ]);
    }
}
