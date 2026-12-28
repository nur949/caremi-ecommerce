<?php

use App\Support\Sms;

/*
| Site settings, grouped into admin tabs. Field types match config/admin.php.
*/

return [

    'general' => [
        'title' => 'General', 'icon' => 'settings',
        'fields' => [
            'site_name' => ['type' => 'text', 'label' => 'Store name'],
            'site_tagline' => ['type' => 'text', 'label' => 'Tagline'],
            'logo' => ['type' => 'image', 'label' => 'Logo', 'help' => 'Main logo. Also used as the browser favicon.'],
            'logo_alt' => ['type' => 'image', 'label' => 'Second logo (Bangla)', 'help' => 'Optional. Shown in turn with the main logo everywhere: header, footer, loader, admin panel.'],
            'favicon' => ['type' => 'image', 'label' => 'Favicon', 'help' => 'Optional square icon. Falls back to the logo.'],
            'hotline' => ['type' => 'text', 'label' => 'Order hotline', 'help' => 'Shown in the header, for example 09678-123456.'],
            'hotline_hours' => ['type' => 'text', 'label' => 'Hotline hours', 'help' => 'For example 9 AM to 11 PM, every day.'],
            'page_hero_image' => ['type' => 'image', 'label' => 'Default page header image', 'help' => 'Photo behind page titles (contact, FAQ and so on).'],
            'auth_image' => ['type' => 'image', 'label' => 'Sign in page image', 'help' => 'Large image beside the sign in and sign up card.'],
        ],
    ],

    'store' => [
        'title' => 'Store and checkout', 'icon' => 'bag',
        'fields' => [
            'currency_symbol' => ['type' => 'text', 'label' => 'Currency symbol', 'default' => 'Tk', 'help' => 'For example Tk or BDT.'],
            'shipping_inside_dhaka' => ['type' => 'number', 'label' => 'Delivery charge inside Dhaka', 'default' => 70],
            'shipping_outside_dhaka' => ['type' => 'number', 'label' => 'Delivery charge outside Dhaka', 'default' => 130],
            'free_shipping_min' => ['type' => 'number', 'label' => 'Free delivery from order value', 'default' => 0, 'help' => '0 turns free delivery off.'],
            'delivery_time' => ['type' => 'text', 'label' => 'Delivery time text', 'help' => 'For example: Inside Dhaka 24 to 72 hours, outside Dhaka 2 to 4 days.'],
            'low_stock_threshold' => ['type' => 'number', 'label' => 'Low stock warning at', 'default' => 5],
            'order_email' => ['type' => 'email', 'label' => 'New order notification email', 'help' => 'Every new order and message is emailed here.'],
            'checkout_note' => ['type' => 'textarea', 'label' => 'Note under the order button', 'rows' => 2],
        ],
    ],

    'payments' => [
        'title' => 'Payments', 'icon' => 'cash',
        'sections' => [
            'bkash' => ['label' => 'bKash (send money)', 'fields' => [
                'bkash_enabled' => ['type' => 'toggle', 'label' => 'Accept bKash payments', 'default' => false],
                'bkash_number' => ['type' => 'text', 'label' => 'bKash number', 'help' => 'Customers send money here, then enter the transaction ID at checkout.'],
                'bkash_type' => ['type' => 'select', 'label' => 'Account type', 'options' => ['Personal' => 'Personal (Send Money)', 'Merchant' => 'Merchant (Payment)', 'Agent' => 'Agent (Cash Out)'], 'default' => 'Personal'],
                'bkash_instructions' => ['type' => 'textarea', 'label' => 'Instructions', 'rows' => 3],
            ]],
            'nagad' => ['label' => 'Nagad (send money)', 'fields' => [
                'nagad_enabled' => ['type' => 'toggle', 'label' => 'Accept Nagad payments', 'default' => false],
                'nagad_number' => ['type' => 'text', 'label' => 'Nagad number'],
                'nagad_type' => ['type' => 'select', 'label' => 'Account type', 'options' => ['Personal' => 'Personal (Send Money)', 'Merchant' => 'Merchant (Payment)', 'Agent' => 'Agent (Cash Out)'], 'default' => 'Personal'],
                'nagad_instructions' => ['type' => 'textarea', 'label' => 'Instructions', 'rows' => 3],
            ]],
            'bank' => ['label' => 'Bank account', 'fields' => [
                'bank_show' => ['type' => 'toggle', 'label' => 'Show bank details on the wholesale page', 'default' => false],
                'bank_name' => ['type' => 'text', 'label' => 'Bank name'],
                'bank_account_name' => ['type' => 'text', 'label' => 'Account name'],
                'bank_account_number' => ['type' => 'text', 'label' => 'Account number'],
                'bank_branch' => ['type' => 'text', 'label' => 'Branch'],
                'bank_routing' => ['type' => 'text', 'label' => 'Routing number'],
            ]],
            'logos' => ['label' => 'Footer payment logos', 'fields' => [
                'pay_show_rocket' => ['type' => 'toggle', 'label' => 'Show Rocket logo', 'default' => false, 'help' => 'Only switch on logos for methods you actually accept.'],
                'pay_show_cards' => ['type' => 'toggle', 'label' => 'Show Visa and Mastercard logos', 'default' => false],
            ]],
        ],
    ],

    'courier' => [
        'title' => 'Courier', 'icon' => 'truck',
        'sections' => [
            'steadfast' => ['label' => 'Steadfast Courier', 'fields' => [
                'steadfast_api_key' => ['type' => 'text', 'label' => 'API key', 'help' => 'From the Steadfast merchant panel: Settings > API.'],
                'steadfast_secret_key' => ['type' => 'secret', 'label' => 'Secret key'],
            ]],
            'pathao' => ['label' => 'Pathao Courier', 'fields' => [
                'pathao_client_id' => ['type' => 'text', 'label' => 'Client ID', 'help' => 'From the Pathao merchant panel: Developers API.'],
                'pathao_client_secret' => ['type' => 'secret', 'label' => 'Client secret'],
                'pathao_username' => ['type' => 'email', 'label' => 'Merchant login email'],
                'pathao_password' => ['type' => 'secret', 'label' => 'Merchant login password'],
                'pathao_store_id' => ['type' => 'text', 'label' => 'Store ID', 'help' => 'The pickup store ID from your Pathao merchant panel.'],
                'pathao_sandbox' => ['type' => 'toggle', 'label' => 'Use the Pathao test (sandbox) server', 'default' => false],
                'pathao_default_city' => ['type' => 'number', 'label' => 'Default city ID (bulk booking)', 'help' => 'Used when you send many orders to Pathao at once from the order list. Dhaka is usually 1.'],
                'pathao_default_zone' => ['type' => 'number', 'label' => 'Default zone ID (bulk booking)'],
                'pathao_item_weight' => ['type' => 'number', 'label' => 'Default parcel weight (kg)', 'default' => 0.5],
            ]],
            'carrybee' => ['label' => 'Carrybee', 'fields' => [
                'carrybee_api_key' => ['type' => 'secret', 'label' => 'API key'],
                'carrybee_secret_key' => ['type' => 'secret', 'label' => 'Secret key', 'help' => 'Only if your Carrybee account has one.'],
                'carrybee_base_url' => ['type' => 'text', 'label' => 'API base URL', 'help' => 'Leave empty for https://api.carrybee.co'],
                'carrybee_city' => ['type' => 'text', 'label' => 'Default city', 'default' => 'Dhaka'],
                'carrybee_item_weight' => ['type' => 'number', 'label' => 'Default parcel weight (kg)', 'default' => 0.5],
            ]],
        ],
    ],

    'sms' => [
        'title' => 'SMS gateway', 'icon' => 'mail',
        'fields' => [
            'sms_provider' => ['type' => 'select', 'label' => 'Gateway', 'options' => Sms::PROVIDERS, 'default' => 'bulksmsbd'],
            'sms_api_key' => ['type' => 'secret', 'label' => 'API key', 'help' => 'BulkSMSBD: from your bulksmsbd.net panel.'],
            'sms_sender_id' => ['type' => 'text', 'label' => 'Sender ID', 'help' => 'The approved sender name or number, for example Skin Rosy.'],
            'sms_custom_url' => ['type' => 'secret', 'label' => 'Custom gateway URL', 'help' => 'Only for "Other gateway". A GET URL with {number} and {message}, for example https://api.example.com/send?key=XXXX&to={number}&text={message}'],
        ],
    ],

    'orders' => [
        'title' => 'Order protection', 'icon' => 'shield',
        'sections' => [
            'duplicate' => ['label' => 'Duplicate orders', 'fields' => [
                'duplicate_block_enabled' => ['type' => 'toggle', 'label' => 'Block repeat orders from the same phone', 'default' => false],
                'duplicate_window_minutes' => ['type' => 'number', 'label' => 'Time window (minutes)', 'default' => 60],
                'duplicate_block_message' => ['type' => 'textarea', 'label' => 'Message shown to the customer', 'rows' => 3, 'help' => 'Use {hotline} to insert your hotline number.'],
            ]],
            'fraud' => ['label' => 'Fraud check API', 'fields' => [
                'bdcourier_api_key' => ['type' => 'secret', 'label' => 'BD Courier API key', 'help' => 'From bdcourier.com. Powers the Fraud Check button on the order list.'],
            ]],
        ],
    ],

    'marketplace' => [
        'title' => 'Wholesale & vendors', 'icon' => 'store',
        'sections' => [
            'wholesale' => ['label' => 'Wholesale buyers', 'fields' => [
                'wholesale_enabled' => ['type' => 'toggle', 'label' => 'Sell at wholesale prices to approved business accounts', 'default' => false],
                'wholesale_require_license' => ['type' => 'toggle', 'label' => 'Trade licence is required to apply', 'default' => false],
                'wholesale_min_order' => ['type' => 'number', 'label' => 'Minimum wholesale order value (taka)', 'default' => 0, 'help' => '0 means no minimum.'],
                'wholesale_max_line_qty' => ['type' => 'number', 'label' => 'Most units of one product per wholesale order', 'default' => 500],
                'wholesale_coupons' => ['type' => 'toggle', 'label' => 'Coupons also work on wholesale prices', 'default' => false],
                'wholesale_intro' => ['type' => 'textarea', 'label' => 'Wholesale page text', 'rows' => 4, 'default' => 'Buying for a salon, pharmacy or shop? Open a wholesale account to see trade prices on every product that offers them. We check every application, usually within one working day.'],
            ]],
            'vendors' => ['label' => 'Vendors', 'fields' => [
                'vendors_enabled' => ['type' => 'toggle', 'label' => 'Let other sellers apply to sell on Skin Rosy', 'default' => false],
                'vendor_commission' => ['type' => 'number', 'label' => 'Default commission (%)', 'default' => 10, 'help' => 'Taken from each vendor product sold. A vendor can have its own rate.'],
                'vendor_min_payout' => ['type' => 'number', 'label' => 'Smallest payout a vendor can request (taka)', 'default' => 500],
                'vendor_auto_approve_products' => ['type' => 'toggle', 'label' => 'Publish vendor products without review', 'default' => false],
                'vendor_intro' => ['type' => 'textarea', 'label' => 'Sell on Skin Rosy page text', 'rows' => 4, 'default' => 'Sell authentic Korean skincare to shoppers across Bangladesh. You list and stock your products, we handle the shop, payment and delivery, and pay out your earnings after each order is delivered.'],
            ]],
        ],
    ],
    'ai' => [
        'title' => 'AI sales chat', 'icon' => 'sparkle',
        'sections' => [
            'assistant' => ['label' => 'Assistant', 'fields' => [
                'ai_enabled' => ['type' => 'toggle', 'label' => 'Show the AI beauty advisor on the website', 'default' => false, 'help' => 'Needs a Gemini or OpenAI API key below.'],
                'gemini_api_key' => ['type' => 'secret', 'encrypt' => true, 'label' => 'Gemini API key', 'help' => 'From aistudio.google.com. Stored encrypted and never shown again.'],
                'ai_provider' => ['type' => 'select', 'label' => 'AI provider', 'options' => ['gemini' => 'Google Gemini (free tier)', 'openai' => 'OpenAI (paid credits)'], 'default' => 'gemini'],
                'gemini_model' => ['type' => 'text', 'label' => 'Gemini models', 'default' => 'gemini-3.5-flash-lite, gemini-2.5-flash-lite', 'help' => 'Free-tier models, separated by commas. The next one is used when the first runs out of its free quota. Check the limits for your key in Google AI Studio.'],
                'ai_requests_per_minute' => ['type' => 'number', 'label' => 'Gemini requests per minute (per model)', 'default' => 10, 'help' => 'Keep it under the free per-minute limit so shoppers see a polite message instead of errors.'],
                'openai_api_key' => ['type' => 'secret', 'encrypt' => true, 'label' => 'OpenAI API key (optional, paid)', 'help' => 'From platform.openai.com. OpenAI API use needs paid credits; a ChatGPT subscription does not include it. Stored encrypted and never shown again.'],
                'openai_model' => ['type' => 'text', 'label' => 'OpenAI model', 'default' => 'gpt-4.1-mini', 'help' => 'For example gpt-4.1-mini (fast, low cost) or gpt-4.1.'],
                'ai_openai_fallback' => ['type' => 'toggle', 'label' => 'Use OpenAI when Gemini is out of free quota (costs money)', 'default' => false, 'help' => 'Off: shoppers are told the assistant reached its free limit and are given the hotline.'],
                'ai_bot_name' => ['type' => 'text', 'label' => 'Assistant name', 'default' => 'Skin Rosy beauty advisor'],
                'ai_greeting' => ['type' => 'textarea', 'label' => 'First message', 'rows' => 2],
                'ai_quick_replies' => ['type' => 'textarea', 'label' => 'Suggested questions', 'rows' => 4, 'help' => 'One per line, shown as tap-to-ask buttons.'],
                'ai_instructions' => ['type' => 'textarea', 'label' => 'Extra instructions for the assistant', 'rows' => 4, 'help' => 'For example current offers to mention. The assistant still cannot change prices or skip the confirm step.'],
            ]],
        ],
    ],

    'security' => [
        'title' => 'Security', 'icon' => 'shield-lock',
        'sections' => [
            'firewall' => ['label' => 'Firewall and auto block', 'fields' => [
                'security_firewall' => ['type' => 'toggle', 'label' => 'Firewall on (blocks injection, scanners and blocked visitors)', 'default' => true],
                'security_auto_block' => ['type' => 'toggle', 'label' => 'Auto block IP and device after attacks or fraud', 'default' => true],
                'security_strike_limit' => ['type' => 'number', 'label' => 'Strikes before a block', 'default' => 3, 'help' => 'Soft abuse (fake details, repeat orders, prompt attacks) blocks after this many strikes. Hard attacks block at once.'],
                'security_strike_window' => ['type' => 'number', 'label' => 'Strike window (minutes)', 'default' => 60],
                'ai_block_hours' => ['type' => 'number', 'label' => 'First block length (hours)', 'default' => 24, 'help' => 'Doubles for every repeat block, up to 30 days.'],
                'security_max_orders_per_day' => ['type' => 'number', 'label' => 'Most orders per IP or device in 24 hours', 'default' => 3],
                'security_allow_ips' => ['type' => 'textarea', 'label' => 'Never block these IPs', 'rows' => 2, 'help' => 'Office or staff IPs, separated by spaces or commas.'],
            ]],
        ],
    ],

    'promotions' => [
        'title' => 'Promotions', 'icon' => 'zap',
        'sections' => [
            'announce' => ['label' => 'Top bar', 'fields' => [
                'topbar_items' => ['type' => 'textarea', 'label' => 'Items', 'rows' => 5, 'help' => 'One per line, up to 5. Icons in order: delivery, authentic, payment, returns, support (the 5th links to the contact page). Leave empty to hide the bar.'],
            ]],
            'bulk' => ['label' => 'Buy more, save more', 'fields' => [
                'bulk_discount_enabled' => ['type' => 'toggle', 'label' => 'Enable quantity discount', 'default' => false],
                'bulk_discount_tiers' => ['type' => 'textarea', 'label' => 'Tiers', 'rows' => 3, 'help' => 'One per line as items:percent. Example: 5:3 then 10:5 means 3% off for 5 items, 5% off for 10 or more.'],
            ]],
            'product' => ['label' => 'Product page', 'fields' => [
                'reviews_auto_approve' => ['type' => 'toggle', 'label' => 'Publish customer reviews without approval', 'default' => false],
                'pdp_side_source' => ['type' => 'select', 'label' => 'Products beside the buy box', 'options' => ['brand' => 'Same brand first, then same category', 'category' => 'Same category first, then same brand', 'off' => 'Hide'], 'default' => 'brand'],
                'pdp_side_count' => ['type' => 'select', 'label' => 'How many', 'options' => ['2' => '2 products', '3' => '3 products'], 'default' => '3'],
                'pdp_side_title' => ['type' => 'text', 'label' => 'Heading', 'help' => 'Optional. Empty shows "More from {brand}" or "More in {category}".'],
            ]],
            'trust' => ['label' => 'Product page promises', 'fields' => [
                'pdp_trust_show' => ['type' => 'toggle', 'label' => 'Show the promise icons under the buy box', 'default' => true],
                'pdp_trust_1_icon' => ['type' => 'icon', 'label' => 'Point 1 icon', 'col' => 4],
                'pdp_trust_1_title' => ['type' => 'text', 'label' => 'Point 1 text', 'col' => 8],
                'pdp_trust_2_icon' => ['type' => 'icon', 'label' => 'Point 2 icon', 'col' => 4],
                'pdp_trust_2_title' => ['type' => 'text', 'label' => 'Point 2 text', 'col' => 8],
                'pdp_trust_3_icon' => ['type' => 'icon', 'label' => 'Point 3 icon', 'col' => 4],
                'pdp_trust_3_title' => ['type' => 'text', 'label' => 'Point 3 text', 'col' => 8],
                'pdp_trust_4_icon' => ['type' => 'icon', 'label' => 'Point 4 icon', 'col' => 4],
                'pdp_trust_4_title' => ['type' => 'text', 'label' => 'Point 4 text', 'col' => 8, 'help' => '{hotline} becomes your hotline number. Leave a point empty to hide it.'],
            ]],
        ],
    ],

    'home' => [
        'title' => 'Home page', 'icon' => 'home',
        'sections' => [
            'decor' => ['label' => 'Butterflies and petals', 'fields' => [
                'home_petals' => ['type' => 'toggle', 'label' => 'Show petals and leaves falling over the home page', 'default' => true],
                'home_butterflies' => ['type' => 'toggle', 'label' => 'Show butterflies flying over the home page', 'default' => true, 'help' => 'Hidden automatically for visitors who turn off animations on their device.'],
            ]],
            'features' => ['label' => 'Promise strip', 'fields' => [
                'home_features_show' => ['type' => 'toggle', 'label' => 'Show section', 'default' => false],
                'feature_1_title' => ['type' => 'text', 'label' => 'Item 1 title'],
                'feature_1_text' => ['type' => 'text', 'label' => 'Item 1 text'],
                'feature_2_title' => ['type' => 'text', 'label' => 'Item 2 title'],
                'feature_2_text' => ['type' => 'text', 'label' => 'Item 2 text'],
                'feature_3_title' => ['type' => 'text', 'label' => 'Item 3 title'],
                'feature_3_text' => ['type' => 'text', 'label' => 'Item 3 text'],
                'feature_4_title' => ['type' => 'text', 'label' => 'Item 4 title'],
                'feature_4_text' => ['type' => 'text', 'label' => 'Item 4 text'],
            ]],
            'sections' => ['label' => 'Sections', 'fields' => [
                'home_concerns_show' => ['type' => 'toggle', 'label' => 'Shop by concern', 'default' => true],
                'home_brands_show' => ['type' => 'toggle', 'label' => 'Search by brand', 'default' => true],
                'home_look_show' => ['type' => 'toggle', 'label' => 'Shop the look section', 'default' => true],
                'home_promo_show' => ['type' => 'toggle', 'label' => 'Sale banner', 'default' => true],
            ]],
            'copy' => ['label' => 'Headings and text', 'fields' => [
                'home_categories_title' => ['type' => 'text', 'label' => 'Categories heading'],
                'home_concerns_title' => ['type' => 'text', 'label' => 'Concerns heading'],
                'home_concerns_text' => ['type' => 'text', 'label' => 'Concerns text'],
                'home_best_title' => ['type' => 'text', 'label' => 'Bestsellers heading'],
                'home_brands_title' => ['type' => 'text', 'label' => 'Brands heading'],
                'home_brands_text' => ['type' => 'text', 'label' => 'Brands text'],
                'home_look_title' => ['type' => 'text', 'label' => 'Shop the look heading', 'default' => 'Shop the Look'],
                'home_new_title' => ['type' => 'text', 'label' => 'New arrivals heading'],
            ]],
            'promo' => ['label' => 'Sale banner', 'fields' => [
                'home_promo_title' => ['type' => 'text', 'label' => 'Title', 'help' => 'For example: Autumn Sale. Leave empty to hide the banner.'],
                'home_promo_kicker' => ['type' => 'text', 'label' => 'Small text above the offer', 'help' => 'For example: Up to'],
                'home_promo_value' => ['type' => 'text', 'label' => 'Offer', 'help' => 'For example: 30% OFF'],
                'home_promo_text' => ['type' => 'text', 'label' => 'Text'],
                'home_promo_button' => ['type' => 'text', 'label' => 'Button text'],
                'home_promo_url' => ['type' => 'text', 'label' => 'Button link', 'help' => 'For example /offers'],
                'home_promo_image' => ['type' => 'image', 'label' => 'Product image (right side)'],
            ]],
            'newsletter' => ['label' => 'Newsletter and footer', 'fields' => [
                'home_newsletter_show' => ['type' => 'toggle', 'label' => 'Show newsletter band', 'default' => true],
                'footer_about' => ['type' => 'textarea', 'label' => 'Footer about text', 'rows' => 2],
                'newsletter_title' => ['type' => 'text', 'label' => 'Heading'],
                'newsletter_text' => ['type' => 'text', 'label' => 'Text'],
            ]],
        ],
    ],

    'contact' => [
        'title' => 'Contact', 'icon' => 'phone',
        'fields' => [
            'phone' => ['type' => 'text', 'label' => 'Phone'],
            'email' => ['type' => 'email', 'label' => 'Email'],
            'whatsapp' => ['type' => 'text', 'label' => 'WhatsApp number', 'help' => 'Digits with country code, for example 8801712345678. Shows a floating WhatsApp button.'],
            'address' => ['type' => 'textarea', 'label' => 'Address', 'rows' => 2],
            'business_hours' => ['type' => 'text', 'label' => 'Business hours'],
            'map_embed' => ['type' => 'textarea', 'label' => 'Google Maps embed URL', 'rows' => 2, 'help' => 'Only the src link from the Google Maps embed code.'],
        ],
    ],

    'social' => [
        'title' => 'Social media', 'icon' => 'globe',
        'fields' => [
            'facebook' => ['type' => 'url', 'label' => 'Facebook'],
            'instagram' => ['type' => 'url', 'label' => 'Instagram'],
            'youtube' => ['type' => 'url', 'label' => 'YouTube'],
            'tiktok' => ['type' => 'url', 'label' => 'TikTok'],
        ],
    ],

    'seo' => [
        'title' => 'SEO and tracking', 'icon' => 'chart',
        'fields' => [
            'meta_title' => ['type' => 'text', 'label' => 'Default page title'],
            'meta_description' => ['type' => 'textarea', 'label' => 'Default description', 'rows' => 3],
            'og_image' => ['type' => 'image', 'label' => 'Social share image', 'help' => '1200 x 630 px.'],
            'google_site_verification' => ['type' => 'text', 'label' => 'Google Search Console verification code', 'help' => 'Only the content value of the HTML tag Search Console gives you.'],
            'bing_site_verification' => ['type' => 'text', 'label' => 'Bing Webmaster verification code'],
            'ga_id' => ['type' => 'text', 'label' => 'Google Analytics ID', 'help' => 'For example G-XXXXXXX.'],
            'fb_pixel_id' => ['type' => 'text', 'label' => 'Facebook Pixel ID'],
        ],
    ],
];
