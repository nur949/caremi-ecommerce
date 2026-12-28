<?php

namespace Database\Seeders;

use App\Models\Look;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * A starter "Shop the look" for the home page. Products are found by name so it works
 * after any re-import; pins whose product is missing are skipped. Safe to run again.
 */
class LookSeeder extends Seeder
{
    /** Product name pattern => pin position in percent of the photo. */
    protected const PINS = [
        'K-SECRET Seoul 1988 Eye Cream%' => [50, 43],
        'SKIN1004 Madagascar Centella Poremizing Fresh Ampoule (30ml)%' => [42, 54],
        'Laneige Lip Sleeping Mask%' => [56, 69],
        'Beauty of Joseon Dynasty Cream%' => [73, 60],
    ];

    public function run(): void
    {
        $pins = [];
        foreach (self::PINS as $name => [$x, $y]) {
            $id = Product::active()->where('name', 'like', $name)->value('id');
            if ($id) {
                $pins[] = ['product_id' => $id, 'x' => $x, 'y' => $y];
            }
        }

        Look::updateOrCreate(['title' => 'The Everyday Glow'], [
            'subtitle' => 'Four steps behind a fresh, dewy finish: eye cream, ampoule, cream and an overnight lip mask.',
            'image' => 'uploads/seed/looks/glow-look.webp',
            'hotspots' => $pins,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }
}
