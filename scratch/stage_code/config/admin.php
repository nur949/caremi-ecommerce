<?php

use App\Models\Article;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ChatAnswer;
use App\Models\Concern;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Faq;
use App\Models\HomeSection;
use App\Models\HomeTile;
use App\Models\Ingredient;
use App\Models\Look;
use App\Models\Page;
use App\Models\Product;
use App\Models\Reel;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\Slider;
use App\Models\StockAlert;
use App\Models\StoreLocation;
use App\Models\Subscriber;
use App\Models\Testimonial;
use App\Models\Vendor;

/*
|--------------------------------------------------------------------------
| Admin panel resources
|--------------------------------------------------------------------------
| Every manageable content type is declared here. The generic
| Admin\ResourceController renders list, create and edit screens from these
| definitions.
|
| Field types: text, slug, textarea, richtext, image, file, number, toggle,
| select, belongs, icon, datetime, email, url, list, keyvalue, gallery, money
*/

$active = ['type' => 'toggle', 'label' => 'Active', 'default' => true];
$order = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.'];
$seo = [
    'meta_title' => ['type' => 'text', 'label' => 'SEO title', 'group' => 'SEO'],
    'meta_description' => ['type' => 'textarea', 'label' => 'SEO description', 'group' => 'SEO', 'rows' => 2],
];

