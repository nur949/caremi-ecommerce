<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Slider;
use App\Support\Sanitizer;
use App\Support\Text;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Brings the non-product content of the old caremibeauty.com WordPress shop across:
 * logo, hero banners, brand logos, category and concern photos, blog posts, pages and contact details.
 * Products have their own command (caremi:import-woo). Safe to run again.
 */
class ImportWooContent extends Command
{
    protected $signature = 'caremi:import-woo-content {url=https://caremibeauty.com : WordPress site URL}';

    protected $description = 'Import logo, banners, brand logos, photos, blog posts, pages and contact details from the old shop';

    protected const DIR = 'uploads/imported/site';

    /** Old homepage slider, in its order: [image path under wp-content/uploads, name, link]. */
    protected const SLIDES = [
        ['2025/05/care-mi-sl-2.jpg', 'Glass skin essentials from Anua', '/brands/anua'],
        ['2025/05/Care-mi-sl-1.jpg', 'Stay luminous all day', '/brands/anua'],
        ['2025/05/Care-mi-sl-3.jpg', 'Vegan and cruelty-free skin care', '/brands/axis-y'],
        ['2025/12/শিরোনামহীন-ডিজাইন-5.png', 'Our picks for you', '/collections/toner'],
    ];

    /** Old logo strip (200 x 100 artwork) => brand name. */
    protected const BRAND_LOGOS = [
        '2025/05/1.png' => 'COSRX', '2025/05/2.png' => 'Beauty of Joseon', '2025/05/3.png' => 'Some By Mi',
        '2025/05/Untitled-design-2025-05-10T144446.448.jpg' => 'Anua', '2025/05/4.png' => 'iUNIK',
        '2025/05/5.png' => 'Isntree', '2025/05/6.png' => 'The Face Shop', '2025/05/7.png' => 'Laneige',
        '2025/05/8.png' => 'Etude House', '2025/05/9.png' => 'Innisfree', '2025/05/10.png' => 'MISSHA',
        '2025/05/11.png' => 'Dr.Jart+', '2025/05/12.png' => 'Neogen', '2025/05/13.png' => 'Banila Co',
        '2025/05/14.png' => 'SKIN1004', '2025/05/15.png' => 'Pyunkang Yul', '2025/05/16.png' => 'AXIS-Y',
    ];

    protected const CATEGORY_PHOTOS = [
        'cleanser' => 'Cleansers.png', 'toner' => 'Toners-Mists.png', 'serum-ampoule' => 'Serums.png',
        'moisturizer' => 'Moisturizers-Creams2-1.png', 'sunscreen' => 'Sunscreens.png', 'sheet-mask' => 'Masks.png',
        'eye-lip-care' => 'Eye-Creams.png', 'hair-care' => 'Hair-Care.png', 'body-care' => 'body-care.png',
    ];

    protected const CONCERN_PHOTOS = [
        'acne-blemishes' => 'Acne-Pimple-Control-2.jpg', 'hydration' => 'Dehydrated-Dull-Skin.jpg',
        'dark-spots-dullness' => 'Hyperpigmentation-.jpg', 'sensitive' => 'Redness-Irritation-.jpg',
        'oily-pores' => 'Uneven-Texture-Large.jpg', 'sun-protection' => 'Sun-Protection-After-.jpg',
        'anti-aging' => 'Anti-Aging-Wrinkle-1.jpg', 'dark-circles' => 'Dark-Circles-Eye-Bags.jpg',
        'barrier-care' => 'Spot-Scar-Treatment.jpg',
    ];

    /** Old page slug => [our slug, title]. Theme demo pages (Request Port, Support Service) are left out. */
    protected const PAGES = [
        'about-us' => ['about-us', 'About CareMi'],
        'why-care-mi' => ['why-caremi', 'Why CareMi'],
        'privacy-policy-2' => ['privacy-policy', 'Privacy Policy'],
        'refund-policy' => ['return-policy', 'Refund Policy'],
        'shipping-policy' => ['delivery-policy', 'Shipping Policy'],
        'terms-conditions' => ['terms-and-conditions', 'Terms and Conditions'],
    ];

