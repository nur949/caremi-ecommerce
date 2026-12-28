<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Text clean-up for content that comes from outside the admin (the old WordPress shop).
 */
class Text
{
    /** Emoji, pictographs and dingbats (✨ 💚 ✔), with their joiners and variation selectors. */
    protected const EMOJI = '/(?:[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2300}-\x{23FF}\x{E0020}-\x{E007F}\x{FE0F}\x{200D}\x{20E3}])+[ \x{00A0}]?/u';

    /** WordPress swaps emoji for <img class="emoji"> SVGs from s.w.org. */
    protected const WP_EMOJI_IMG = '/<img[^>]+(?:class="[^"]*\bemoji\b[^"]*"|s\.w\.org\/images\/core\/emoji)[^>]*>\s?/i';

    public static function stripEmoji(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }
        $text = preg_replace(self::WP_EMOJI_IMG, '', $text) ?? $text;

        return preg_replace(self::EMOJI, '', $text) ?? $text;
    }
}
