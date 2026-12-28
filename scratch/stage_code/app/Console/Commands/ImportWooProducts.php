<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\ImportedHtml;
use App\Support\Text;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Replaces the catalogue with the products of a WooCommerce store, read from its public Store API.
 * Built for the move from the old caremibeauty.com shop; safe to run again (it rebuilds from scratch).
 */
class ImportWooProducts extends Command
{
    protected $signature = 'caremi:import-woo
        {url=https://caremibeauty.com : WooCommerce store URL}
        {--force : Skip the confirmation}';

    protected $description = 'Delete all products and import the catalogue of a WooCommerce store';

    /** WooCommerce product-type category => our category slug. */
    protected const CATEGORY_MAP = [
        'cleansers' => 'cleanser',
        'exfoliators-peeling-gels' => 'cleanser',
        'toners-mists' => 'toner',
        'serums' => 'serum-ampoule',
        'essences-ampoules' => 'serum-ampoule',
        'skin-lightening' => 'serum-ampoule',
        'moisturizers-creams' => 'moisturizer',
        'sunscreens' => 'sunscreen',
        'masks' => 'sheet-mask',
        'eye-creams' => 'eye-lip-care',
        'hair-care' => 'hair-care',
    ];

    /** Name keywords used when the old shop gave no usable product type. */
    protected const CATEGORY_KEYWORDS = [
        'sun' => 'sunscreen', 'spf' => 'sunscreen',
        'lip' => 'eye-lip-care', 'eye' => 'eye-lip-care',
        'cleans' => 'cleanser', 'foam' => 'cleanser', 'balm' => 'cleanser',
        'toner' => 'toner',
        'serum' => 'serum-ampoule', 'ampoule' => 'serum-ampoule', 'essence' => 'serum-ampoule',
        'mask' => 'sheet-mask', 'patch' => 'sheet-mask',
        'hair' => 'hair-care',
        'cream' => 'moisturizer', 'gel' => 'moisturizer',
    ];

    /** WooCommerce concern categories => our concern slugs. */
    protected const CONCERN_MAP = [
        'acne-pimple-control' => ['acne-blemishes'],
        'acne-treatment' => ['acne-blemishes'],
        'blackheads-whiteheads' => ['acne-blemishes', 'oily-pores'],
        'spot-scar-treatment' => ['acne-blemishes', 'dark-spots-dullness'],
        'dehydrated-dull-skin' => ['hydration'],
        'brightening-glow-boost' => ['dark-spots-dullness'],
        'hyperpigmentation-melasma' => ['dark-spots-dullness'],
        'redness-irritation-rashes' => ['sensitive'],
        'uneven-texture-large-pores' => ['oily-pores'],
        'oil-control' => ['oily-pores'],
        'sun-protection-after-sun-care' => ['sun-protection'],
        'damaged-or-reactive-skin' => ['barrier-care'],
        'anti-aging-wrinkle-care' => ['anti-aging'],
        'dark-circles-eye-bags' => ['dark-circles'],
    ];

    /** Concerns the old shop has that the new catalogue did not: slug => [name, icon, tagline, placeholder photo]. */
    protected const NEW_CONCERNS = [
        'anti-aging' => ['Anti-Aging & Wrinkle Care', 'clock', 'Firm, smooth and bounce back', 'uploads/seed/photos/serum-23-sq.webp'],
        'dark-circles' => ['Dark Circles & Eye Bags', 'eye', 'Brighter, rested-looking eyes', 'uploads/seed/photos/apply-17-sq.webp'],
    ];

    protected const SKIN_TYPE_MAP = [
        'all-skin-types' => 'all', 'oily' => 'oily', 'dry' => 'dry',
        'combination' => 'combination', 'sensitive' => 'sensitive', 'acne-prone' => 'acne-prone',
    ];

    /** Ingredient categories that live outside "by-ingredient" on the old shop, or duplicate one. */
    protected const INGREDIENT_ALIASES = [
        'centella-asiatica' => 'centella', 'madagascar-centella-asiatica' => 'centella',
        'heartleaf-extract' => 'heartleaf', 'houttuynia-cordata' => 'heartleaf',
        'rice-extract' => 'rice', 'green-tea-extract' => 'green-tea',
        'aloe-barbadensis-leaf' => 'aloe-vera',
        '10-panthenol' => 'panthenol-vitamin-b5',
        'txa-4' => 'tranexamic-acid',
        'azelic-acid' => 'azelaic-acid',
    ];

    protected const LOOSE_INGREDIENTS = [
        '10-panthenol', 'azelic-acid', 'bamboo-extract', 'madagascar-centella-asiatica', 'peach',
        'red-clay', 'squalane', 'txa-4', 'onion',
    ];

    protected const INGREDIENT_NAMES = ['azelaic-acid' => 'Azelaic Acid', 'onion' => 'Onion', 'olive' => 'Olive', 'red-clay' => 'Red Clay'];

    /** Brand keys (letters and digits only) mapped to the spelling we use. */
    protected const BRAND_NAMES = [
        'anua' => 'Anua', 'skin1004' => 'SKIN1004', 'roundlab' => 'Round Lab', 'purito' => 'Purito Seoul',
        'ksecret' => 'K-SECRET', 'imfrom' => "I'm From", 'axisy' => 'AXIS-Y', 'iunik' => 'iUNIK',
        'thefaceshop' => 'The Face Shop', 'missha' => 'MISSHA', 'medicube' => 'Medicube', 'ecopure' => 'EcoPure',
    ];

    protected const FLAG_CATEGORIES = [
        'is_bestseller' => ['top-selling'],
        'is_new' => ['whats-new'],
        'is_hot' => ['sale', 'offers', 'clearance', 'promotion'],
    ];

    protected const IN_STOCK_QTY = 50;

    /** The old shop's "What's New" list is not in the Store API, so its latest products carry the New badge. */
    protected const NEWEST_COUNT = 8;

    protected const IMAGE_MAX = 1200;

    protected string $base;

    public function handle(): int
    {
        $this->base = rtrim((string) $this->argument('url'), '/');

        $products = $this->fetchAll('/wp-json/wc/store/v1/products');
        $this->info(count($products).' products found at '.$this->base);

        if (! $this->option('force') && ! $this->confirm('Delete all '.Product::count().' current products and import these?')) {
            return self::FAILURE;
        }

        $ourCategories = Category::pluck('id', 'slug');
        $concerns = $this->ensureConcerns();
        $brands = Brand::all()->keyBy(fn ($b) => $this->brandKey($b->name));
        $ingredients = Ingredient::pluck('id', 'slug');
        $dir = 'uploads/imported';
        File::ensureDirectoryExists(public_path($dir));

        DB::transaction(function () use ($products, $ourCategories, $concerns, &$brands, &$ingredients, $dir) {
            Product::query()->each(fn (Product $p) => $p->delete());

            $imported = 0;
            // The Store API lists newest first; insert oldest first so ids follow the shop's real order.
            foreach (array_reverse(array_values($products), true) as $i => $item) {
                $name = $this->cleanName($item['name']);
                if (Str::lower($name) === 'demo product') {
                    $this->line("skip: $name");

                    continue;
                }

                $slugs = collect($item['categories'])->pluck('slug');
                $typeSlugs = $this->childSlugs($item, 'product-type');

                $regular = (float) $item['prices']['regular_price'];
                $sale = (float) $item['prices']['sale_price'];

                $product = Product::create([
                    'name' => $name,
                    'slug' => $this->uniqueSlug($this->slugFor($item['slug'], $name)),
                    'sku' => $item['sku'] ?: null,
                    'category_id' => $ourCategories[$this->categoryFor($typeSlugs, $name)] ?? $ourCategories->first(),
                    'brand_id' => $this->brandFor($item, $name, $brands),
                    'short_description' => trim(Text::stripEmoji(html_entity_decode(strip_tags($item['short_description']), ENT_QUOTES | ENT_HTML5))) ?: null,
                    // WordPress video embeds would sanitize down to a bare mp4 link, so they go first.
                    'description' => ImportedHtml::clean(Text::stripEmoji(preg_replace('#<div[^>]*class="wp-video".*?</div>#s', '', $item['description'])), $name) ?: null,
                    'price' => $regular,
                    'sale_price' => $sale > 0 && $sale < $regular ? $sale : null,
                    'stock' => $item['is_in_stock'] ? self::IN_STOCK_QTY : 0,
                    'skin_types' => $this->childSlugs($item, 'by-skin-type')->map(fn ($s) => self::SKIN_TYPE_MAP[$s] ?? null)->filter()->unique()->values()->all() ?: ['all'],
                    'is_bestseller' => $slugs->intersect(self::FLAG_CATEGORIES['is_bestseller'])->isNotEmpty(),
                    'is_new' => $i < self::NEWEST_COUNT || $slugs->intersect(self::FLAG_CATEGORIES['is_new'])->isNotEmpty(),
                    'is_hot' => $slugs->intersect(self::FLAG_CATEGORIES['is_hot'])->isNotEmpty(),
                    'is_featured' => false,
                    // Priced at zero on the old shop means not for sale yet.
                    'is_active' => $regular > 0,
                    'sort_order' => $i,
                    'origin' => 'South Korea',
                    'meta_title' => Str::limit($name, 60, ''),
                    'meta_description' => Str::limit(trim(Text::stripEmoji(html_entity_decode(strip_tags($item['short_description'] ?: $item['description']), ENT_QUOTES | ENT_HTML5))), 155),
                ]);

                $concernIds = $slugs->flatMap(fn ($s) => self::CONCERN_MAP[$s] ?? [])->unique()->map(fn ($s) => $concerns[$s] ?? null)->filter();
                $product->concerns()->sync($concernIds->values()->all());
                $product->ingredients()->sync($this->ingredientIds($item, $ingredients));

                $this->attachImages($product, $item['images'], $dir);
                $imported++;
                $this->line("ok: $name");
            }
            $this->info("$imported products imported.");
        });

        Cache::forget('nav_menu');
        $this->removeOrphans([$dir, 'uploads/products']);

        return self::SUCCESS;
    }

    /**
     * Deletes downloaded images no product points at any more (earlier imports). Only top-level files:
     * admin uploads live in dated subfolders (uploads/products/2026/10) and are never touched.
     */
    protected function removeOrphans(array $dirs): void
    {
        $used = Product::pluck('image')->merge(Product::pluck('hover_image'))->merge(ProductImage::pluck('image'))->filter()->flip();
        $removed = 0;
        foreach (array_filter($dirs, fn ($d) => File::isDirectory(public_path($d))) as $dir) {
            foreach (File::files(public_path($dir)) as $file) {
                if (! isset($used[$dir.'/'.$file->getFilename()])) {
                    File::delete($file->getPathname());
                    $removed++;
                }
            }
        }
        $this->info("$removed unused image files removed.");
    }

    protected function fetchAll(string $path): array
    {
        $all = [];
        for ($page = 1; $page <= 50; $page++) {
            $res = Http::timeout(30)->retry(3, 1000)->acceptJson()->get($this->base.$path, ['per_page' => 100, 'page' => $page]);
            $res->throw();
            $all = array_merge($all, $res->json() ?? []);
            if ($page >= (int) $res->header('X-WP-TotalPages')) {
                break;
            }
        }

        return $all;
    }

    /** Child category slugs of one top-level group on the old shop, read from each category link. */
    protected function childSlugs(array $item, string $parent)
    {
        return collect($item['categories'])->filter(fn ($c) => str_contains($c['link'], '/product-category/'.$parent.'/'))->pluck('slug')->values();
    }

    protected function categoryFor($typeSlugs, string $name): string
    {
        foreach ($typeSlugs as $s) {
            if (isset(self::CATEGORY_MAP[$s])) {
                return self::CATEGORY_MAP[$s];
            }
        }
        $lower = Str::lower($name);
        foreach (self::CATEGORY_KEYWORDS as $word => $slug) {
            if (str_contains($lower, $word)) {
                return $slug;
            }
        }

        return 'serum-ampoule';
    }

    protected function brandFor(array $item, string $name, &$brands): ?int
    {
        $raw = $item['brands'][0]['name'] ?? null;
        if (! $raw) {
            // A few products were never tagged on the old shop; their names still start with the brand.
            $nameKey = $this->brandKey($name);

            return $brands->first(fn ($b, $key) => $key !== '' && str_starts_with($nameKey, $key))?->id;
        }
        $key = $this->brandKey(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5));
        if (! isset($brands[$key])) {
            $label = self::BRAND_NAMES[$key] ?? Str::title(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5));
            // An existing brand may be spelled differently (Purito vs Purito Seoul).
            $existing = $brands->first(fn ($b) => $this->brandKey($b->name) === $this->brandKey($label));
            $brands[$key] = $existing ?? Brand::create([
                'name' => $label, 'slug' => Str::slug(str_replace(['&', "'"], ['and', ''], $label)),
                'country' => 'South Korea', 'is_featured' => true, 'sort_order' => $brands->count(), 'is_active' => true,
            ]);
        }

