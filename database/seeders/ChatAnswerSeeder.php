<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ChatAnswer;
use App\Models\Concern;
use App\Services\Ai\QuickAnswers;
use Illuminate\Database\Seeder;

/**
 * Built-in quick answers for the AI sales chat, in English, Banglish and Bangla.
 * Safe to run again: it updates its own rows and never touches answers an admin added
 * or the chat learned. Run with: php artisan db:seed --class=ChatAnswerSeeder
 */
class ChatAnswerSeeder extends Seeder
{
    /** Normalized questions written in this run; the first phrasing wins on a clash. */
    protected array $seen = [];

    protected int $written = 0;

    public function run(): void
    {
        foreach ($this->storeIntents() as $intent) {
            foreach (['en', 'banglish', 'bn'] as $lang) {
                foreach ($intent[$lang] as $question) {
                    $this->put($question, $lang, $intent['answer'][$lang]);
                }
            }
        }

        $this->skinAndCategory();
        $this->categories();
        $this->concerns();

        $this->command?->info("Chat quick answers: {$this->written} built-in questions.");
    }

    protected function put(string $question, string $language, string $answer, ?array $productArgs = null): void
    {
        $normalized = QuickAnswers::normalize($question);
        if ($normalized === '' || isset($this->seen[$normalized])) {
            return;
        }
        $this->seen[$normalized] = true;

        $entry = ChatAnswer::where('normalized', $normalized)->first() ?? new ChatAnswer(['source' => 'seed']);
        if ($entry->exists && $entry->source !== 'seed') {
            return;
        }
        $entry->fill([
            'question' => $question, 'language' => $language, 'answer' => $answer,
            'action' => $productArgs ? 'products' : null, 'action_args' => $productArgs, 'source' => 'seed',
        ]);
        if (! $entry->exists) {
            $entry->is_active = true;
        }
        $entry->save();
        $this->written++;
    }

    /** "Toner for oily skin" style questions, answered with a live product search. */
    protected function skinAndCategory(): void
    {
        $skins = [
            'oily' => ['en' => 'oily', 'bn' => 'তৈলাক্ত'],
            'dry' => ['en' => 'dry', 'bn' => 'শুষ্ক'],
            'combination' => ['en' => 'combination', 'bn' => 'মিশ্র'],
            'sensitive' => ['en' => 'sensitive', 'bn' => 'সংবেদনশীল'],
            'acne-prone' => ['en' => 'acne prone', 'bn' => 'ব্রণপ্রবণ'],
        ];
        $categories = [
            'cleanser' => ['en' => ['cleanser', 'face wash'], 'bn' => ['ক্লিনজার', 'ফেসওয়াশ']],
            'toner' => ['en' => ['toner'], 'bn' => ['টোনার']],
            'serum-ampoule' => ['en' => ['serum', 'ampoule'], 'bn' => ['সিরাম']],
            'moisturizer' => ['en' => ['moisturizer', 'cream'], 'bn' => ['ময়েশ্চারাইজার', 'ক্রিম']],
            'sunscreen' => ['en' => ['sunscreen'], 'bn' => ['সানস্ক্রিন']],
            'sheet-mask' => ['en' => ['sheet mask', 'face mask'], 'bn' => ['শিট মাস্ক']],
        ];
        $phrases = [
            'en' => ['{cat} for {skin} skin', 'best {cat} for {skin} skin', 'which {cat} is good for {skin} skin', 'suggest a {cat} for {skin} skin',
                'i have {skin} skin need a {cat}', 'good {cat} for {skin} skin', 'recommend a {cat} for {skin} skin'],
            'banglish' => ['{skin} skin er jonno {cat}', '{skin} skin er jonno kon {cat} bhalo', '{skin} skin er jonno bhalo {cat} suggest koren',
                'amar skin {skin} {cat} lagbe', 'amar {skin} skin kon {cat} use korbo', '{skin} skin er {cat}', '{skin} skin er jonno ekta {cat} lagbe'],
            'bn' => ['{skin} ত্বকের জন্য {cat}', '{skin} ত্বকের জন্য কোন {cat} ভালো', 'আমার ত্বক {skin} {cat} লাগবে', '{skin} স্কিনের জন্য {cat}', '{skin} ত্বকের জন্য ভালো {cat} কোনটা'],
        ];
        $answers = [
            'en' => "Good {cat} picks for {skin} skin:\n{products}\nShall I add one to your cart?",
            'banglish' => "{skin} skin er jonno ei {cat} gulo bhalo:\n{products}\nKono ta cart e add kore dibo?",
            'bn' => "{skin} ত্বকের জন্য এই {cat} গুলো ভালো:\n{products}\nকোনটা কার্টে যোগ করে দেব?",
        ];

        foreach ($skins as $skinKey => $skin) {
            foreach ($categories as $slug => $terms) {
                foreach ($phrases as $lang => $templates) {
                    $skinWord = $lang === 'bn' ? $skin['bn'] : $skin['en'];
                    foreach ($terms[$lang === 'bn' ? 'bn' : 'en'] as $term) {
                        foreach ($templates as $template) {
                            $vars = ['{cat}' => $term, '{skin}' => $skinWord];
                            $this->put(strtr($template, $vars), $lang, strtr($answers[$lang], ['{cat}' => $term, '{skin}' => $lang === 'en' ? $skinWord : ucfirst($skinWord)]),
                                ['category' => $slug, 'skin_type' => $skinKey]);
                        }
                    }
                }
            }
        }
    }

