<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\HomeSection;
use App\Models\HomeTile;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Home page showcase sections: Trending, coupon tickets, round category pictures, combo
 * bundles, brand offers and tabbed rows. Safe to run again: it updates its own rows by title
 * and never touches sections an admin created. Run: php artisan db:seed --class=HomeShowcaseSeeder
 */
class HomeShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $trending = $this->section('Trending', ['layout' => 'tiles', 'position' => 'after_cats', 'sort_order' => 1, 'subtitle' => 'What our shoppers are reaching for this week.']);
        foreach ([
            ['Rich creams, calm skin', 'uploads/home/trending-1.webp', '/collections/moisturizer'],
            ['The first step to glass skin', 'uploads/home/trending-2.webp', '/collections/toner'],
            ['Soft, gentle, fragrance free', 'uploads/home/trending-3.webp', '/concerns/sensitive'],
        ] as $i => [$title, $image, $url]) {
            $this->tile($trending, $title, ['image' => $image, 'url' => $url, 'sort_order' => $i]);
        }

        $this->section('Offers to say yes', ['layout' => 'coupons', 'position' => 'after_cats', 'sort_order' => 2, 'subtitle' => 'Tap a code to copy it, then use it at checkout.']);
        Coupon::where('code', 'WELCOME10')->update(['title' => '10% off your order', 'description' => 'For orders over 1,500 taka. One code per order.', 'show_on_home' => true]);
        foreach ([['GLOW150', 150, 2000, 'Save 150 taka', 'On orders over 2,000 taka, every skin type, every brand.'], ['SKIN300', 300, 3500, 'Save 300 taka', 'Stock up your routine: orders over 3,500 taka.']] as [$code, $value, $min, $title, $desc]) {
            Coupon::updateOrCreate(['code' => $code], ['type' => 'fixed', 'value' => $value, 'min_order' => $min, 'title' => $title, 'description' => $desc, 'show_on_home' => true, 'is_active' => true]);
        }

        $circles = $this->section('Best of skincare', ['layout' => 'circles', 'tint' => 'blush', 'position' => 'after_concerns', 'sort_order' => 1, 'subtitle' => 'Start with the step your skin needs most.']);
        foreach (['cleanser', 'toner', 'serum-ampoule', 'moisturizer', 'sunscreen'] as $i => $slug) {
            $c = Category::where('slug', $slug)->first();
            if ($c) {
                $this->tile($circles, $c->name, ['image' => $c->image, 'url' => '/collections/'.$c->slug, 'sort_order' => $i]);
            }
        }

        $this->bundles();
        $this->section('Combo offers', ['layout' => 'products', 'source' => 'bundles', 'position' => 'after_best', 'sort_order' => 1, 'subtitle' => 'Routine sets that cost less together.', 'limit' => 10]);
        $this->section('Best offer brands', ['layout' => 'brands', 'tint' => 'blush', 'position' => 'after_best', 'sort_order' => 2, 'limit' => 8, 'subtitle' => 'Live savings across the brands you love.']);
        $this->section('Shop by skin type', ['layout' => 'tabs', 'tab_by' => 'skin', 'source' => 'all', 'position' => 'after_look', 'sort_order' => 1, 'limit' => 10, 'sort' => 'popular']);
        $this->section('Sale picks', ['layout' => 'tabs', 'tab_by' => 'category', 'source' => 'offers', 'position' => 'after_brands', 'sort_order' => 1, 'limit' => 10, 'sort' => 'discount', 'subtitle' => 'The biggest savings, sorted by category.']);
    }

    protected function section(string $title, array $values): HomeSection
    {
        return HomeSection::updateOrCreate(['title' => $title], $values + ['source' => 'products', 'is_active' => true, 'sort' => 'featured']);
    }

    protected function tile(HomeSection $section, string $title, array $values): void
    {
        HomeTile::updateOrCreate(['home_section_id' => $section->id, 'title' => $title], $values + ['is_active' => true]);
    }

    /** Three routine sets from existing products, each with a collage photo, about 12% off. */
    protected function bundles(): void
    {
        $pick = fn (string $slug, int $nth = 0) => Product::active()->where('is_bundle', false)
            ->whereHas('category', fn ($q) => $q->where('slug', $slug))->orderByDesc('stock')->skip($nth)->first();
        $sets = [
            'Glow Routine Trio' => [$pick('cleanser'), $pick('toner'), $pick('serum-ampoule')],
            'Sun-Safe Day Duo' => [$pick('toner', 1), $pick('sunscreen')],
            'Barrier Repair Set' => [$pick('serum-ampoule', 1), $pick('moisturizer')],
        ];
        foreach ($sets as $name => $items) {
            $items = array_values(array_filter($items));
            if (count($items) < 2) {
                continue;
            }
            $slug = Str::slug($name);
            $regular = array_sum(array_map(fn ($p) => (float) $p->price, $items));
            $final = array_sum(array_map(fn ($p) => $p->final_price, $items));
            $image = $this->collage($slug, $items);
            Product::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'category_id' => $items[0]->category_id,
                'brand' => 'Skin Rosy Sets',
                'price' => $regular,
                'sale_price' => round($final * 0.88 / 10) * 10,
                'stock' => 15,
                'image' => $image,
                'short_description' => 'Includes '.implode(', ', array_map(fn ($p) => $p->name, $items)).'.',
                'description' => '<p>A complete routine in one order, about 12% less than buying each item.</p><ul>'.implode('', array_map(fn ($p) => '<li>'.e($p->name).'</li>', $items)).'</ul>',
                'is_active' => true,
                'is_approved' => true,
                'is_bundle' => true,
                'is_new' => false,
            ]);
        }
    }

    /** Product photos fanned on a blush square, saved to uploads/home. */
    protected function collage(string $slug, array $items): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return $items[0]->image;
        }
        $S = 900;
        $im = imagecreatetruecolor($S, $S);
        imagefill($im, 0, 0, imagecolorallocate($im, 251, 236, 241));
        $n = count($items);
        // Two photos side by side, or three with the middle one raised and in front.
        $layout = $n === 3 ? [[40, 300, 420], [440, 300, 420], [220, 200, 460]] : [[60, 170, 470], [370, 260, 470]];
        foreach ($layout as $i => [$x, $y, $size]) {
            $p = $items[$n === 3 ? [0, 2, 1][$i] : $i];
            $path = public_path($p->image);
            $src = is_file($path) ? @imagecreatefromstring((string) file_get_contents($path)) : false;
            if (! $src) {
                continue;
            }
            $w = imagesx($src);
            $h = imagesy($src);
            $side = min($w, $h);
            imagefilledrectangle($im, $x - 8, $y - 8, $x + $size + 8, $y + $size + 8, imagecolorallocate($im, 255, 255, 255));
            imagecopyresampled($im, $src, $x, $y, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
        }
        @mkdir(public_path('uploads/home'), 0775, true);
        $rel = "uploads/home/bundle-$slug.webp";
        imagewebp($im, public_path($rel), 84);

        return $rel;
    }
}
