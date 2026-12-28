<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Ingredient;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Reel;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    protected array $data;

    public function run(): void
    {
        $this->data = require __DIR__.'/data/caremi.php';

        User::firstOrCreate(['email' => 'admin@skinrosy.com'], [
            'name' => 'Skin Rosy Admin',
            'password' => config('app.seed_admin_password') ?: 'Skin Rosy@2026',
            'is_admin' => true,
        ]);
        $this->call(AdminRbacSeeder::class);

        $this->settings();
        $this->catalogue();
        $this->content();
        $this->call(LookSeeder::class);
        $this->call(SmsTemplateSeeder::class);

        Cache::flush();
    }

    /** Seed photo path for a contact sheet key, or null when the file was not downloaded. */
    protected function photo(?string $key, bool $square = true): ?string
    {
        if (! $key) {
            return null;
        }
        $path = 'uploads/seed/photos/'.str_replace(':', '-', $key).($square ? '-sq' : '').'.webp';

        return is_file(public_path($path)) ? $path : null;
    }

    protected function settings(): void
    {
        $settings = [
            'site_name' => 'Skin Rosy',
            'site_tagline' => 'Korean Skincare Destination',
            'hotline' => '09610-000000',
            'hotline_hours' => '10 AM to 10 PM',
            'topbar_items' => "100% Authentic Korean Skincare\nFast Delivery Across Bangladesh\nEasy Returns & Support",
            'currency_symbol' => '৳',
            'shipping_inside_dhaka' => '60',
            'shipping_outside_dhaka' => '120',
            'free_shipping_min' => '3000',
            'delivery_time' => 'Inside Dhaka 1 to 3 days, outside Dhaka 2 to 5 days',
            'low_stock_threshold' => '5',
            'bkash_enabled' => '1',
            'bkash_number' => '01700000000',
            'bkash_type' => 'Merchant',
            'bkash_instructions' => 'Your order is confirmed after we match the transaction ID.',
            'nagad_enabled' => '1',
            'nagad_number' => '01700000000',
            'nagad_type' => 'Merchant',
            'pay_show_cards' => '1',
            'checkout_note' => 'Our team calls to confirm every order before dispatch.',
            'feature_1_title' => '100% Authentic', 'feature_1_text' => 'Direct from Korean Sources',
            'feature_2_title' => 'Fast Delivery', 'feature_2_text' => 'Across Bangladesh',
            'feature_3_title' => 'Easy Returns', 'feature_3_text' => 'Hassle-free Policy',
            'feature_4_title' => 'Dedicated Support', 'feature_4_text' => "We're Here to Help",
            'newsletter_title' => 'Skincare notes, once a week',
            'newsletter_text' => 'New arrivals, routine tips and members-first offers. No spam, unsubscribe any time.',
            'phone' => '+880 1700 000000',
            'email' => 'hello@skinrosy.com',
            'order_email' => 'orders@skinrosy.com',
            'whatsapp' => '8801700000000',
            'address' => 'Dhaka, Bangladesh',
            'business_hours' => 'Every day, 10:00 AM to 10:00 PM',
            'facebook' => 'https://facebook.com/',
            'instagram' => 'https://instagram.com/',
            'youtube' => 'https://youtube.com/',
            'tiktok' => 'https://tiktok.com/',
            'meta_title' => 'Skin Rosy | Authentic Korean Skincare in Bangladesh',
            'meta_description' => 'Shop authentic Korean skincare in Bangladesh: Anua, COSRX, Beauty of Joseon, SKIN1004 and more. Cash on delivery, bKash and Nagad, delivered across Bangladesh.',
            'og_image' => $this->photo('hero2:6', false),
            'auth_image' => $this->photo('hero1:16', false),
            'home_promo_image' => $this->photo('jar:16'),
            'reviews_auto_approve' => '0',
        ];
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    protected function catalogue(): void
    {
        $brands = [];
        foreach ($this->data['brands'] as $i => [$name, $tagline, $about]) {
            $brands[$name] = Brand::updateOrCreate(['slug' => Str::slug(str_replace(['&', "'"], ['and', ''], $name))], [
                'name' => $name, 'country' => 'South Korea', 'tagline' => $tagline, 'description' => $about,
                'is_featured' => true, 'sort_order' => $i, 'is_active' => true,
            ]);
        }

        $categories = [];
        foreach ($this->data['categories'] as $i => [$name, $slug, $icon, $tagline, $image]) {
            $categories[$slug] = Category::updateOrCreate(['slug' => $slug], [
                'parent_id' => null, 'name' => $name, 'icon' => $icon, 'tagline' => $tagline,
                'description' => $tagline, 'image' => $this->photo($image), 'banner' => $this->photo($image, false),
                'sort_order' => $i, 'show_on_home' => false, 'is_active' => true,
                'meta_title' => $name.' | Korean skincare in Bangladesh',
            ]);
        }

        $concerns = [];
        foreach ($this->data['concerns'] as $i => [$name, $slug, $icon, $tagline, $image, $guide]) {
            $concerns[$slug] = Concern::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'icon' => $icon, 'tagline' => $tagline, 'description' => $guide,
                'image' => $this->photo($image), 'sort_order' => $i, 'is_active' => true,
            ]);
        }

        $ingredients = [];
        foreach ($this->data['ingredients'] as $i => [$name, $slug, $tagline, $image, $about, $benefits, $goodFor]) {
            $ingredients[$slug] = Ingredient::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'tagline' => $tagline, 'description' => $about, 'benefits' => $benefits,
                'good_for' => $goodFor, 'image' => $this->photo($image, false), 'sort_order' => $i, 'is_active' => true,
            ]);
        }

        foreach ($this->data['products'] as $n => $p) {
            [$name, $brand, $cat, $size, $price, $sale, $images, $concernSlugs, $ingredientSlugs, $skin, $texture, $flags, $short, $features, $use, $keys] = $p;
            $variants = is_array($size) ? $size : null;
            $product = Product::updateOrCreate(['slug' => Str::slug($brand.' '.$name)], [
                'category_id' => $categories[$cat]->id,
                'brand_id' => $brands[$brand]->id,
                'name' => $name,
                'sku' => 'CM-'.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT),
                'unit' => $variants ? null : $size,
                'texture' => $texture,
                'origin' => 'South Korea',
                'short_description' => $short,
                'description' => '<p>'.e($short).'</p><p>'.e($brands[$brand]->description).'</p>',
                'features' => $features,
                'how_to_use' => $use,
                'key_ingredients' => $keys,
                'skin_types' => $skin,
                'price' => $price,
                'sale_price' => $sale,
                'variants' => $variants,
                'stock' => [36, 24, 18, 4, 60, 12][$n % 6],
                'image' => $this->photo($images[0]),
                'hover_image' => $this->photo($images[1] ?? null),
                'is_bestseller' => in_array('bestseller', $flags, true),
                'is_featured' => in_array('trending', $flags, true),
                'is_hot' => in_array('special', $flags, true),
                'is_new' => in_array('new', $flags, true),
                'is_active' => true,
                'sort_order' => $n,
                'meta_title' => $brand.' '.$name.' price in Bangladesh',
            ]);
            $product->concerns()->sync(collect($concernSlugs)->map(fn ($s) => $concerns[$s]->id)->all());
            $product->ingredients()->sync(collect($ingredientSlugs)->map(fn ($s) => $ingredients[$s]->id)->all());

            ProductImage::where('product_id', $product->id)->delete();
            foreach (array_slice($images, 1) as $i => $key) {
                if ($path = $this->photo($key)) {
                    $product->images()->create(['image' => $path, 'sort_order' => $i]);
                }
            }
        }

        Coupon::updateOrCreate(['code' => 'WELCOME10'], [
            'type' => 'percent', 'value' => 10, 'min_order' => 1500, 'max_discount' => 400, 'is_active' => true,
        ]);
    }

    protected function content(): void
    {
        $byName = Product::pluck('id', 'name');

        foreach ($this->data['slides'] as $i => [$eyebrow, $title, $text, $button, $url, $image, $script]) {
            Slider::updateOrCreate(['sort_order' => $i], [
                'eyebrow' => $eyebrow, 'title' => $title, 'text' => $text, 'button_text' => $button,
                'button_url' => $url, 'script_text' => $script,
                'image' => $this->photo($image, false), 'mobile_image' => $this->photo($image),
                'is_active' => true,
            ]);
        }

        foreach ($this->data['reels'] as $i => [$title, $caption, $tag, $productName, $vid]) {
            Reel::updateOrCreate(['title' => $title], [
                'caption' => $caption, 'tag' => $tag, 'product_id' => $byName[$productName] ?? null,
                'video' => is_file(public_path("uploads/seed/reels/$vid.mp4")) ? "uploads/seed/reels/$vid.mp4" : null,
                'poster' => is_file(public_path("uploads/seed/reels/$vid.webp")) ? "uploads/seed/reels/$vid.webp" : null,
                'sort_order' => $i, 'is_active' => true,
            ]);
        }

        foreach ($this->data['articles'] as $i => [$title, $category, $image, $minutes, $featured, $excerpt, $products, $body]) {
            $article = Article::updateOrCreate(['slug' => Str::slug($title)], [
                'title' => $title, 'category' => $category, 'excerpt' => $excerpt, 'body' => trim($body),
                'image' => $this->photo($image, false), 'author' => 'Skin Rosy Team', 'read_minutes' => $minutes,
                'is_featured' => $featured, 'is_active' => true,
                'published_at' => now('Asia/Dhaka')->subDays(2 + $i * 4)->setTime(10, 0),
            ]);
            $article->products()->sync(collect($products)->map(fn ($n) => $byName[$n] ?? null)->filter()->all());
        }

        $pages = [
            'about-us' => ['About Skin Rosy', 'Korean skincare, chosen with care.', '<p>Skin Rosy is a Korean skincare shop for Bangladesh. We stock brands we know and trust, from cult favourites like COSRX and Anua to hanbang heritage from Beauty of Joseon.</p><h3>What we promise</h3><ul><li>Products bought from authorised Korean suppliers and distributors.</li><li>Every order checked and sealed before it leaves us.</li><li>Clear prices in taka, with cash on delivery across Bangladesh.</li><li>Honest advice. If a product is not right for your skin, we will say so.</li></ul>', 'hero1:20'],
            'authenticity' => ['Our Authenticity Promise', 'Where our products come from.', '<p>Every product on Skin Rosy is bought from the brand, its authorised distributor or an authorised Korean wholesaler. We keep invoices for every batch and check packaging, batch codes and expiry dates when stock arrives.</p><p>If you ever doubt a product you bought from us, contact us with your order number and a photo of the batch code. We will check it and, if anything is wrong, refund you in full.</p>', null],
            'contact' => ['Contact', 'We are here to help.', null, null],
            'delivery-policy' => ['Delivery Policy', null, '<p>We deliver across all 64 districts of Bangladesh.</p><ul><li>Inside Dhaka: 1 to 3 days.</li><li>Outside Dhaka: 2 to 5 working days.</li></ul><p>Delivery charges are shown at checkout. Our team calls to confirm every order before dispatch.</p>', null],
            'return-policy' => ['Return and Refund Policy', null, '<p>Please check your parcel in front of the delivery person. If a product is damaged, leaking, expired or not what you ordered, return it on the spot or contact us within 48 hours.</p><p>For hygiene reasons, opened skincare can only be returned when it arrived damaged or faulty.</p>', null],
            'privacy-policy' => ['Privacy Policy', null, '<p>We only collect the information needed to process and deliver your order: your name, phone number, address and optional email. We never sell your data.</p>', null],
            'terms-and-conditions' => ['Terms and Conditions', null, '<p>By placing an order you agree to provide accurate delivery information and to receive a confirmation call from our team. Prices and availability may change without notice.</p><p>Skin Finder suggestions and journal articles are general guidance, not medical advice.</p>', null],
        ];
        foreach ($pages as $slug => [$title, $subtitle, $content, $image]) {
            Page::updateOrCreate(['slug' => $slug], [
                'title' => $title, 'subtitle' => $subtitle, 'content' => $content,
                'is_system' => true, 'is_active' => true, 'image' => $this->photo($image, false),
            ]);
        }

        $faqs = [
            ['Are your products original?', 'Yes. We buy only from brands, their authorised distributors or authorised Korean wholesalers, and check batch codes and expiry dates on arrival. See our Authenticity Promise for details.'],
            ['How long does delivery take?', 'Inside Dhaka orders arrive in 1 to 3 days. Outside Dhaka orders take 2 to 5 working days.'],
            ['Which payment methods do you accept?', 'Cash on delivery across Bangladesh, bKash, Nagad and cards.'],
            ['Can I check the product before paying?', 'Yes. Please check your parcel in front of the delivery person before you pay.'],
            ['How do I know which products suit my skin?', 'Browse by skin concern or ingredient, read the skin type notes on each product page, or message us. We are happy to suggest a simple routine.'],
            ['Can I return a product?', 'Unopened products in their original packaging, and anything that arrived damaged or faulty, can be returned within 48 hours. Opened skincare cannot be returned for hygiene reasons.'],
        ];
        foreach ($faqs as $i => [$q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['answer' => $a, 'sort_order' => $i, 'is_active' => true]);
        }
    }
}