    protected const CONTACT = [
        'hotline' => '+8801775006579',
        'phone' => '+8801318205360',
        'whatsapp' => '8801775006579',
        'email' => 'info@caremibeauty.com',
        'order_email' => 'info.caremibeauty@gmail.com',
        'address' => 'House-51, Road-02, Sector-2, Block-F, Aftab Nagar, Dhaka-1212',
    ];

    protected string $base;

    public function handle(): int
    {
        $this->base = rtrim((string) $this->argument('url'), '/');
        File::ensureDirectoryExists(public_path(self::DIR));

        $this->importBranding();
        $this->importSlides();
        $this->importBrandLogos();
        $this->importPhotos(Category::class, self::CATEGORY_PHOTOS, 'category');
        $this->importPhotos(Concern::class, self::CONCERN_PHOTOS, 'concern');
        $this->importPosts();
        $this->importPages();

        foreach (self::CONTACT as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->info('Contact details saved.');

        // Settings, menus and the home page read through the cache.
        Cache::flush();
        $this->removeOrphans();

        return self::SUCCESS;
    }

    /** Files from earlier runs that nothing points at any more. */
    protected function removeOrphans(): void
    {
        $used = implode('
', array_merge(
            Setting::pluck('value')->all(), Slider::pluck('image')->all(), Brand::pluck('logo')->all(),
            Category::pluck('image')->all(), Concern::pluck('image')->all(),
            Article::pluck('image')->all(), Article::pluck('body')->all(), Page::pluck('content')->all(),
        ));
        $removed = 0;
        foreach (File::files(public_path(self::DIR)) as $file) {
            if (! str_contains($used, $file->getFilename())) {
                File::delete($file->getPathname());
                $removed++;
            }
        }
        $this->info("$removed unused files removed.");
    }

    protected function importBranding(): void
    {
        $map = [
            'logo' => '2023/06/Untitled-design-9.png',
            'logo_light' => '2023/06/care-mi-two-line.png',
            'favicon' => '2025/05/cropped-Untitled-200-x-200-px.jpg',
        ];
        foreach ($map as $key => $file) {
            if ($path = $this->download($file, 'brand-'.$key, keepFormat: true)) {
                Setting::updateOrCreate(['key' => $key], ['value' => $path]);
            }
        }
        $this->info('Logo, footer logo and favicon saved.');
    }

    protected function importSlides(): void
    {
        $slides = [];
        foreach (self::SLIDES as $i => [$file, $name, $link]) {
            if ($path = $this->download($file, 'hero-'.($i + 1), maxWidth: 1920)) {
                $slides[] = ['image' => $path, 'title' => $name, 'button_url' => $link, 'sort_order' => $i];
            }
        }
        if (! $slides) {
            $this->warn('No hero banners downloaded; slides left as they were.');

            return;
        }
        DB::transaction(function () use ($slides) {
            Slider::query()->delete();
            foreach ($slides as $s) {
                Slider::create($s + ['mobile_image' => null, 'is_active' => true]);
            }
        });
        $this->info(count($slides).' hero banners saved.');
    }

    protected function importBrandLogos(): void
    {
        $brands = Brand::all()->keyBy(fn ($b) => $this->key($b->name));
        foreach (self::BRAND_LOGOS as $file => $name) {
            $brand = $brands[$this->key($name)] ?? Brand::create([
                'name' => $name, 'slug' => Str::slug(str_replace(['&', "'", '+'], ['and', '', ' plus'], $name)),
                'country' => 'South Korea', 'is_featured' => true, 'sort_order' => $brands->count(), 'is_active' => true,
            ]);
            if ($path = $this->download($file, 'brand-'.Str::slug($name), keepFormat: true)) {
                $brand->update(['logo' => $path]);
            }
        }
        $this->info(count(self::BRAND_LOGOS).' brand logos saved.');
    }

