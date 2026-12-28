<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImport;
use App\Support\Sanitizer;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Imports products from a CSV in small batches. A row matches an existing product by SKU,
 * then by name; brands and categories are created when missing; images are downloaded from
 * public http(s) addresses only, checked, resized and saved as WebP.
 */
class ProductCsvImporter
{
    public const COLUMNS = [
        'name', 'sku', 'brand', 'category', 'subcategory', 'price', 'sale_price', 'stock', 'size',
        'short_description', 'description', 'image_url', 'gallery_urls', 'skin_types', 'wholesale_price', 'wholesale_min', 'active',
    ];

    protected const MAX_IMAGE_BYTES = 8 * 1024 * 1024;

    protected const MAX_SIDE = 1200;

    /** @return array{0: list<string>, 1: list<array<string, string>>} header and rows */
    public static function read(string $path): array
    {
        $fh = fopen($path, 'r');
        if (! $fh) {
            throw new RuntimeException('The file could not be read.');
        }
        $first = fgets($fh);
        rewind($fh);
        $delimiter = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',';
        $header = fgetcsv($fh, 0, $delimiter) ?: [];
        // Excel adds a byte order mark; headers are matched case-insensitively.
        $header = array_map(fn ($h) => Str::snake(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        $rows = [];
        while (($line = fgetcsv($fh, 0, $delimiter)) !== false) {
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_slice($line, 0, count($header)), count($header), ''));
        }
        fclose($fh);

        return [$header, $rows];
    }

    /** Processes the next $batch rows of an import and stores the progress. */
    public function runBatch(ProductImport $import, int $batch = 15): ProductImport
    {
        [, $rows] = self::read(Storage::disk('local')->path($import->file));
        $errors = $import->errors ?? [];
        $slice = array_slice($rows, $import->processed, $batch, true);

        foreach ($slice as $i => $row) {
            try {
                $this->importRow($row, $import->replace_images) ? $import->created++ : $import->updated++;
            } catch (Throwable $e) {
                $import->failed++;
                if (count($errors) < 200) {
                    $errors[] = 'Row '.($i + 2).': '.Str::limit($e->getMessage(), 180);
                }
            }
            $import->processed++;
        }
        $import->errors = $errors;
        $import->status = $import->processed >= $import->total ? 'done' : 'running';
        $import->save();

        return $import;
    }

    /** @return bool true when a new product was created */
    protected function importRow(array $row, bool $replaceImages): bool
    {
        $v = fn (string $k) => trim((string) ($row[$k] ?? ''));
        $name = clean_dashes(Str::limit($v('name'), 200, ''));
        $price = (float) preg_replace('/[^\d.]/', '', $v('price'));
        if ($name === '' || $price <= 0) {
            throw new RuntimeException('Name and a price above 0 are required.');
        }

        $product = ($v('sku') !== '' ? Product::where('sku', $v('sku'))->first() : null) ?? Product::where('name', $name)->first();
        $isNew = ! $product;
        $product ??= new Product(['slug' => $this->uniqueSlug($name)]);

        $brand = $v('brand') !== '' ? $this->brand($v('brand')) : null;
        $category = $v('category') !== '' ? $this->category($v('category')) : null;
        $sub = $category && $v('subcategory') !== '' ? $this->category($v('subcategory'), $category->id) : null;
        $sale = (float) preg_replace('/[^\d.]/', '', $v('sale_price'));
        $wsPrice = (float) preg_replace('/[^\d.]/', '', $v('wholesale_price'));
        $skins = array_values(array_intersect(array_map(fn ($s) => Str::slug(trim($s)), explode(',', $v('skin_types'))), array_keys(Product::SKIN_TYPES)));

        $product->fill(array_filter([
            'name' => $name,
            'sku' => $v('sku') ?: null,
            'brand' => $brand?->name,
            'brand_id' => $brand?->id,
            'category_id' => $sub?->parent_id ?? $category?->id,
            'subcategory_id' => $sub?->id,
            'price' => $price,
            'sale_price' => $sale > 0 && $sale < $price ? $sale : null,
            'stock' => $v('stock') !== '' ? max(0, (int) $v('stock')) : null,
            'unit' => $v('size') ?: null,
            'short_description' => $v('short_description') !== '' ? Str::limit(strip_tags($v('short_description')), 500, '') : null,
            'description' => $v('description') !== '' ? Sanitizer::html($v('description')) : null,
            'skin_types' => $skins ?: null,
            'wholesale_price' => $wsPrice > 0 && $wsPrice < $price ? $wsPrice : null,
            'wholesale_min' => $wsPrice > 0 ? max(2, (int) $v('wholesale_min')) : null,
        ], fn ($x) => $x !== null));
        if ($v('sale_price') !== '' && ! ($sale > 0 && $sale < $price)) {
            $product->sale_price = null;
        }
        $product->is_active = ! in_array(strtolower($v('active')), ['0', 'no', 'false', 'inactive'], true);
        $product->is_approved = true;
        if ($isNew) {
            $product->stock ??= 0;
        }

        if ($v('image_url') !== '' && ($isNew || $replaceImages || ! $product->image)) {
            $product->image = $this->downloadImage($v('image_url'));
        }
        if ($isNew && ! $product->image) {
            throw new RuntimeException('The main image could not be downloaded, so the product was not created.');
        }
        $product->save();

        if ($v('gallery_urls') !== '' && ($isNew || $replaceImages)) {
            $product->images()->delete();
            foreach (array_slice(array_filter(array_map('trim', preg_split('/[|\n]/', $v('gallery_urls')))), 0, 8) as $n => $url) {
                try {
                    $product->images()->create(['image' => $this->downloadImage($url), 'sort_order' => $n]);
                } catch (Throwable) {
                    // A broken gallery link does not fail the product; the main image is enough.
                }
            }
        }

        return $isNew;
    }