    /** "Show me sunscreen" style questions for every category. */
    protected function categories(): void
    {
        $terms = [
            'cleanser' => ['en' => ['cleanser', 'face wash'], 'bn' => ['ক্লিনজার', 'ফেসওয়াশ']],
            'toner' => ['en' => ['toner'], 'bn' => ['টোনার']],
            'serum-ampoule' => ['en' => ['serum', 'ampoule'], 'bn' => ['সিরাম']],
            'moisturizer' => ['en' => ['moisturizer', 'cream'], 'bn' => ['ময়েশ্চারাইজার', 'ক্রিম']],
            'sunscreen' => ['en' => ['sunscreen'], 'bn' => ['সানস্ক্রিন']],
            'sheet-mask' => ['en' => ['sheet mask', 'face mask'], 'bn' => ['শিট মাস্ক']],
            'eye-lip-care' => ['en' => ['eye cream', 'lip balm'], 'bn' => ['আই ক্রিম', 'লিপ বাম']],
            'makeup' => ['en' => ['makeup'], 'bn' => ['মেকআপ']],
            'hair-care' => ['en' => ['hair care', 'shampoo'], 'bn' => ['হেয়ার কেয়ার', 'শ্যাম্পু']],
            'body-care' => ['en' => ['body lotion', 'body care'], 'bn' => ['বডি লোশন']],
        ];
        $phrases = [
            'en' => ['{cat}', 'show me {cat}', 'i need a {cat}', 'best {cat}', 'which {cat} is best', 'do you have {cat}', 'suggest a good {cat}'],
            'banglish' => ['{cat} lagbe', 'bhalo {cat} suggest koren', 'kon {cat} bhalo', '{cat} dekhan', 'ekta {cat} chai', '{cat} ache', 'best {cat} kon ta'],
            'bn' => ['{cat} লাগবে', 'ভালো {cat} কোনটা', '{cat} দেখান', '{cat} আছে', 'একটা {cat} চাই'],
        ];
        $answers = [
            'en' => "Popular {cat} picks:\n{products}\nTell me your skin type and I can narrow it down.",
            'banglish' => "Amader popular {cat}:\n{products}\nApnar skin type bolle aro thik ta suggest korte parbo.",
            'bn' => "আমাদের জনপ্রিয় {cat}:\n{products}\nআপনার ত্বকের ধরন বললে আরও সঠিকটা বলতে পারব।",
        ];
        $live = Category::pluck('slug')->all();

        foreach ($terms as $slug => $words) {
            if (! in_array($slug, $live, true)) {
                continue;
            }
            foreach ($phrases as $lang => $templates) {
                foreach ($words[$lang === 'bn' ? 'bn' : 'en'] as $term) {
                    foreach ($templates as $template) {
                        $this->put(strtr($template, ['{cat}' => $term]), $lang, strtr($answers[$lang], ['{cat}' => $term]), ['category' => $slug]);
                    }
                }
            }
        }
    }

