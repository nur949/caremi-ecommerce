<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;

/**
 * Tidies product descriptions brought over from the old shop so they are plain, well-formed HTML:
 * no page-builder wrappers, no repeated title, no category or keyword lists, headings from h2 down.
 */
class ImportedHtml
{
    /** Sections the old shop appended to descriptions that are not product copy. */
    protected const DROP_HEADINGS = ['categories', 'category', 'tags', 'keywords'];

    public static function clean(?string $html, string $productName): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }
        $html = preg_replace('#</?(div|section|span)\b[^>]*>#i', '', $html);
        $html = preg_replace('#<hr\s*/?>#i', '', $html);

        // Drop the title heading, untitled headings, and the category or keyword sections they introduce.
        $parts = preg_split('#(<h[1-6][^>]*>.*?</h[1-6]>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $kept = '';
        $skip = false;
        foreach ($parts as $part) {
            if (preg_match('#^<h([1-6])[^>]*>(.*?)</h[1-6]>$#is', trim($part), $m)) {
                $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5));
                $key = mb_strtolower(rtrim($text, ' :'));
                $skip = $text === '' || in_array($key, self::DROP_HEADINGS, true);
                if ($skip || $key === mb_strtolower($productName)) {
                    continue;
                }
                $level = max(2, min(4, (int) $m[1]));
                $kept .= "<h$level>".e($text)."</h$level>\n";

                continue;
            }
            if (! $skip) {
                $kept .= $part;
            }
        }

        return Sanitizer::html(self::balance($kept));
    }

    /** Re-parse so any tag left open or closed by the cuts above comes out well formed. */
    protected static function balance(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $out = '';
        foreach ($doc->documentElement->childNodes as $node) {
            $out .= $doc->saveHTML($node);
        }

        return trim(preg_replace("/\n{3,}/", "\n\n", $out));
    }
}