    /** Downloads one image from a public address and saves it as WebP. */
    public function downloadImage(string $url): string
    {
        $parts = parse_url($url);
        if (! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            throw new RuntimeException('Image link must start with http:// or https://');
        }
        // Server-side request safety: only addresses on the public internet are fetched.
        $ips = gethostbynamel($parts['host']) ?: [];
        if (! $ips || collect($ips)->contains(fn ($ip) => ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            throw new RuntimeException('Image host is not a public address.');
        }

        $res = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (product import)'])->connectTimeout(8)->timeout(20)->withoutRedirecting()->get($url);
        if (in_array($res->status(), [301, 302, 303, 307, 308], true) && ($to = $res->header('Location'))) {
            return $this->downloadImage(str_starts_with($to, 'http') ? $to : ($parts['scheme'].'://'.$parts['host'].'/'.ltrim($to, '/')));
        }
        if (! $res->successful()) {
            throw new RuntimeException('Image link returned HTTP '.$res->status().'.');
        }
        $body = $res->body();
        if (strlen($body) > self::MAX_IMAGE_BYTES || strlen($body) < 64) {
            throw new RuntimeException('Image is empty or larger than 8 MB.');
        }
        $info = @getimagesizefromstring($body);
        $src = $info ? @imagecreatefromstring($body) : false;
        if (! $info || ! $src || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            throw new RuntimeException('Link is not a JPG, PNG, WebP or GIF image.');
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $dst = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);

        $dir = 'uploads/products/'.now()->format('Y/m');
        File::ensureDirectoryExists(public_path($dir));
        $rel = $dir.'/'.Str::lower(Str::random(16)).'.webp';
        imagewebp($dst, public_path($rel), 84);

        return $rel;
    }

    protected function brand(string $name): Brand
    {
        $name = Str::limit(clean_dashes($name), 80, '');

        return Brand::whereRaw('LOWER(name) = ?', [Str::lower($name)])->first()
            ?? Brand::create(['name' => $name, 'slug' => $this->freeSlug(Brand::class, $name), 'is_active' => true]);
    }

    protected function category(string $name, ?int $parentId = null): Category
    {
        $name = Str::limit(clean_dashes($name), 80, '');

        return Category::whereRaw('LOWER(name) = ?', [Str::lower($name)])->where('parent_id', $parentId)->first()
            ?? Category::create(['name' => $name, 'slug' => $this->freeSlug(Category::class, $name), 'parent_id' => $parentId, 'is_active' => true]);
    }

    protected function uniqueSlug(string $name): string
    {
        return $this->freeSlug(Product::class, $name);
    }

    protected function freeSlug(string $model, string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        for ($i = 2; $model::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
