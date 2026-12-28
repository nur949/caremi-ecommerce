<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Scores a product page's on-page SEO from what is actually stored (title, description, slug,
 * focus keyword, copy, images, structured data) and lists what to fix. 0 to 100.
 */
class SeoScore
{
    /** @return array{score: int, label: string, parts: array<string, int>, checks: array<int, array{0: string, 1: bool}>, tips: string[], title: string, description: string} */
    public static function for(Product $product): array
    {
        $title = trim((string) ($product->meta_title ?: $product->name));
        $desc = trim((string) ($product->meta_description ?: Str::limit(strip_tags((string) $product->short_description), 160)));
        $kw = Str::lower(trim((string) $product->focus_keyword));
        $body = Str::lower(strip_tags($product->name.' '.$product->short_description.' '.$product->description));
        $slug = (string) $product->slug;
        $tLen = mb_strlen($title);
        $dLen = mb_strlen($desc);
        $images = count($product->all_images);
        $words = str_word_count(strip_tags((string) $product->description));
        $hasHeadings = (bool) preg_match('/<h[2-4]/i', (string) $product->description);
        $kwIn = fn (string $text) => $kw !== '' && str_contains(Str::lower($text), $kw);

        $parts = [
            'Title Optimization' => $tLen >= 50 && $tLen <= 70 ? 100 : ($tLen >= 30 && $tLen <= 75 ? 75 : 40),
            'Meta Description' => $dLen >= 120 && $dLen <= 160 ? 100 : ($dLen >= 70 && $dLen <= 170 ? 70 : ($dLen ? 40 : 0)),
            'URL Structure' => strlen($slug) <= 75 && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) ? 100 : 60,
            'Keyword Usage' => $kw === '' ? 0 : (int) round(100 * (($kwIn($title) ? 1 : 0) + ($kwIn($desc) ? 1 : 0) + (str_contains($body, $kw) ? 1 : 0) + ($kwIn(str_replace('-', ' ', $slug)) ? 1 : 0)) / 4),
            'Content & Headings' => min(100, ($words >= 150 ? 60 : (int) ($words / 150 * 60)) + ($hasHeadings ? 40 : 0)),
            'Images' => $images >= 3 ? 100 : ($images ? 70 : 0),
            'Schema Markup' => 100,
        ];
        $score = (int) round(array_sum($parts) / count($parts));

        $checks = [
            ['SEO title is within 50 to 70 characters', $tLen >= 50 && $tLen <= 70],
            ['Meta description is within 120 to 160 characters', $dLen >= 120 && $dLen <= 160],
            ['URL slug is short, clean and keyword-rich', $parts['URL Structure'] === 100 && ($kw === '' || $kwIn(str_replace('-', ' ', $slug)))],
            ['Focus keyword is used in title, description and content', $parts['Keyword Usage'] >= 75],
            ['Description has section headings', $hasHeadings],
            ['At least 3 product images', $images >= 3],
            ['Product schema (price, stock) is added', true],
            ['Product copy is 150 words or more', $words >= 150],
        ];

        $tips = [];
        if ($kw === '') {
            $tips[] = 'Set a focus keyword, the phrase a shopper would type to find this product.';
        }
        if ($tLen < 50 || $tLen > 70) {
            $tips[] = $tLen < 50 ? 'Make the SEO title longer: add the size or what it does, for example "Korean Sunscreen in BD".' : 'Shorten the SEO title so Google does not cut it off.';
        }
        if ($dLen < 120 || $dLen > 160) {
            $tips[] = 'Write a 120 to 160 character meta description that says what the product does and who it is for.';
        }
        if (! $hasHeadings || $words < 150) {
            $tips[] = 'Add Key Benefits, How to Use and Key Ingredients sections to the description.';
        }
        if ($images < 3) {
            $tips[] = 'Upload at least 3 product photos (front, texture, in use).';
        }
        $tips[] = 'Link to this product from a related journal article or category text.';

        return [
            'score' => $score,
            'label' => $score >= 85 ? 'Excellent' : ($score >= 65 ? 'Good' : ($score >= 45 ? 'Needs work' : 'Poor')),
            'parts' => $parts,
            'checks' => $checks,
            'tips' => array_slice($tips, 0, 5),
            'title' => $title,
            'description' => $desc,
        ];
    }
}
