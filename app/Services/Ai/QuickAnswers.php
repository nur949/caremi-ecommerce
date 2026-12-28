<?php

namespace App\Services\Ai;

use App\Models\ChatAnswer;
use App\Models\ChatConversation;
use App\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Instant replies for common questions (delivery fee, COD, "toner for oily skin" and so on)
 * from the chat_answers table, so the shopper gets an answer in milliseconds and the AI
 * model is only called for everything else. Short first questions the AI answered without
 * touching the catalogue are saved here too, so the library grows on its own.
 */
class QuickAnswers
{
    public const CACHE_KEY = 'chat_answers.index';

    protected const MAX_WORDS = 12;

    protected const MIN_SIMILARITY = 0.75;

    /** Spelling variants shoppers use, folded into one form before matching. */
    protected const VARIANTS = [
        'valo' => 'bhalo', 'balo' => 'bhalo', 'bhalo' => 'bhalo', 'jnno' => 'jonno', 'jonne' => 'jonno', 'jnne' => 'jonno', 'jonno' => 'jonno',
        'kemne' => 'kivabe', 'kibhabe' => 'kivabe', 'kivabe' => 'kivabe', 'kibabe' => 'kivabe', 'konta' => 'kon', 'konti' => 'kon',
        'kto' => 'koto', 'koto' => 'koto', 'delivary' => 'delivery', 'delevery' => 'delivery', 'deliveri' => 'delivery', 'dilivery' => 'delivery',
        'charj' => 'charge', 'chrg' => 'charge', 'skiner' => 'skin er', 'skine' => 'skin e', 'facewash' => 'face wash', 'sunblock' => 'sunscreen',
        'moisturiser' => 'moisturizer', 'moisturizar' => 'moisturizer', 'moscherizer' => 'moisturizer', 'ase' => 'ache', 'asey' => 'ache', 'achey' => 'ache',
        'nai' => 'nai', 'nei' => 'nai', 'dhakar' => 'dhaka', 'dhakay' => 'dhaka', 'thanku' => 'thanks', 'thank' => 'thanks', 'thnx' => 'thanks', 'thx' => 'thanks',
        'orginal' => 'original', 'originl' => 'original', 'hello' => 'hello', 'helo' => 'hello', 'hlw' => 'hello', 'hii' => 'hi', 'hiii' => 'hi',
    ];

    /** Polite words that carry no meaning for matching. */
    protected const FILLER = ['please', 'plz', 'pls', 'apu', 'apa', 'apo', 'bhai', 'vai', 'bhaiya', 'vaiya', 'sir', 'madam', 'mam', 'maam', 'ji', 'the', 'a', 'an', 'accha', 'acha', 'hmm', 'আপু', 'ভাই', 'ভাইয়া', 'প্লিজ'];

    /**
     * Words that change the meaning: a fuzzy match must agree on all of them, so "toner for
     * dry skin" never answers "toner for oily skin" and a "no" is never ignored.
     */
    protected const KEY_TERMS = [
        'oily', 'dry', 'combination', 'sensitive', 'acne', 'prone', 'cleanser', 'wash', 'toner', 'serum', 'ampoule', 'moisturizer', 'cream',
        'sunscreen', 'sheet', 'mask', 'eye', 'lip', 'balm', 'makeup', 'hair', 'shampoo', 'body', 'lotion', 'pimple', 'brono', 'spot', 'spots', 'daag',
        'pigmentation', 'pores', 'redness', 'dark', 'barrier', 'inside', 'outside', 'baire', 'moddhe', 'bkash', 'nagad', 'card', 'cod', 'cash',
        'return', 'exchange', 'refund', 'not', 'no', 'na', 'nai', 'without', 'free', 'track',
        'তৈলাক্ত', 'শুষ্ক', 'মিশ্র', 'সংবেদনশীল', 'ব্রণপ্রবণ', 'ক্লিনজার', 'ফেসওয়াশ', 'টোনার', 'সিরাম', 'ময়েশ্চারাইজার', 'ক্রিম', 'সানস্ক্রিন', 'শিট',
        'মাস্ক', 'আই', 'মেকআপ', 'হেয়ার', 'বডি', 'লোশন', 'ব্রণ', 'দাগ', 'লোমকূপ', 'ভিতরে', 'বাইরে', 'বিকাশে', 'নগদে', 'রিটার্ন', 'ফ্রি', 'না', 'নাই', 'নেই',
    ];