    /** "What is good for acne" style questions for every skin concern. */
    protected function concerns(): void
    {
        $terms = [
            'acne-blemishes' => ['en' => ['acne', 'pimples', 'blemishes'], 'banglish' => ['acne', 'pimple', 'brono'], 'bn' => ['ব্রণ', 'পিম্পল']],
            'hydration' => ['en' => ['dry skin', 'dehydrated skin'], 'banglish' => ['dry skin', 'skin dry'], 'bn' => ['শুষ্ক ত্বক']],
            'dark-spots-dullness' => ['en' => ['dark spots', 'pigmentation', 'dull skin'], 'banglish' => ['dark spot', 'daag', 'pigmentation'], 'bn' => ['কালো দাগ', 'মেছতা']],
            'barrier-care' => ['en' => ['damaged skin barrier', 'skin barrier'], 'banglish' => ['skin barrier'], 'bn' => ['স্কিন ব্যারিয়ার']],
            'oily-pores' => ['en' => ['oily skin', 'open pores', 'large pores'], 'banglish' => ['oily skin', 'pores', 'open pores'], 'bn' => ['তৈলাক্ত ত্বক', 'লোমকূপ']],
            'sensitive' => ['en' => ['sensitive skin', 'redness'], 'banglish' => ['sensitive skin', 'redness'], 'bn' => ['সংবেদনশীল ত্বক']],
            'sun-protection' => ['en' => ['sun protection', 'sun tan'], 'banglish' => ['sun protection', 'tan'], 'bn' => ['রোদে পোড়া']],
        ];
        $phrases = [
            'en' => ['products for {c}', 'what is good for {c}', 'i have {c}', 'solution for {c}', 'how to get rid of {c}', 'best products for {c}', 'what should i use for {c}'],
            'banglish' => ['{c} er jonno ki use korbo', '{c} dur korar upay', 'amar {c} ache', '{c} er solution', '{c} er jonno product', '{c} er jonno ki bhalo', '{c} kombe kivabe'],
            'bn' => ['{c} এর জন্য কি ব্যবহার করব', '{c} দূর করার উপায়', 'আমার {c} আছে', '{c} এর জন্য ভালো প্রোডাক্ট', '{c} কমানোর উপায়'],
        ];
        $answers = [
            'en' => "These help with {c}:\n{products}\nWant me to add one to your cart? For painful or lasting skin problems, please see a dermatologist.",
            'banglish' => "{c} er jonno egulo bhalo kaj kore:\n{products}\nKono ta cart e add kore dibo? Betha ba onek din dhore problem thakle dermatologist dekhaben.",
            'bn' => "{c} এর জন্য এগুলো ভালো কাজ করে:\n{products}\nকোনটা কার্টে যোগ করে দেব? ব্যথা বা অনেক দিন ধরে সমস্যা থাকলে চর্মরোগ বিশেষজ্ঞ দেখাবেন।",
        ];
        $live = Concern::pluck('slug')->all();

        foreach ($terms as $slug => $words) {
            if (! in_array($slug, $live, true)) {
                continue;
            }
            foreach ($phrases as $lang => $templates) {
                foreach ($words[$lang] as $term) {
                    foreach ($templates as $template) {
                        $label = $lang === 'en' ? $term : ucfirst($term);
                        $this->put(strtr($template, ['{c}' => $term]), $lang, strtr($answers[$lang], ['{c}' => $label]), ['concern' => $slug]);
                    }
                }
            }
        }
    }