    /** @param class-string<Model> $model */
    protected function importPhotos(string $model, array $map, string $prefix): void
    {
        $n = 0;
        foreach ($map as $slug => $file) {
            $row = $model::where('slug', $slug)->first();
            if ($row && ($path = $this->download('2025/05/'.$file, $prefix.'-'.$slug, keepFormat: str_ends_with($file, '.png')))) {
                $row->update(['image' => $path]);
                $n++;
            }
        }
        $this->info("$n {$prefix} photos saved.");
    }

    protected function importPosts(): void
    {
        $posts = Http::timeout(30)->retry(3, 1000)->acceptJson()->get($this->base.'/wp-json/wp/v2/posts', ['per_page' => 100, '_embed' => 1])->throw()->json();
        DB::transaction(function () use ($posts) {
            Article::query()->each(fn (Article $a) => $a->delete());
            foreach ($posts as $p) {
                $title = Text::stripEmoji(html_entity_decode($p['title']['rendered'], ENT_QUOTES | ENT_HTML5));
                $body = $this->cleanHtml($p['content']['rendered'], $title, 'post-'.$p['slug']);
                $excerpt = trim(Text::stripEmoji(html_entity_decode(strip_tags($p['excerpt']['rendered']), ENT_QUOTES | ENT_HTML5)));
                $excerpt = preg_replace('/\s*(\[&hellip;\]|\[…\]|…)\s*$/u', '', $excerpt);
                $image = $p['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null;
                Article::create([
                    'title' => $title,
                    'slug' => $p['slug'],
                    'category' => $this->postCategory($title),
                    'excerpt' => Str::limit($excerpt, 220),
                    'body' => $body,
                    'image' => $image ? $this->download($this->uploadPath($image), 'post-'.Str::limit($p['slug'], 50, ''), maxWidth: 1400) : null,
                    'author' => 'CareMi',
                    'read_minutes' => max(1, (int) ceil(str_word_count(strip_tags($body)) / 200)),
                    'is_featured' => false,
                    'is_active' => true,
                    'published_at' => $p['date'],
                    'meta_title' => Str::limit($title, 60, ''),
                    'meta_description' => Str::limit($excerpt, 155),
                ]);
            }
        });
        $this->info(count($posts).' blog posts saved.');
    }

    protected function postCategory(string $title): string
    {
        $t = Str::lower($title);

        return match (true) {
            str_contains($t, 'ingredient') || str_contains($t, 'mucin') => 'ingredients',
            str_contains($t, 'routine') => 'routine',
            str_contains($t, 'sensitive') || str_contains($t, 'hydration') => 'concern',
            default => 'tips',
        };
    }

    protected function importPages(): void
    {
        $pages = collect(Http::timeout(30)->retry(3, 1000)->acceptJson()->get($this->base.'/wp-json/wp/v2/pages', ['per_page' => 100])->throw()->json())->keyBy('slug');
        $n = 0;
        foreach (self::PAGES as $old => [$slug, $title]) {
            if (! isset($pages[$old])) {
                continue;
            }
            $content = $this->cleanHtml($pages[$old]['content']['rendered'], $title, 'page-'.$slug);
            Page::updateOrCreate(['slug' => $slug], [
                'title' => $title, 'subtitle' => null, 'image' => null, 'content' => $content, 'is_active' => true,
                'meta_title' => $title, 'meta_description' => Str::limit(trim(strip_tags($content)), 155),
            ]);
            $n++;
        }
        $this->info("$n pages saved.");
    }

    /**
     * Rebuilds WordPress or Elementor markup as plain headings, paragraphs, lists and images:
     * no classes, inline styles, buttons, forms or emoji. The title heading is dropped (the page shows it).
     */
    protected function cleanHtml(string $html, string $title, string $imagePrefix): string
    {
        $html = preg_replace('#<(script|style|form|button|noscript|svg)\b[^>]*>.*?</\1>#is', '', $html);
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="root">'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);
        $blocks = $xp->query('//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::p or self::ul or self::ol or self::blockquote or self::img]');

        $out = [];
        $seen = [];
        $imgN = 0;
        foreach ($blocks as $el) {
            /** @var DOMElement $el */
            // Skip anything already inside a collected block (a <p> inside a list or quote).
            for ($a = $el->parentNode; $a && $a instanceof DOMElement && $a->getAttribute('id') !== 'root'; $a = $a->parentNode) {
                if (in_array($a->nodeName, ['ul', 'ol', 'blockquote', 'p'], true)) {
                    continue 2;
                }
            }
            $tag = $el->nodeName;
            if ($tag === 'img') {
                $src = $el->getAttribute('src');
                if ($src && ($path = $this->download($this->uploadPath($src), $imagePrefix.'-img'.(++$imgN), maxWidth: 1200))) {
                    $out[] = '<p><img src="/'.$path.'" alt="'.e($el->getAttribute('alt')).'"></p>';
                }

                continue;
            }
            $inner = '';
            foreach ($el->childNodes as $child) {
                $inner .= $doc->saveHTML($child);
            }
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5)));
            if ($text === '' || isset($seen[$tag.$text])) {
                continue;
            }
            $seen[$tag.$text] = true;
            if (str_starts_with($tag, 'h')) {
                if ($this->key($text) === $this->key($title) || $this->key($text) === $this->key(str_replace('CareMi', 'Care Mi', $title))) {
                    continue;
                }
                // Page titles are the only h1; content headings start at h2.
                $level = max(2, min(4, (int) $tag[1]));
                $out[] = "<h$level>".e(rtrim(Text::stripEmoji($text), ' :'))."</h$level>";

                continue;
            }
            // Drop WordPress classes and inline styles; the site styles plain markup.
            $inner = preg_replace('/\s(?:class|style|id|data-[\w-]+)="[^"]*"/i', '', $inner);
            $out[] = "<$tag>".$inner."</$tag>";
        }

        return (string) Sanitizer::html(Text::stripEmoji(implode("\n", $out)));
    }

    /** "https://site/wp-content/uploads/2025/05/a-300x200.jpg" => "2025/05/a.jpg" (the full-size original). */
    protected function uploadPath(string $url): string
    {
        $path = Str::after(urldecode($url), '/wp-content/uploads/');

        return preg_replace('/-\d+x\d+(\.\w+)$/', '$1', $path);
    }

    protected function download(string $file, string $name, bool $keepFormat = false, int $maxWidth = 1000): ?string
    {
        $url = $this->base.'/wp-content/uploads/'.implode('/', array_map('rawurlencode', explode('/', $file)));
        $res = Http::timeout(60)->retry(2, 1000)->get($url);
        $type = Str::before((string) $res->header('Content-Type'), ';');
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$type] ?? null;
        if (! $res->successful() || ! $ext || strlen($res->body()) > 10 * 1024 * 1024) {
            $this->warn("  skipped: $file");

            return null;
        }
        $base = self::DIR.'/'.Str::slug($name).'-'.Str::lower(Str::random(5));
        // Logos keep their PNG transparency as is; photos and banners become WebP.
        $img = ! $keepFormat && function_exists('imagewebp') ? @imagecreatefromstring($res->body()) : false;
        if ($img) {
            if (imagesx($img) > $maxWidth) {
                $img = imagescale($img, $maxWidth);
            }
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
            imagewebp($img, public_path($base.'.webp'), 84);
            imagedestroy($img);

            return $base.'.webp';
        }
        File::put(public_path($base.'.'.$ext), $res->body());

        return $base.'.'.$ext;
    }

    protected function key(string $name): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower($name));
    }
}