    protected const BANGLISH = '/\b(ami|amar|amake|apni|apnar|apnader|tumi|tomar|ki|kemon|koro|koren|korbo|lagbe|lage|chai|dao|den|ache|nai|bhalo|kon|kivabe|kothay|ta|gulo|er|jonno|dam|koto|taka|hobe|hoy|pabo|parbo|jabe|dhonnobad|salam|assalamualaikum|kobe|din)\b/i';

    public function __construct(protected SalesTools $tools, protected ChatConversation $conversation) {}

    public static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/[^\p{L}\p{M}\p{N}\s]+/u', ' ', $text);
        $words = preg_split('/\s+/u', (string) $text, -1, PREG_SPLIT_NO_EMPTY);
        $words = array_map(fn ($w) => self::VARIANTS[$w] ?? $w, $words);
        $words = preg_split('/\s+/u', implode(' ', $words), -1, PREG_SPLIT_NO_EMPTY);

        return Str::limit(implode(' ', array_values(array_diff($words, self::FILLER))), 240, '');
    }

    public static function language(string $text): ?string
    {
        if (preg_match('/\p{Bengali}/u', $text)) {
            return 'bn';
        }
        if (! preg_match('/^[\p{Latin}\p{N}\p{P}\p{S}\s]+$/u', $text)) {
            return null;
        }

        return preg_match(self::BANGLISH, $text) ? 'banglish' : 'en';
    }

    /** @return string|null the reply, or null to let the AI model answer */
    public function reply(string $text): ?string
    {
        $entry = $this->match($text);
        if (! $entry) {
            return null;
        }

        $answer = $entry->answer;
        if ($entry->action === 'products') {
            $result = $this->tools->call('search_products', (array) $entry->action_args);
            // No exact products (only "popular alternatives") means the canned line would be wrong.
            if (empty($result['products']) || ! empty($result['note'])) {
                $this->tools->cards = [];

                return null;
            }
            // The products themselves are shown as cards (photo, name, price) under the reply.
            $answer = preg_replace('/:?\s*\{products\}\s*/u', $entry->language === 'bn' ? '। ' : '. ', $answer);
        }

        ChatAnswer::whereKey($entry->id)->increment('hits');
        $this->conversation->messages()->create(['role' => 'tool', 'tool' => 'quick_answer', 'payload' => ['answer_id' => $entry->id, 'question' => $entry->question]]);

        return trim(preg_replace('/[ \t]+/', ' ', strtr($answer, $this->placeholders($entry->language))));
    }

    /**
     * Save a context-free AI answer so the next shopper asking the same thing gets it instantly.
     *
     * @param  list<string>  $toolsUsed
     */
    public function learn(string $text, string $reply, array $toolsUsed): void
    {
        $normalized = self::normalize($text);
        $words = count(preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY));
        $language = self::language($text);

        // Only the shopper's first message (no earlier context), no catalogue or cart data,
        // no phone or order numbers, and a short question.
        if (! $language || $words < 2 || $words > self::MAX_WORDS || preg_match('/\d{4,}/', $text)
            || array_diff($toolsUsed, ['store_info']) || mb_strlen($reply) > 700 || $reply === ''
            || $this->conversation->messages()->where('role', 'user')->count() > 1) {
            return;
        }

        if (ChatAnswer::where('normalized', $normalized)->exists()) {
            return;
        }
        try {
            ChatAnswer::create(['question' => Str::limit(trim($text), 240, ''), 'language' => $language, 'answer' => $reply, 'source' => 'learned']);
        } catch (UniqueConstraintViolationException) {
            // Another shopper asked the same question at the same moment; theirs is saved.
        }
    }

    protected function match(string $text): ?ChatAnswer
    {
        $normalized = self::normalize($text);
        $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
        if (! $words || count($words) > self::MAX_WORDS) {
            return null;
        }

        $index = Cache::rememberForever(self::CACHE_KEY, fn () => ChatAnswer::active()->get(['id', 'normalized', 'language'])
            ->map(fn ($a) => [$a->id, $a->normalized, $a->language])->all());

        $bestId = null;
        foreach ($index as [$id, $candidate]) {
            if ($candidate === $normalized) {
                $bestId = $id;
                break;
            }
        }

        if (! $bestId && count($words) >= 2) {
            $language = self::language($text);
            $tokens = array_unique($words);
            $keys = array_intersect($tokens, self::KEY_TERMS);
            $best = self::MIN_SIMILARITY;
            foreach ($index as [$id, $candidate, $candidateLanguage]) {
                if ($candidateLanguage !== $language) {
                    continue;
                }
                $other = array_unique(explode(' ', $candidate));
                if (count($other) < 2 || array_values(array_diff($keys, $other)) || array_values(array_diff(array_intersect($other, self::KEY_TERMS), $tokens))) {
                    continue;
                }
                $score = count(array_intersect($tokens, $other)) / count(array_unique([...$tokens, ...$other]));
                if ($score >= $best) {
                    [$best, $bestId] = [$score, $id];
                }
            }
        }

        return $bestId ? ChatAnswer::active()->find($bestId) : null;
    }

    protected function placeholders(string $language): array
    {
        $free = (float) setting('free_shipping_min', 0);
        $freeAmount = money($free);
        $methods = Order::enabledPaymentMethods();
        $cod = isset($methods['cod']);

        return [
            '{bot_name}' => setting('ai_bot_name', 'Skin Rosy beauty advisor'),
            '{inside_fee}' => money((float) setting('shipping_inside_dhaka', 60)),
            '{outside_fee}' => money((float) setting('shipping_outside_dhaka', 120)),
            '{delivery_time}' => (string) setting('delivery_time', ''),
            '{hotline}' => (string) setting('hotline', ''),
            '{whatsapp}' => (string) setting('whatsapp', ''),
            '{email}' => (string) setting('email', ''),
            '{hours}' => (string) setting('business_hours', ''),
            '{payments}' => implode(', ', $methods),
            '{track_url}' => route('track'),
            '{stores_url}' => route('stores'),
            '{offers_url}' => route('offers'),
            '{returns_url}' => route('page', 'return-policy'),
            '{return_form_url}' => route('returns'),
            '{authenticity_url}' => route('page', 'authenticity'),
            '{free_note}' => $free <= 0 ? '' : match ($language) {
                'bn' => "{$freeAmount} এর বেশি অর্ডারে ডেলিভারি ফ্রি।",
                'banglish' => "{$freeAmount} er upore order korle delivery free.",
                default => "Delivery is free on orders over {$freeAmount}.",
            },
            '{cod}' => match ($language) {
                'bn' => $cod ? 'হ্যাঁ, ক্যাশ অন ডেলিভারি আছে। পণ্য হাতে পেয়ে টাকা দেবেন।' : 'এই মুহূর্তে ক্যাশ অন ডেলিভারি বন্ধ আছে।',
                'banglish' => $cod ? 'Ji, cash on delivery ache. Product hate peye taka diben.' : 'Ekhon cash on delivery bondho ache.',
                default => $cod ? 'Yes, cash on delivery is available. You pay when the parcel arrives.' : 'Cash on delivery is not available right now.',
            },
        ];
    }
}