    protected function storeIntents(): array
    {
        return [
            [ // greeting
                'en' => ['hi', 'hello', 'hey', 'hello there', 'hi there', 'good morning', 'good evening', 'good afternoon', 'hey there', 'hello caremi', 'hi caremi'],
                'banglish' => ['assalamualaikum', 'assalamu alaikum', 'salam', 'slm', 'aslamualaikum', 'kemon achen', 'adab', 'salam kemon achen', 'hello kemon achen'],
                'bn' => ['হাই', 'হ্যালো', 'আসসালামু আলাইকুম', 'সালাম', 'কেমন আছেন', 'শুভ সকাল', 'আদাব'],
                'answer' => [
                    'en' => 'Hello! I am {bot_name}. Tell me your skin type or what you want to fix, and I will suggest the right products.',
                    'banglish' => 'Walaikum assalam! Ami {bot_name}. Apnar skin type ba ki problem seta bolun, ami thik product suggest kore dibo.',
                    'bn' => 'ওয়ালাইকুম আসসালাম! আমি {bot_name}। আপনার ত্বকের ধরন বা সমস্যার কথা বলুন, আমি সঠিক প্রোডাক্ট সাজেস্ট করে দেব।',
                ],
            ],
            [ // thanks
                'en' => ['thanks', 'thank you', 'thank you so much', 'thanks a lot', 'ok thanks', 'okay thank you', 'many thanks', 'great thanks'],
                'banglish' => ['dhonnobad', 'dhonnobaad', 'onek dhonnobad', 'ok dhonnobad', 'thik ache dhonnobad', 'accha dhonnobad'],
                'bn' => ['ধন্যবাদ', 'অনেক ধন্যবাদ', 'থ্যাংক ইউ', 'ঠিক আছে ধন্যবাদ'],
                'answer' => [
                    'en' => 'You are welcome! Message me any time you need help choosing or ordering.',
                    'banglish' => 'Apnake o dhonnobad! Product bachai ba order korte jokhon dorkar, message korben.',
                    'bn' => 'আপনাকেও ধন্যবাদ! প্রোডাক্ট বাছাই বা অর্ডার করতে যখন দরকার, মেসেজ করবেন।',
                ],
            ],
            [ // delivery fee
                'en' => ['delivery charge', 'what is the delivery charge', 'how much is delivery', 'delivery fee', 'shipping cost', 'shipping charge', 'how much is shipping',
                    'delivery cost inside dhaka', 'delivery charge outside dhaka', 'what is the shipping fee', 'delivery charge inside dhaka', 'how much is delivery outside dhaka'],
                'banglish' => ['delivery charge koto', 'delivery charge koto taka', 'delivery fee koto', 'shipping charge koto', 'dhakar moddhe delivery charge koto',
                    'dhakar baire delivery charge koto', 'delivery khoroch koto', 'delivery te koto lagbe', 'courier charge koto', 'delivery charge kemon', 'dhakar baire charge koto'],
                'bn' => ['ডেলিভারি চার্জ কত', 'ডেলিভারি চার্জ কত টাকা', 'ঢাকার ভিতরে ডেলিভারি চার্জ কত', 'ঢাকার বাইরে ডেলিভারি চার্জ কত', 'ডেলিভারি খরচ কত', 'শিপিং চার্জ কত', 'কুরিয়ার চার্জ কত'],
                'answer' => [
                    'en' => 'Delivery is {inside_fee} inside Dhaka and {outside_fee} outside Dhaka. {free_note}',
                    'banglish' => 'Dhakar moddhe delivery charge {inside_fee}, Dhakar baire {outside_fee}. {free_note}',
                    'bn' => 'ঢাকার ভিতরে ডেলিভারি চার্জ {inside_fee}, ঢাকার বাইরে {outside_fee}। {free_note}',
                ],
            ],
            [ // delivery time
                'en' => ['how long does delivery take', 'delivery time', 'when will i get my order', 'how many days for delivery', 'how fast is delivery',
                    'how long to deliver outside dhaka', 'delivery time outside dhaka', 'when will my parcel arrive', 'how many days to get the product'],
                'banglish' => ['delivery koto din lage', 'koto diner moddhe delivery', 'delivery pete koto din lagbe', 'product kobe pabo', 'order korle kobe pabo',
                    'dhakar baire koto din lage', 'delivery time koto', 'koto din lagbe', 'parcel kobe asbe'],
                'bn' => ['ডেলিভারি পেতে কত দিন লাগে', 'কত দিনে ডেলিভারি পাব', 'অর্ডার করলে কবে পাব', 'ঢাকার বাইরে কত দিন লাগে', 'পার্সেল কবে আসবে'],
                'answer' => [
                    'en' => 'Delivery time: {delivery_time}. Delivery fee is {inside_fee} inside Dhaka and {outside_fee} outside.',
                    'banglish' => 'Delivery time: {delivery_time}. Charge Dhakar moddhe {inside_fee}, baire {outside_fee}.',
                    'bn' => 'ডেলিভারি সময়: {delivery_time}। চার্জ ঢাকার ভিতরে {inside_fee}, বাইরে {outside_fee}।',
                ],
            ],
            [ // delivery area
                'en' => ['do you deliver outside dhaka', 'do you deliver all over bangladesh', 'can you deliver to chittagong', 'do you deliver to my district',
                    'home delivery available', 'do you ship nationwide', 'do you deliver to sylhet', 'is home delivery available'],
                'banglish' => ['dhakar baire delivery den', 'sara bangladesh e delivery den', 'chittagong e delivery hobe', 'home delivery ache', 'amar jelay delivery hobe',
                    'sylhet e delivery den', 'gram e delivery hobe', 'dhakar baire delivery hobe'],
                'bn' => ['ঢাকার বাইরে ডেলিভারি দেন', 'সারা বাংলাদেশে ডেলিভারি দেন', 'হোম ডেলিভারি আছে', 'চট্টগ্রামে ডেলিভারি হবে', 'ঢাকার বাইরে ডেলিভারি হবে'],
                'answer' => [
                    'en' => 'Yes, we deliver all over Bangladesh, right to your door. {inside_fee} inside Dhaka, {outside_fee} outside Dhaka. {delivery_time}.',
                    'banglish' => 'Ji, amra sara Bangladesh e home delivery dei. Dhakar moddhe {inside_fee}, baire {outside_fee}. {delivery_time}.',
                    'bn' => 'জি, আমরা সারা বাংলাদেশে হোম ডেলিভারি দিই। ঢাকার ভিতরে {inside_fee}, বাইরে {outside_fee}। {delivery_time}।',
                ],
            ],
            [ // cash on delivery
                'en' => ['cash on delivery available', 'do you have cash on delivery', 'can i pay on delivery', 'cod available', 'is cod available', 'can i pay after receiving', 'cash on delivery'],
                'banglish' => ['cash on delivery ache', 'cod ache', 'product hate peye taka dibo', 'hate peye payment kora jabe', 'delivery te taka dite parbo', 'cash on delivery hobe', 'cod hobe'],
                'bn' => ['ক্যাশ অন ডেলিভারি আছে', 'পণ্য হাতে পেয়ে টাকা দেওয়া যাবে', 'হাতে পেয়ে পেমেন্ট করা যাবে', 'ক্যাশ অন ডেলিভারি হবে'],
                'answer' => [
                    'en' => '{cod} Payment options: {payments}.',
                    'banglish' => '{cod} Payment option: {payments}.',
                    'bn' => '{cod} পেমেন্ট অপশন: {payments}।',
                ],
            ],
            [ // payment methods
                'en' => ['payment methods', 'how can i pay', 'do you accept bkash', 'can i pay with nagad', 'payment options', 'bkash payment available', 'do you take card', 'how to pay'],
                'banglish' => ['payment kivabe korbo', 'bkash e payment kora jabe', 'nagad ache', 'ki ki payment method ache', 'payment option ki ki', 'bkash ache', 'card e payment kora jabe'],
                'bn' => ['পেমেন্ট কিভাবে করব', 'বিকাশে পেমেন্ট করা যাবে', 'নগদে পেমেন্ট করা যাবে', 'কি কি পেমেন্ট মেথড আছে'],
                'answer' => [
                    'en' => 'You can pay with {payments}. You choose the method when you place the order.',
                    'banglish' => 'Apni {payments} diye payment korte parben. Order korar somoy method select korben.',
                    'bn' => 'আপনি {payments} দিয়ে পেমেন্ট করতে পারবেন। অর্ডার করার সময় মেথড বেছে নেবেন।',
                ],
            ],
            [ // authenticity
                'en' => ['are your products original', 'is it authentic', 'are products genuine', 'original product', 'are these fake', 'is this real korean product', 'are your products authentic'],
                'banglish' => ['product original', 'product ki original', 'eigula ki original', 'fake na to', 'authentic product', 'original korean product', 'asol product to', 'original to'],
                'bn' => ['প্রোডাক্ট কি অরিজিনাল', 'প্রোডাক্ট অরিজিনাল তো', 'এগুলো কি আসল', 'নকল না তো', 'আসল প্রোডাক্ট তো'],
                'answer' => [
                    'en' => 'Yes. Skin Rosy sells authentic Korean skincare only. You can read how we source it here: {authenticity_url}',
                    'banglish' => 'Ji, Skin Rosy te shudhu authentic Korean skincare pawa jay. Kivabe source kori dekhte paren: {authenticity_url}',
                    'bn' => 'জি, Skin Rosy তে শুধু অরিজিনাল কোরিয়ান স্কিনকেয়ার পাওয়া যায়। আমরা কিভাবে সংগ্রহ করি দেখুন: {authenticity_url}',
                ],
            ],
            [ // returns
                'en' => ['return policy', 'can i return a product', 'exchange policy', 'how to return', 'refund policy', 'wrong product received', 'damaged product', 'i got a damaged product'],
                'banglish' => ['return kora jabe', 'product return dite parbo', 'exchange kora jabe', 'refund pabo', 'vul product asle ki korbo', 'damage product asle', 'return policy ki'],
                'bn' => ['রিটার্ন করা যাবে', 'এক্সচেঞ্জ করা যাবে', 'রিফান্ড পাব', 'ভুল প্রোডাক্ট আসলে কি করব', 'রিটার্ন পলিসি কি'],
                'answer' => [
                    'en' => 'Our return and exchange rules are here: {returns_url}. For a wrong or damaged item, send a request at {return_form_url} or call {hotline}.',
                    'banglish' => 'Return ar exchange er niyom ekhane: {returns_url}. Vul ba damage product hole {return_form_url} e request din ba {hotline} e call korun.',
                    'bn' => 'রিটার্ন ও এক্সচেঞ্জের নিয়ম এখানে: {returns_url}। ভুল বা নষ্ট পণ্য হলে {return_form_url} এ অনুরোধ দিন বা {hotline} নম্বরে কল করুন।',
                ],
            ],
            [ // contact
                'en' => ['contact number', 'hotline', 'phone number', 'whatsapp number', 'how can i contact you', 'customer care number', 'i want to talk to a human', 'talk to agent', 'can i call you'],
                'banglish' => ['hotline number ki', 'phone number den', 'whatsapp number den', 'apnader number', 'kotha bolte chai', 'manush er sathe kotha bolbo', 'customer care number ki'],
                'bn' => ['হটলাইন নম্বর কত', 'ফোন নম্বর দিন', 'হোয়াটসঅ্যাপ নম্বর', 'আপনাদের নম্বর', 'কাস্টমার কেয়ার নম্বর'],
                'answer' => [
                    'en' => 'Call us on {hotline} or message us on WhatsApp {whatsapp}. Email: {email}. We are available {hours}.',
                    'banglish' => '{hotline} e call korun ba WhatsApp {whatsapp} e message din. Email: {email}. Amra available: {hours}.',
                    'bn' => '{hotline} নম্বরে কল করুন বা হোয়াটসঅ্যাপ {whatsapp} এ মেসেজ দিন। ইমেইল: {email}। আমাদের সময়: {hours}।',
                ],
            ],
            [ // store location
                'en' => ['where is your shop', 'store location', 'do you have a physical store', 'shop address', 'where are you located', 'can i visit your store', 'showroom address'],
                'banglish' => ['apnader shop kothay', 'dokan kothay', 'store kothay', 'address ki', 'showroom ache', 'shop e giye kinte parbo', 'apnader address'],
                'bn' => ['আপনাদের দোকান কোথায়', 'শপের ঠিকানা কি', 'শোরুম আছে', 'আপনাদের ঠিকানা'],
                'answer' => [
                    'en' => 'Our store locations are here: {stores_url}. We also deliver all over Bangladesh.',
                    'banglish' => 'Amader store er location ekhane: {stores_url}. Sara Bangladesh e home delivery o dei.',
                    'bn' => 'আমাদের স্টোরের ঠিকানা এখানে: {stores_url}। সারা বাংলাদেশে হোম ডেলিভারিও দিই।',
                ],
            ],
            [ // hours
                'en' => ['opening hours', 'what time do you open', 'are you open today', 'business hours', 'office time', 'when are you open'],
                'banglish' => ['koyta theke koyta khola', 'shop kokhon khola', 'aj khola', 'office time koto', 'kokhon khola thake'],
                'bn' => ['কয়টা থেকে কয়টা খোলা', 'দোকান কখন খোলা', 'আজ খোলা', 'অফিস টাইম কত'],
                'answer' => [
                    'en' => 'We are open {hours}. You can order online here any time.',
                    'banglish' => 'Amra khola thaki: {hours}. Online e jekono somoy order korte paren.',
                    'bn' => 'আমাদের সময়: {hours}। অনলাইনে যেকোনো সময় অর্ডার করতে পারেন।',
                ],
            ],
            [ // tracking
                'en' => ['track my order', 'where is my order', 'order status', 'my order not received', 'check my order', 'how to track order'],
                'banglish' => ['amar order kothay', 'order track korbo kivabe', 'order er khobor ki', 'order status janbo', 'parcel kothay', 'order ta kothay'],
                'bn' => ['আমার অর্ডার কোথায়', 'অর্ডার ট্র্যাক করব কিভাবে', 'অর্ডারের অবস্থা জানতে চাই', 'পার্সেল কোথায়'],
                'answer' => [
                    'en' => 'Send me your order number and the phone number you ordered with, and I will check it. You can also track it here: {track_url}',
                    'banglish' => 'Apnar order number ar je phone number diye order korechen seta din, ami check kore dichhi. Ekhaneo track korte paren: {track_url}',
                    'bn' => 'আপনার অর্ডার নম্বর আর যে ফোন নম্বর দিয়ে অর্ডার করেছেন সেটা দিন, আমি দেখে দিচ্ছি। এখানেও ট্র্যাক করতে পারেন: {track_url}',
                ],
            ],
            [ // how to order
                'en' => ['how to order', 'how can i place an order', 'how do i buy', 'can i order here', 'order process', 'how to buy'],
                'banglish' => ['order korbo kivabe', 'kivabe order korbo', 'order kora jabe ekhane', 'kinte chai kivabe', 'order process ki', 'ekhane order dewa jabe'],
                'bn' => ['অর্ডার করব কিভাবে', 'কিভাবে অর্ডার করব', 'এখানে অর্ডার করা যাবে', 'কিভাবে কিনব'],
                'answer' => [
                    'en' => 'You can order right here in the chat. Tell me the product, then your name, phone and full address. I will show a summary and you press Confirm order.',
                    'banglish' => 'Ekhane chat e order korte parben. Product er nam bolun, tarpor nam, phone ar full address din. Ami summary dekhabo, apni Confirm order chap diben.',
                    'bn' => 'এখানেই চ্যাটে অর্ডার করতে পারবেন। প্রোডাক্টের নাম বলুন, তারপর নাম, ফোন আর পুরো ঠিকানা দিন। আমি সারাংশ দেখাব, আপনি Confirm order চাপবেন।',
                ],
            ],
            [ // offers
                'en' => ['any discount', 'do you have offers', 'any coupon code', 'current offers', 'is there a sale', 'discount code', 'any offer today'],
                'banglish' => ['kono offer ache', 'discount ache', 'coupon code ache', 'offer ki ki', 'sale cholche', 'aj kono offer ache'],
                'bn' => ['কোনো অফার আছে', 'ডিসকাউন্ট আছে', 'কুপন কোড আছে', 'আজ কোনো অফার আছে'],
                'answer' => [
                    'en' => 'All products on sale are here: {offers_url}. {free_note} If you have a coupon code, type it here and I will apply it.',
                    'banglish' => 'Sob offer er product ekhane: {offers_url}. {free_note} Coupon code thakle ekhane likhun, ami apply kore dibo.',
                    'bn' => 'অফারের সব প্রোডাক্ট এখানে: {offers_url}। {free_note} কুপন কোড থাকলে এখানে লিখুন, আমি লাগিয়ে দেব।',
                ],
            ],
            [ // free delivery
                'en' => ['free delivery', 'is delivery free', 'free shipping available', 'do you have free delivery'],
                'banglish' => ['free delivery ache', 'delivery free hobe', 'free shipping ache', 'delivery ki free'],
                'bn' => ['ফ্রি ডেলিভারি আছে', 'ডেলিভারি কি ফ্রি'],
                'answer' => [
                    'en' => '{free_note} Otherwise delivery is {inside_fee} inside Dhaka and {outside_fee} outside Dhaka.',
                    'banglish' => '{free_note} Na hole Dhakar moddhe {inside_fee}, baire {outside_fee}.',
                    'bn' => '{free_note} না হলে ঢাকার ভিতরে {inside_fee}, বাইরে {outside_fee}।',
                ],
            ],
            [ // about the bot
                'en' => ['who are you', 'are you a bot', 'are you human', 'what can you do', 'are you a real person'],
                'banglish' => ['apni ke', 'tumi ke', 'apni ki bot', 'apni ki manush', 'apni ki korte paren'],
                'bn' => ['আপনি কে', 'আপনি কি বট', 'আপনি কি মানুষ'],
                'answer' => [
                    'en' => 'I am {bot_name}, the Skin Rosy AI shopping assistant. I can suggest products for your skin, answer delivery and payment questions, and take your order here. For a person, call {hotline}.',
                    'banglish' => 'Ami {bot_name}, Skin Rosy er AI shopping assistant. Skin er jonno product suggest, delivery ar payment er uttor, ar ekhane order nite pari. Manush er sathe kotha bolte {hotline} e call korun.',
                    'bn' => 'আমি {bot_name}, Skin Rosy এর AI শপিং সহকারী। ত্বকের জন্য প্রোডাক্ট সাজেস্ট, ডেলিভারি ও পেমেন্টের উত্তর, আর এখানেই অর্ডার নিতে পারি। মানুষের সাথে কথা বলতে {hotline} নম্বরে কল করুন।',
                ],
            ],
            [ // goodbye
                'en' => ['bye', 'goodbye', 'see you', 'ok bye', 'thats all'],
                'banglish' => ['allah hafez', 'accha bye', 'thik ache bye', 'pore kotha hobe'],
                'bn' => ['আল্লাহ হাফেজ', 'বিদায়', 'ঠিক আছে বাই'],
                'answer' => [
                    'en' => 'Thank you for visiting Skin Rosy. Come back any time!',
                    'banglish' => 'Allah hafez! Skin Rosy te asar jonno dhonnobad. Jekono somoy message korben.',
                    'bn' => 'আল্লাহ হাফেজ! Skin Rosy তে আসার জন্য ধন্যবাদ। যেকোনো সময় মেসেজ করবেন।',
                ],
            ],
            [ // expiry
                'en' => ['expiry date', 'are products fresh', 'what is the expiry date', 'is it old stock', 'do products have expiry date'],
                'banglish' => ['expiry date koto', 'product fresh to', 'meyad koto', 'purano stock na to', 'expiry date ache'],
                'bn' => ['মেয়াদ কতদিন', 'এক্সপায়ারি ডেট কত', 'প্রোডাক্ট ফ্রেশ তো', 'মেয়াদ আছে তো'],
                'answer' => [
                    'en' => 'Every product has its expiry date printed on the pack. If you want the date for a product before ordering, call {hotline} and we will check it for you.',
                    'banglish' => 'Protita product er pack e expiry date lekha thake. Order er age kono product er date jante chaile {hotline} e call korun, amra check kore dibo.',
                    'bn' => 'প্রতিটি প্রোডাক্টের প্যাকে মেয়াদের তারিখ লেখা থাকে। অর্ডারের আগে জানতে চাইলে {hotline} নম্বরে কল করুন, আমরা দেখে দেব।',
                ],
            ],
            [ // routine
                'en' => ['korean skincare routine', 'skincare routine steps', 'basic skincare routine', 'what is the right order of skincare', 'morning skincare routine', 'night skincare routine'],
                'banglish' => ['skincare routine ki', 'routine kivabe korbo', 'basic skincare routine', 'skincare er step ki ki', 'sokale ki ki use korbo', 'rate ki ki use korbo'],
                'bn' => ['স্কিনকেয়ার রুটিন কি', 'রুটিন কিভাবে করব', 'স্কিনকেয়ারের ধাপ কি কি'],
                'answer' => [
                    'en' => "A simple routine:\n- Morning: cleanser, toner, serum, moisturizer, sunscreen\n- Night: cleanser, toner, serum, moisturizer\nTell me your skin type and I will pick a product for each step.",
                    'banglish' => "Simple routine:\n- Sokale: cleanser, toner, serum, moisturizer, sunscreen\n- Rate: cleanser, toner, serum, moisturizer\nApnar skin type bolun, protita step er jonno product bacha kore dibo.",
                    'bn' => "সহজ রুটিন:\n- সকালে: ক্লিনজার, টোনার, সিরাম, ময়েশ্চারাইজার, সানস্ক্রিন\n- রাতে: ক্লিনজার, টোনার, সিরাম, ময়েশ্চারাইজার\nআপনার ত্বকের ধরন বলুন, প্রতিটি ধাপের জন্য প্রোডাক্ট বেছে দেব।",
                ],
            ],
        ];
    }
}