        return $brands[$key]->id;
    }

    protected function brandKey(string $name): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower($name));
    }

    protected function ensureConcerns()
    {
        foreach (self::NEW_CONCERNS as $slug => [$name, $icon, $tagline, $photo]) {
            $concern = Concern::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'icon' => $icon, 'tagline' => $tagline, 'description' => $tagline,
                'sort_order' => Concern::max('sort_order') + 1, 'is_active' => true,
            ]);
            // Placeholder until the client uploads a photo; never replaces one set in the admin.
            if (! $concern->image && is_file(public_path($photo))) {
                $concern->update(['image' => $photo]);
            }
        }

        return Concern::pluck('id', 'slug');
    }

    protected function ingredientIds(array $item, &$ingredients): array
    {
        $ids = [];
        foreach ($item['categories'] as $c) {
            $isIngredient = str_contains($c['link'], '/product-category/by-ingredient/') || in_array($c['slug'], self::LOOSE_INGREDIENTS, true);
            if (! $isIngredient) {
                continue;
            }
            $slug = self::INGREDIENT_ALIASES[$c['slug']] ?? $c['slug'];
            if (! isset($ingredients[$slug])) {
                $name = self::INGREDIENT_NAMES[$slug] ?? html_entity_decode($c['name'], ENT_QUOTES | ENT_HTML5);
                $ingredients[$slug] = Ingredient::create([
                    'name' => Str::ucfirst($name), 'slug' => $slug, 'icon' => 'droplet',
                    'sort_order' => $ingredients->count(), 'is_active' => true,
                ])->id;
            }
            $ids[] = $ingredients[$slug];
        }

        return array_values(array_unique($ids));
    }

    protected function attachImages(Product $product, array $images, string $dir): void
    {
        $saved = [];
        foreach ($images as $img) {
            if ($path = $this->download($img['src'], $dir, $product->slug)) {
                $saved[] = $path;
            }
        }
        if (! $saved) {
            $this->warn("  no images for {$product->name}");

            return;
        }
        $product->forceFill(['image' => $saved[0], 'hover_image' => $saved[1] ?? null])->saveQuietly();
        foreach (array_slice($saved, 1) as $i => $path) {
            ProductImage::create(['product_id' => $product->id, 'image' => $path, 'sort_order' => $i]);
        }
    }

    protected function download(string $url, string $dir, string $slug): ?string
    {
        if (! Str::startsWith($url, $this->base.'/')) {
            return null;
        }
        $res = Http::timeout(60)->retry(2, 1000)->get($url);
        $type = Str::before((string) $res->header('Content-Type'), ';');
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$type] ?? null;
        if (! $res->successful() || ! $ext || strlen($res->body()) > 8 * 1024 * 1024) {
            $this->warn("  image skipped: $url");

            return null;
        }
        $base = $dir.'/'.Str::limit($slug, 60, '').'-'.Str::lower(Str::random(6));
        // Old shop images are full-size PNGs; store a WebP no wider than the product page needs.
        $img = function_exists('imagewebp') ? @imagecreatefromstring($res->body()) : false;
        if ($img) {
            if (imagesx($img) > self::IMAGE_MAX) {
                $img = imagescale($img, self::IMAGE_MAX);
            }
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
            imagewebp($img, public_path($base.'.webp'), 82);
            imagedestroy($img);

            return $base.'.webp';
        }
        File::put(public_path($base.'.'.$ext), $res->body());

        return $base.'.'.$ext;
    }

    protected function cleanName(string $name): string
    {
        $name = Text::stripEmoji(html_entity_decode($name, ENT_QUOTES | ENT_HTML5));
        $name = preg_replace('/\s*\|\s*CareMi Beauty\s*$/i', '', $name);

        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /** Keeps the old shop's slug unless it was left over from another product (for example "indian-dress-2"). */
    protected function slugFor(string $wooSlug, string $name): string
    {
        $nameWords = explode('-', Str::slug($name));
        $shared = array_intersect(explode('-', Str::slug(urldecode($wooSlug))), $nameWords);

        return count($shared) >= 2 ? $wooSlug : Str::limit(Str::slug($name), 80, '');
    }

    protected function uniqueSlug(string $slug): string
    {
        $slug = Str::slug(urldecode($slug)) ?: Str::random(8);
        $candidate = $slug;
        for ($n = 2; Product::where('slug', $candidate)->exists(); $n++) {
            $candidate = "$slug-$n";
        }

        return $candidate;
    }
}
