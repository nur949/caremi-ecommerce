<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Splits a product description (sanitised HTML) into the product page tabs by its headings:
 * "Key Benefits" text goes to the benefits tab, "How to Use" to its own tab, and so on.
 * Whatever has no tab of its own stays in the overview.
 */
class ProductSections
{
    /** Tab key => heading words that belong to it. */
    protected const TABS = [
        'benefits' => ['benefit', 'why you', 'what it does'],
        'ingredients' => ['ingredient'],
        'usage' => ['how to use', 'how to apply', 'directions', 'usage'],
        'faq' => ['faq', 'frequently asked'],
    ];

    /** @return array{overview: string, benefits: ?string, ingredients: ?string, usage: ?string, faq: ?string, highlights: string[]} */
    public static function split(?string $html): array
    {
        $out = ['overview' => '', 'benefits' => null, 'ingredients' => null, 'usage' => null, 'faq' => null, 'highlights' => []];
        if (! $html) {
            return $out;
        }
        $parts = preg_split('#(<h[2-4][^>]*>.*?</h[2-4]>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $current = 'overview';
        foreach ($parts as $part) {
            if (preg_match('#^<h[2-4][^>]*>(.*?)</h[2-4]>$#is', trim($part), $m)) {
                $current = self::tabFor(strip_tags($m[1]));
                if ($current === 'overview') {
                    $out['overview'] .= $part;
                }

                continue;
            }
            $out[$current] = ($out[$current] ?? '').$part;
        }
        foreach (['benefits', 'ingredients', 'usage', 'faq'] as $k) {
            $out[$k] = trim(strip_tags((string) $out[$k])) === '' ? null : trim($out[$k]);
        }
        $out['overview'] = trim($out['overview']);

        if ($out['benefits'] && preg_match_all('#<li[^>]*>(.*?)</li>#is', $out['benefits'], $li)) {
            $out['highlights'] = array_slice(array_map(fn ($t) => trim(html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5)), $li[1]), 0, 3);
        }

        return $out;
    }

    protected static function tabFor(string $heading): string
    {
        $h = mb_strtolower($heading);
        foreach (self::TABS as $tab => $words) {
            foreach ($words as $w) {
                if (str_contains($h, $w)) {
                    return $tab;
                }
            }
        }

        return 'overview';
    }
}