return [

    'menu' => [
        'Catalogue' => ['products', 'categories', 'brands', 'concerns', 'ingredients', 'coupons'],
        'Customers' => ['customers', 'return-requests', 'reviews', 'stock-alerts', 'subscribers'],
        'Content' => ['home-sections', 'reels', 'looks', 'articles', 'sliders', 'banners', 'testimonials', 'pages', 'faqs', 'store-locations'],
    ],

    'resources' => [

        'products' => [
            'model' => Product::class,
            'title' => 'Products', 'singular' => 'Product', 'icon' => 'bag',
            'search' => ['name', 'sku', 'brand', 'short_description'],
            'filter' => 'category_id',
            'order' => ['sort_order', 'asc'],
            'view_url' => 'product',
            'row_link' => ['admin.seo.edit', 'On-Page SEO', 'search'],
            'export' => true,
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'category_id' => ['label' => 'Category', 'type' => 'relation', 'relation' => 'category', 'attribute' => 'name'],
                'price' => ['label' => 'Price', 'type' => 'money'],
                'sale_price' => ['label' => 'Offer', 'type' => 'money'],
                'stock' => ['label' => 'Stock', 'type' => 'stock'],
                'is_bestseller' => ['label' => 'Bestseller', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Product name', 'rules' => 'required|max:200'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'category_id' => ['type' => 'belongs', 'label' => 'Category', 'model' => Category::class, 'display' => 'name', 'scope' => ['parent_id', null], 'rules' => 'nullable|exists:categories,id', 'col' => 6],
                'subcategory_id' => ['type' => 'belongs', 'label' => 'Sub-category', 'model' => Category::class, 'display' => 'name', 'scope' => ['parent_id', '!null'], 'group_by' => 'parent', 'rules' => 'nullable|exists:categories,id', 'col' => 6, 'help' => 'Picking a sub-category also sets its main category.'],
                'brand_id' => ['type' => 'belongs', 'label' => 'Brand', 'model' => Brand::class, 'display' => 'name', 'rules' => 'nullable|exists:brands,id', 'col' => 4],
                'sku' => ['type' => 'text', 'label' => 'SKU / product code', 'col' => 4],
                'unit' => ['type' => 'text', 'label' => 'Size', 'col' => 4, 'help' => 'For example 150ml, 50g, 10 sheets.'],
                'price' => ['type' => 'money', 'label' => 'Regular price', 'rules' => 'required|numeric|min:0', 'col' => 4],
                'sale_price' => ['type' => 'money', 'label' => 'Offer price', 'rules' => 'nullable|numeric|min:0|lt:price', 'col' => 4, 'help' => 'Leave empty when not on offer.'],
                'stock' => ['type' => 'number', 'label' => 'Stock quantity', 'default' => 0, 'rules' => 'nullable|integer|min:0', 'col' => 4],
                'wholesale_price' => ['type' => 'money', 'label' => 'Wholesale price', 'rules' => 'nullable|numeric|min:0|lt:price|required_with:wholesale_min', 'col' => 6, 'help' => 'Shown only to approved wholesale accounts, in their dashboard.'],
                'wholesale_min' => ['type' => 'number', 'label' => 'Wholesale minimum quantity', 'rules' => 'nullable|integer|min:2|required_with:wholesale_price', 'col' => 6],
                'vendor_id' => ['type' => 'belongs', 'label' => 'Vendor', 'model' => Vendor::class, 'display' => 'shop_name', 'rules' => 'nullable|exists:vendors,id', 'col' => 6, 'help' => 'Empty for Skin Rosy stock.'],
                'is_approved' => ['type' => 'toggle', 'label' => 'Approved for the shop', 'default' => true, 'col' => 6, 'help' => 'Vendor products stay hidden until this is on.'],
                'texture' => ['type' => 'text', 'label' => 'Texture', 'col' => 6, 'help' => 'For example Watery, Gel cream, Rich cream.'],
                'origin' => ['type' => 'text', 'label' => 'Made in', 'col' => 6, 'default' => 'South Korea'],
                'variations' => ['type' => 'variations', 'label' => 'Multi Variations (with Unique SKU, Price & Stock)', 'help' => 'Add multiple variations (Size, Shade, Volume) with unique SKU, regular price, offer price, and inventory for each option.'],
                'colors' => ['type' => 'list', 'label' => 'Colours', 'rows' => 3, 'help' => 'Optional. One per line, with an optional swatch after a bar, for example: Black|#1d1d1f'],
                'short_description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 3, 'help' => 'Shown next to the price on the product page.'],
                'description' => ['type' => 'richtext', 'label' => 'Product overview'],
                'features' => ['type' => 'list', 'label' => 'Why you will love it', 'help' => 'One benefit per line. Only claims the brand can back up.'],
                'how_to_use' => ['type' => 'textarea', 'label' => 'How to use', 'rows' => 4, 'help' => 'One step per line.'],
                'key_ingredients' => ['type' => 'textarea', 'label' => 'Key ingredients', 'rows' => 4, 'help' => 'One per line as Name: what it does, for example Heartleaf extract 77%: calms redness.'],
                'full_ingredients' => ['type' => 'textarea', 'label' => 'Full ingredient list (INCI)', 'rows' => 4],
                'specifications' => ['type' => 'keyvalue', 'label' => 'Specifications', 'help' => 'Anything else worth listing: shelf life, PAO, certifications.'],
                'skin_types' => ['type' => 'checks', 'label' => 'Suits skin types', 'options' => Product::SKIN_TYPES, 'group' => 'Skin match'],
                'concerns' => ['type' => 'many', 'label' => 'Skin concerns', 'relation' => 'concerns', 'model' => Concern::class, 'display' => 'name', 'group' => 'Skin match'],
                'ingredients' => ['type' => 'many', 'label' => 'Ingredient pages', 'relation' => 'ingredients', 'model' => Ingredient::class, 'display' => 'name', 'group' => 'Skin match'],
                'image' => ['type' => 'image', 'label' => 'Main image', 'group' => 'Media', 'rules' => 'required_without:id', 'help' => 'Required. Square image, at least 1000 x 1000 px, light background.'],
                'hover_image' => ['type' => 'image', 'label' => 'Hover image', 'group' => 'Media', 'help' => 'Optional. Shown when the shopper hovers a product card.'],
                'gallery' => ['type' => 'gallery', 'label' => 'Gallery images', 'group' => 'Media'],
                'is_bestseller' => ['type' => 'toggle', 'label' => 'Bestseller (badge and home tab)', 'default' => false, 'group' => 'Status'],
                'is_hot' => ['type' => 'toggle', 'label' => 'Special offer (offers tab)', 'default' => false, 'group' => 'Status'],
                'is_featured' => ['type' => 'toggle', 'label' => 'Trending (home tab)', 'default' => false, 'group' => 'Status'],
                'is_new' => ['type' => 'toggle', 'label' => 'New arrival', 'default' => true, 'group' => 'Status'],
                'is_bundle' => ['type' => 'toggle', 'label' => 'Combo / bundle', 'default' => false, 'group' => 'Status', 'help' => 'Shows in home sections set to Combo products.'],
                'is_bogo' => ['type' => 'toggle', 'label' => 'Buy one get one', 'default' => false, 'group' => 'Status'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'categories' => [
            'model' => Category::class,
            'title' => 'Categories', 'singular' => 'Category', 'icon' => 'layers',
            'search' => ['name'],
            'filter' => 'parent_id',
            'order' => ['sort_order', 'asc'],
            'view_url' => 'collection',
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'parent_id' => ['label' => 'Parent', 'type' => 'relation', 'relation' => 'parent', 'attribute' => 'name'],
                'products_count' => ['label' => 'Products', 'type' => 'count', 'relation' => 'products'],
                'show_on_home' => ['label' => 'Home row', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Category name', 'rules' => 'required|max:120'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'parent_id' => ['type' => 'belongs', 'label' => 'Parent category', 'model' => Category::class, 'display' => 'name', 'scope' => ['parent_id', null], 'self' => true, 'rules' => 'nullable|exists:categories,id', 'help' => 'Leave empty for a main category. Pick one to make this a sub-category.'],
                'icon' => ['type' => 'icon', 'label' => 'Menu icon', 'help' => 'Shown in the category menu.'],
                'tagline' => ['type' => 'text', 'label' => 'Tagline', 'help' => 'Short line shown on the category banner.'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rows' => 4],
                'image' => ['type' => 'image', 'label' => 'Card image', 'group' => 'Media', 'help' => 'Square photo for the category tiles.'],
                'banner' => ['type' => 'image', 'label' => 'Banner image', 'group' => 'Media', 'help' => 'Optional wide image for the category page.'],
                'show_on_home' => ['type' => 'toggle', 'label' => 'Show a product row on the home page', 'default' => false, 'group' => 'Status'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'brands' => [
            'model' => Brand::class,
            'title' => 'Brands', 'singular' => 'Brand', 'icon' => 'award',
            'search' => ['name', 'country'],
            'order' => ['sort_order', 'asc'],
            'view_url' => 'brand',
            'columns' => [
                'logo' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'country' => ['label' => 'Country'],
                'products_count' => ['label' => 'Products', 'type' => 'count', 'relation' => 'products'],
                'is_featured' => ['label' => 'Home', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Brand name', 'rules' => 'required|max:120', 'col' => 6],
                'country' => ['type' => 'text', 'label' => 'Country', 'col' => 6, 'default' => 'South Korea'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'tagline' => ['type' => 'text', 'label' => 'Tagline', 'help' => 'One short line shown on the brand page.'],
                'description' => ['type' => 'textarea', 'label' => 'About the brand', 'rows' => 4],
                'logo' => ['type' => 'image', 'label' => 'Logo', 'group' => 'Media', 'help' => 'Transparent PNG, about 400 x 160 px. Without a logo the name is set in type.'],
                'banner' => ['type' => 'image', 'label' => 'Brand page banner', 'group' => 'Media', 'help' => 'Optional, 1600 x 500 px.'],
                'is_featured' => ['type' => 'toggle', 'label' => 'Show in the home brand strip', 'default' => true, 'group' => 'Status'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'concerns' => [
            'model' => Concern::class,
            'title' => 'Skin concerns', 'singular' => 'Skin concern', 'icon' => 'target',
            'search' => ['name'],
            'order' => ['sort_order', 'asc'],
            'view_url' => 'concern',
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'products_count' => ['label' => 'Products', 'type' => 'count', 'relation' => 'products'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Concern', 'rules' => 'required|max:120'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'icon' => ['type' => 'icon', 'label' => 'Icon'],
                'tagline' => ['type' => 'text', 'label' => 'Tagline'],
                'description' => ['type' => 'textarea', 'label' => 'Guide text', 'rows' => 5, 'help' => 'Plain advice shown on the concern page. General guidance only, not medical advice.'],
                'image' => ['type' => 'image', 'label' => 'Tile photo', 'group' => 'Media', 'help' => 'Square photo, 800 x 800 px.'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'ingredients' => [
            'model' => Ingredient::class,
            'title' => 'Ingredients', 'singular' => 'Ingredient', 'icon' => 'leaf',
            'search' => ['name'],
            'order' => ['sort_order', 'asc'],
            'view_url' => 'ingredient',
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'products_count' => ['label' => 'Products', 'type' => 'count', 'relation' => 'products'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Ingredient', 'rules' => 'required|max:120'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'name'],
                'tagline' => ['type' => 'text', 'label' => 'Tagline'],
                'description' => ['type' => 'textarea', 'label' => 'What it is', 'rows' => 4],
                'benefits' => ['type' => 'textarea', 'label' => 'What it does', 'rows' => 4, 'help' => 'One point per line. Keep claims responsible.'],
                'good_for' => ['type' => 'text', 'label' => 'Good for', 'help' => 'For example Sensitive and redness-prone skin.'],
                'image' => ['type' => 'image', 'label' => 'Photo', 'group' => 'Media', 'help' => 'Portrait photo, 600 x 800 px.'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ] + $seo,
        ],

        'reels' => [
            'model' => Reel::class,
            'title' => 'Beauty Reels', 'singular' => 'Reel', 'icon' => 'play',
            'search' => ['title', 'caption'],
            'filter_select' => ['tag', Reel::TAGS],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'poster' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'tag' => ['label' => 'Tag', 'type' => 'badge'],
                'product_id' => ['label' => 'Product', 'type' => 'relation', 'relation' => 'product', 'attribute' => 'name'],
                'views' => ['label' => 'Plays'],
                'is_active' => ['label' => 'Published', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:120', 'help' => 'Shown on the card, for example Calm, hydrate, refresh.'],
                'caption' => ['type' => 'text', 'label' => 'Caption', 'help' => 'One short line for screen readers and the full screen player.'],
                'tag' => ['type' => 'select', 'label' => 'Tag', 'options' => Reel::TAGS, 'default' => 'routine', 'col' => 6],
                'product_id' => ['type' => 'belongs', 'label' => 'Shop this product', 'model' => Product::class, 'display' => 'name', 'rules' => 'nullable|exists:products,id', 'col' => 6],
                'youtube_url' => ['type' => 'text', 'label' => 'YouTube Link (Shorts or Video)', 'col' => 6, 'help' => 'Optional. Paste a YouTube URL or Shorts link (e.g. https://www.youtube.com/shorts/xxx or https://youtu.be/xxx).'],
                'video' => ['type' => 'video', 'label' => 'Video File (MP4, vertical 9:16)', 'group' => 'Media', 'help' => 'Upload MP4 video, OR use YouTube link above.'],
                'poster' => ['type' => 'image', 'label' => 'Cover image', 'group' => 'Media', 'help' => 'Thumbnail cover image (auto-uses YouTube thumbnail if left empty for YouTube reels).'],
                'is_active' => ['type' => 'toggle', 'label' => 'Published', 'default' => true, 'group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'articles' => [
            'model' => Article::class,
            'title' => 'Beauty Journal', 'singular' => 'Article', 'icon' => 'book',
            'search' => ['title', 'excerpt'],
            'filter_select' => ['category', Article::CATEGORIES],
            'order' => ['published_at', 'desc'],
            'view_url' => 'journal.show',
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'category' => ['label' => 'Category', 'type' => 'badge'],
                'published_at' => ['label' => 'Published', 'type' => 'date'],
                'views' => ['label' => 'Views'],
                'is_active' => ['label' => 'Live', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:180'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'title'],
                'category' => ['type' => 'select', 'label' => 'Category', 'options' => Article::CATEGORIES, 'default' => 'routine', 'col' => 6],
                'author' => ['type' => 'text', 'label' => 'Written by', 'col' => 6, 'default' => 'Skin Rosy Team'],
                'excerpt' => ['type' => 'textarea', 'label' => 'Summary', 'rows' => 3, 'rules' => 'nullable|max:400'],
                'body' => ['type' => 'richtext', 'label' => 'Article'],
                'products' => ['type' => 'many', 'label' => 'Products mentioned', 'relation' => 'products', 'model' => Product::class, 'display' => 'name', 'help' => 'Shown as a shop row under the article.'],
                'image' => ['type' => 'image', 'label' => 'Cover photo', 'group' => 'Media', 'help' => '1200 x 800 px.'],
                'read_minutes' => ['type' => 'number', 'label' => 'Minutes to read', 'default' => 4, 'group' => 'Status', 'col' => 6],
                'published_at' => ['type' => 'datetime', 'label' => 'Publish date', 'group' => 'Status', 'col' => 6, 'help' => 'A future date schedules the article.'],
                'is_featured' => ['type' => 'toggle', 'label' => 'Feature at the top of the journal', 'default' => false, 'group' => 'Status'],
                'is_active' => ['type' => 'toggle', 'label' => 'Live', 'default' => true, 'group' => 'Status'],
            ] + $seo,
        ],

        'coupons' => [
            'model' => Coupon::class,
            'title' => 'Coupons', 'singular' => 'Coupon', 'icon' => 'tag',
            'search' => ['code'],
            'order' => ['id', 'desc'],
            'columns' => [
                'code' => ['label' => 'Code', 'type' => 'code'],
                'type' => ['label' => 'Type', 'type' => 'badge'],
                'value' => ['label' => 'Value'],
                'used_count' => ['label' => 'Used'],
                'expires_at' => ['label' => 'Expires', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Offer title on the home page', 'rules' => 'nullable|max:80', 'help' => 'For example: Free gift offer. Empty uses the discount, like 10% off.', 'group' => 'Home page ticket'],
                'description' => ['type' => 'text', 'label' => 'Offer line', 'rules' => 'nullable|max:200', 'help' => 'For example: A travel-size serum with orders over 2,000 taka.', 'group' => 'Home page ticket'],
                'show_on_home' => ['type' => 'toggle', 'label' => 'Show as a ticket on the home page', 'default' => false, 'group' => 'Home page ticket'],
                'code' => ['type' => 'code_upper', 'label' => 'Coupon code', 'rules' => 'required|max:40|alpha_dash', 'col' => 6, 'help' => 'Letters, numbers, dashes. Saved in capitals.'],
                'type' => ['type' => 'select', 'label' => 'Discount type', 'options' => ['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount'], 'default' => 'percent', 'col' => 6],
                'value' => ['type' => 'money', 'label' => 'Discount value', 'rules' => 'required|numeric|min:0', 'col' => 4],
                'min_order' => ['type' => 'money', 'label' => 'Minimum order', 'rules' => 'nullable|numeric|min:0', 'col' => 4],
                'max_discount' => ['type' => 'money', 'label' => 'Maximum discount', 'rules' => 'nullable|numeric|min:0', 'col' => 4, 'help' => 'Optional cap for percentage coupons.'],
                'usage_limit' => ['type' => 'number', 'label' => 'Usage limit', 'default' => null, 'col' => 6, 'help' => 'Leave 0 or empty for unlimited.'],
                'starts_at' => ['type' => 'datetime', 'label' => 'Starts', 'col' => 6, 'group' => 'Schedule'],
                'expires_at' => ['type' => 'datetime', 'label' => 'Expires', 'col' => 6, 'group' => 'Schedule'],
                'is_active' => $active + ['group' => 'Schedule'],
            ],
        ],

        'sliders' => [
            'model' => Slider::class,
            'title' => 'Hero slides', 'singular' => 'Slide', 'icon' => 'image',
            'search' => ['title'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Name'],
                'button_url' => ['label' => 'Link'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Banner image (desktop)', 'rules' => 'required_without:id', 'help' => 'Finished banner artwork with its own text, 1920 x 600 px. Shown as is; nothing is written over it.'],
                'mobile_image' => ['type' => 'image', 'label' => 'Banner image (phones)', 'help' => 'Optional, 780 x 640 px. Phones show this instead, so make the text large enough to read.'],
                'title' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'help' => 'For your reference and screen readers, for example Autumn Sale 30%.'],
                'button_url' => ['type' => 'text', 'label' => 'Link when tapped', 'help' => 'For example /offers or /collections/sunscreen'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'home-sections' => [
            'model' => HomeSection::class,
            'title' => 'Home product sections', 'singular' => 'Home section', 'icon' => 'grid',
            'search' => ['title'],
            'filter_select' => ['source', HomeSection::SOURCES],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'title' => ['label' => 'Heading'],
                'layout' => ['label' => 'Layout', 'type' => 'badge'],
                'source' => ['label' => 'Shows', 'type' => 'badge'],
                'brand_id' => ['label' => 'Brand', 'type' => 'relation', 'relation' => 'brand', 'attribute' => 'name'],
                'category_id' => ['label' => 'Category', 'type' => 'relation', 'relation' => 'category', 'attribute' => 'name'],
                'position' => ['label' => 'Where', 'type' => 'badge'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'required|max:120', 'help' => 'For example: Best of COSRX, or Sunscreens for summer.'],
                'subtitle' => ['type' => 'text', 'label' => 'Short line under the heading', 'rules' => 'nullable|max:200'],
                'layout' => ['type' => 'select', 'label' => 'Layout', 'options' => HomeSection::LAYOUTS, 'default' => 'products', 'rules' => 'required|in:'.implode(',', array_keys(HomeSection::LAYOUTS)), 'help' => 'Image card layouts take their pictures from Storefront > Home tiles.'],
                'tab_by' => ['type' => 'select', 'label' => 'Tabs by', 'options' => HomeSection::TAB_BY, 'default' => 'category', 'show_when' => ['layout', ['tabs']]],
                'tint' => ['type' => 'select', 'label' => 'Panel colour', 'options' => HomeSection::TINTS, 'default' => 'blush', 'show_when' => ['layout', ['circles', 'brands']]],
                'source' => ['type' => 'select', 'label' => 'Which products', 'options' => HomeSection::SOURCES, 'default' => 'brand', 'rules' => 'required|in:'.implode(',', array_keys(HomeSection::SOURCES)), 'help' => 'Used by the product layouts.'],
                'brand_id' => ['type' => 'belongs', 'label' => 'Brand', 'model' => Brand::class, 'display' => 'name', 'rules' => 'nullable|required_if:source,brand|exists:brands,id', 'show_when' => ['source', ['brand']]],
                'category_id' => ['type' => 'belongs', 'label' => 'Category', 'model' => Category::class, 'display' => 'name', 'rules' => 'nullable|required_if:source,category|exists:categories,id', 'show_when' => ['source', ['category']]],
                'concern_id' => ['type' => 'belongs', 'label' => 'Skin concern', 'model' => Concern::class, 'display' => 'name', 'rules' => 'nullable|required_if:source,concern|exists:concerns,id', 'show_when' => ['source', ['concern']]],
                'products' => ['type' => 'many', 'label' => 'Pick the products', 'relation' => 'products', 'model' => Product::class, 'display' => 'name', 'show_when' => ['source', ['products']], 'help' => 'Type in the box to find a product, then tick it.'],
                'sort' => ['type' => 'select', 'label' => 'Order of products', 'options' => HomeSection::SORTS, 'default' => 'featured', 'col' => 6],
                'limit' => ['type' => 'number', 'label' => 'How many products', 'default' => 10, 'rules' => 'nullable|integer|min:1|max:24', 'col' => 6, 'help' => '1 to 24.'],
                'button_text' => ['type' => 'text', 'label' => 'View all link text', 'help' => 'Optional. For example: View all COSRX. Empty shows "View All".'],
                'position' => ['type' => 'select', 'label' => 'Where on the home page', 'options' => HomeSection::POSITIONS, 'default' => 'after_best', 'group' => 'Status'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status', 'help' => 'When several sections share a place, lower numbers come first.'],
            ],
        ],

        'home-tiles' => [
            'model' => HomeTile::class,
            'title' => 'Home tiles', 'singular' => 'Home tile', 'icon' => 'grid',
            'search' => ['title', 'subtitle'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'home_section_id' => ['label' => 'Section', 'type' => 'relation', 'relation' => 'section', 'attribute' => 'title'],
                'badge' => ['label' => 'Badge'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'home_section_id' => ['type' => 'belongs', 'label' => 'Home section', 'model' => HomeSection::class, 'display' => 'title', 'rules' => 'required|exists:home_sections,id', 'help' => 'Pick a section whose layout uses image cards.'],
                'image' => ['type' => 'image', 'label' => 'Picture', 'help' => 'Square for Trending and round cards, 16:10 for wide cards. Brand cards can leave it empty: product photos are used.'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:120'],
                'subtitle' => ['type' => 'text', 'label' => 'Line under the title', 'rules' => 'nullable|max:160'],
                'badge' => ['type' => 'text', 'label' => 'Offer badge', 'rules' => 'nullable|max:60', 'help' => 'For example: Up to 30% off. Brand cards fill this in from live prices when empty.'],
                'url' => ['type' => 'text', 'label' => 'Link when tapped', 'rules' => 'nullable|max:255', 'help' => 'For example /collections/sunscreen'],
                'brand_id' => ['type' => 'belongs', 'label' => 'Brand', 'model' => Brand::class, 'display' => 'name', 'rules' => 'nullable|exists:brands,id', 'help' => 'For brand offer cards.'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'looks' => [
            'model' => Look::class,
            'title' => 'Shop the look', 'singular' => 'Look', 'icon' => 'image',
            'search' => ['title'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Name'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'required|max:120', 'help' => 'For example: Glass skin, morning routine.'],
                'subtitle' => ['type' => 'text', 'label' => 'Short line under the heading', 'rules' => 'nullable|max:200'],
                'image' => ['type' => 'image', 'label' => 'Look photo', 'rules' => 'required_without:id', 'help' => 'A square or portrait photo, at least 1000 px wide. The home page shows the first active look.'],
                'hotspots' => ['type' => 'hotspots', 'label' => 'Product pins', 'source' => 'image', 'help' => 'Pick a product, then click on the photo where it should sit. Drag a pin to move it. Save the photo first if it is new.'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'banners' => [
            'model' => Banner::class,
            'title' => 'Promo banners', 'singular' => 'Banner', 'icon' => 'tag',
            'search' => ['title'],
            'filter_select' => ['position', Banner::POSITIONS],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'position' => ['label' => 'Where', 'type' => 'badge'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'position' => ['type' => 'select', 'label' => 'Where it shows', 'options' => Banner::POSITIONS, 'default' => 'hero'],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'rules' => 'required_without:id', 'help' => 'Finished artwork with its own text. Beside the slider (only the first one shows, tall): 800 x 656 px. Mid page and shop: 1600 x 560 px.'],
                'title' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'help' => 'For your reference and screen readers.'],
                'url' => ['type' => 'text', 'label' => 'Link when tapped', 'help' => 'For example /collections/fish-meat'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'testimonials' => [
            'model' => Testimonial::class,
            'title' => 'Reviews', 'singular' => 'Review', 'icon' => 'star',
            'search' => ['name', 'quote'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'location' => ['label' => 'Location'],
                'rating' => ['label' => 'Rating'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:120', 'col' => 6],
                'location' => ['type' => 'text', 'label' => 'Location', 'col' => 6],
                'quote' => ['type' => 'textarea', 'label' => 'Review', 'rules' => 'required|max:1000', 'rows' => 4],
                'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => [5 => '5 stars', 4 => '4 stars', 3 => '3 stars'], 'default' => 5],
                'image' => ['type' => 'image', 'label' => 'Photo', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'pages' => [
            'model' => Page::class,
            'title' => 'Pages', 'singular' => 'Page', 'icon' => 'file-text',
            'search' => ['title', 'content'],
            'order' => ['title', 'asc'],
            'view_url' => 'page',
            'protect_delete' => 'is_system',
            'columns' => [
                'title' => ['label' => 'Title'],
                'slug' => ['label' => 'URL', 'type' => 'code'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:160'],
                'slug' => ['type' => 'slug', 'label' => 'URL slug', 'source' => 'title', 'lock' => 'is_system'],
                'subtitle' => ['type' => 'text', 'label' => 'Subtitle'],
                'content' => ['type' => 'richtext', 'label' => 'Content'],
                'image' => ['type' => 'image', 'label' => 'Header image', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
            ] + $seo,
        ],

        'chat-answers' => [
            'model' => ChatAnswer::class,
            'title' => 'Chat quick answers', 'singular' => 'quick answer', 'icon' => 'sparkle',
            'search' => ['question', 'answer'],
            'order' => ['hits', 'desc'],
            'columns' => [
                'question' => ['label' => 'Question'],
                'language' => ['label' => 'Language'],
                'source' => ['label' => 'Source'],
                'hits' => ['label' => 'Used'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'question' => ['type' => 'text', 'label' => 'Shopper question', 'rules' => 'required|max:240', 'help' => 'Spelling, punctuation and words like "please" or "apu" are ignored when matching.'],
                'language' => ['type' => 'select', 'label' => 'Language', 'options' => ChatAnswer::LANGUAGES, 'default' => 'en', 'col' => 6],
                'answer' => ['type' => 'textarea', 'label' => 'Answer', 'rules' => 'required|max:2000', 'rows' => 5, 'help' => 'Placeholders: {inside_fee} {outside_fee} {free_note} {delivery_time} {hotline} {whatsapp} {email} {hours} {payments} {cod} {track_url} {stores_url} {offers_url} {returns_url}. Product answers also use {products} for the live list.'],
                'is_active' => $active + ['group' => 'Status'],
            ],
        ],

        'faqs' => [
            'model' => Faq::class,
            'title' => 'FAQs', 'singular' => 'FAQ', 'icon' => 'headset',
            'search' => ['question', 'answer'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'question' => ['label' => 'Question'],
                'sort_order' => ['label' => 'Order'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'question' => ['type' => 'text', 'label' => 'Question', 'rules' => 'required|max:250'],
                'answer' => ['type' => 'textarea', 'label' => 'Answer', 'rules' => 'required', 'rows' => 5],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],

        'subscribers' => [
            'model' => Subscriber::class,
            'title' => 'Subscribers', 'singular' => 'Subscriber', 'icon' => 'mail',
            'search' => ['email'],
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'email' => ['label' => 'Email'],
                'created_at' => ['label' => 'Subscribed', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'required|email|max:160'],
                'is_active' => $active,
            ],
        ],

        'customers' => [
            'model' => Customer::class,
            'title' => 'Customer accounts', 'singular' => 'Customer', 'icon' => 'users',
            'row_link' => ['admin.customers.history', 'Customer history', 'activity'],
            'search' => ['name', 'phone', 'email'],
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Mobile'],
                'email' => ['label' => 'Email'],
                'orders_count' => ['label' => 'Orders', 'type' => 'count', 'relation' => 'orders'],
                'created_at' => ['label' => 'Joined', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Full name', 'rules' => 'required|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Mobile number', 'rules' => 'required|max:20', 'col' => 6, 'help' => 'Used to sign in.'],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:160'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rows' => 2],
                'city' => ['type' => 'text', 'label' => 'City / district', 'col' => 6],
                'area' => ['type' => 'select', 'label' => 'Delivery area', 'options' => ['' => 'Not set', 'inside' => 'Inside Dhaka', 'outside' => 'Outside Dhaka'], 'col' => 6],
                'is_active' => ['type' => 'toggle', 'label' => 'Can sign in', 'default' => true, 'group' => 'Status', 'help' => 'Turn off to block this account.'],
            ],
        ],

        'reviews' => [
            'model' => Review::class,
            'title' => 'Product reviews', 'singular' => 'Review', 'icon' => 'star',
            'search' => ['name', 'comment', 'phone'],
            'filter_select' => ['is_approved', ['0' => 'Waiting', '1' => 'Approved']],
            'order' => ['id', 'desc'],
            'columns' => [
                'name' => ['label' => 'Customer'],
                'product_id' => ['label' => 'Product', 'type' => 'relation', 'relation' => 'product', 'attribute' => 'name'],
                'rating' => ['label' => 'Stars'],
                'comment' => ['label' => 'Review'],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
                'is_approved' => ['label' => 'Approved', 'type' => 'toggle'],
            ],
            'fields' => [
                'product_id' => ['type' => 'belongs', 'label' => 'Product', 'model' => Product::class, 'display' => 'name', 'rules' => 'required|exists:products,id'],
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:80', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'col' => 6],
                'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => [5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'], 'default' => 5],
                'comment' => ['type' => 'textarea', 'label' => 'Review', 'rules' => 'required|max:1500', 'rows' => 5],
                'is_approved' => ['type' => 'toggle', 'label' => 'Approved (visible on the site)', 'default' => true, 'group' => 'Status'],
            ],
        ],

        'stock-alerts' => [
            'model' => StockAlert::class,
            'title' => 'Restock alerts', 'singular' => 'Restock alert', 'icon' => 'clock',
            'search' => ['contact'],
            'filter' => 'product_id',
            'order' => ['id', 'desc'],
            'export' => true,
            'columns' => [
                'contact' => ['label' => 'Phone or email'],
                'product_id' => ['label' => 'Product', 'type' => 'relation', 'relation' => 'product', 'attribute' => 'name'],
                'created_at' => ['label' => 'Requested', 'type' => 'date'],
                'is_notified' => ['label' => 'Notified', 'type' => 'toggle'],
            ],
            'fields' => [
                'product_id' => ['type' => 'belongs', 'label' => 'Product', 'model' => Product::class, 'display' => 'name', 'rules' => 'required|exists:products,id'],
                'contact' => ['type' => 'text', 'label' => 'Phone or email', 'rules' => 'required|max:120'],
                'is_notified' => ['type' => 'toggle', 'label' => 'Customer notified', 'default' => false],
            ],
        ],

        'return-requests' => [
            'model' => ReturnRequest::class,
            'title' => 'Returns and exchanges', 'singular' => 'Request', 'icon' => 'refresh',
            'search' => ['order_number', 'name', 'phone'],
            'filter_select' => ['status', ReturnRequest::STATUSES],
            'order' => ['id', 'desc'],
            'columns' => [
                'order_number' => ['label' => 'Order', 'type' => 'code'],
                'name' => ['label' => 'Customer'],
                'phone' => ['label' => 'Phone'],
                'type' => ['label' => 'Type', 'type' => 'badge'],
                'reason' => ['label' => 'Reason'],
                'status' => ['label' => 'Status', 'type' => 'badge'],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
            ],
            'fields' => [
                'order_number' => ['type' => 'text', 'label' => 'Order number', 'rules' => 'required|max:30', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'required|max:20', 'col' => 6],
                'name' => ['type' => 'text', 'label' => 'Customer name', 'rules' => 'required|max:120', 'col' => 6],
                'type' => ['type' => 'select', 'label' => 'Type', 'options' => ['exchange' => 'Exchange', 'return' => 'Return'], 'col' => 6],
                'reason' => ['type' => 'text', 'label' => 'Reason', 'rules' => 'required|max:200'],
                'details' => ['type' => 'textarea', 'label' => 'Customer details', 'rows' => 4],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => ReturnRequest::STATUSES, 'default' => 'new', 'group' => 'Handling'],
                'admin_note' => ['type' => 'textarea', 'label' => 'Private note', 'rows' => 4, 'group' => 'Handling'],
            ],
        ],

        'store-locations' => [
            'model' => StoreLocation::class,
            'title' => 'Store locations', 'singular' => 'Store', 'icon' => 'map-pin',
            'search' => ['name', 'address'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'image' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Phone'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Store name', 'rules' => 'required|max:120'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'required', 'rows' => 2],
                'hours' => ['type' => 'textarea', 'label' => 'Opening hours', 'rows' => 3, 'help' => 'One line per schedule, for example: Sat to Thu: 11 AM to 9 PM'],
                'off_day' => ['type' => 'text', 'label' => 'Weekly off day', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'col' => 6],
                'map_url' => ['type' => 'url', 'label' => 'Google Maps link', 'help' => 'Used for the Get directions button.'],
                'image' => ['type' => 'image', 'label' => 'Store photo', 'group' => 'Media'],
                'is_active' => $active + ['group' => 'Status'],
                'sort_order' => $order + ['group' => 'Status'],
            ],
        ],
    ],
];
