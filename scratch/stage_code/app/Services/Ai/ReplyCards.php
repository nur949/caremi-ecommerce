<?php

namespace App\Services\Ai;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Turns the model's text plus the tool results into one clean answer: each product the reply
 * names becomes a card (photo, name, price, the reply's reason for it), the reason lines leave
 * the text so nothing is listed twice, and products the reply did not pick are dropped.
 */
class ReplyCards
{
    /** A product counts as named when the bold text covers this share of its own name. */
    protected const MATCH = 0.8;

    protected const MAX_CARDS = 4;

    /** @return array{reply: string, cards: array} */
    public static function build(array $cards, string $reply): array
    {
        $found = collect($cards)->where('type', 'products')->pluck('items')->flatten(1)->unique('id')->values();
        $others = collect($cards)->where('type', '!=', 'products')->values()->all();

        $picked = [];
        $kept = [];
        foreach (preg_split('/\R/u', $reply) as $line) {
            // "- **Name** - why it fits" lines become the card's note.
            if (preg_match('/^\s*(?:[-*\x{2022}]|\d+[.)])?\s*\*\*(.+?)\*\*\s*(?:\([^)]*\))?\s*[-\x{2013}\x{2014}:,]?\s*(.*)$/u', $line, $m)
                && ($item = self::find($m[1], $found, $picked))) {
                $picked[$item['id']] = $item + ['note' => self::tidy($m[2])];

                continue;
            }
            preg_match_all('/\*\*(.+?)\*\*/u', $line, $inline);
            foreach ($inline[1] as $name) {
                if ($item = self::find($name, $found, $picked)) {
                    $picked[$item['id']] = $item;
                }
            }
            $kept[] = $line;
        }

        $text = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $kept)));
        // Nothing named: a short pick of what the tools found, as before.
        $items = $picked ? array_values($picked) : $found->take(3)->all();
        $items = array_slice($items, 0, self::MAX_CARDS);

        return [
            'reply' => $text !== '' ? $text : ($items ? '' : $reply),
            'cards' => $items ? [['type' => 'products', 'items' => $items], ...$others] : $others,
        ];
    }

    /** Best tool result for a bold name, or the catalogue when the reply names something it found earlier. */
    protected static function find(string $bold, Collection $found, array $picked): ?array
    {
        $words = self::words($bold);
        if (! $words) {
            return null;
        }
        $best = null;
        $bestScore = self::MATCH;
        foreach ($found as $item) {
            if (isset($picked[$item['id']])) {
                continue;
            }
            $score = self::score($words, (string) $item['name'], (string) ($item['brand'] ?? ''));
            if ($score >= $bestScore) {
                [$best, $bestScore] = [$item, $score];
            }
        }
        if ($best) {
            return $best;
        }

        $candidates = Product::active()
            ->where(fn ($q) => collect($words)->sortByDesc(fn ($w) => mb_strlen($w))->take(2)
                ->each(fn ($w) => $q->where('name', 'like', '%'.addcslashes($w, '%_\\').'%')))
            ->take(10)->get();
        $match = $candidates->filter(fn ($p) => ! isset($picked[$p->id]) && self::score($words, $p->name, (string) $p->brand) >= self::MATCH)
            ->sortByDesc(fn ($p) => self::score($words, $p->name, (string) $p->brand))->first();

        return $match ? SalesTools::productCard($match) : null;
    }

    /**
     * Full or near-full product name in bold scores by how much of the name it covers. A shortened
     * name ("Centella Ampoule") also counts when every one of its words is in the brand or name.
     */
    protected static function score(array $boldWords, string $productName, string $brand): float
    {
        $name = self::words($productName);
        if (! $name) {
            return 0;
        }
        $coverage = count(array_intersect($name, $boldWords)) / count($name);
        $shortened = count($boldWords) >= 2 && ! array_diff($boldWords, [...$name, ...self::words($brand)]);

        return max($coverage, $shortened ? self::MATCH + 0.01 : 0);
    }

    protected static function words(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}%]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) > 1 && ! in_array($w, ['the', 'and', 'for', 'with'], true))));
    }

    protected static function tidy(string $note): ?string
    {
        $note = trim(preg_replace('/\s+/u', ' ', str_replace('**', '', $note)), " \t-\x{2013}:");

        return $note !== '' ? mb_substr($note, 0, 220) : null;
    }
}
