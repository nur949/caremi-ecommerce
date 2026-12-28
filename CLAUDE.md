# Skin Rosy storefront

Korean skincare (K-beauty) e-commerce for Bangladesh. Rebranded from CareMi to Skin Rosy.
Developer credit: "Developed by Nur (github.com/nur949)" across site, admin, login, seller panel and documentation.

## Run locally
- Laravel 13, PHP 8.3, MySQL db `caremi`, port 8180: `php artisan serve --port=8180`.
- Admin `/admin`: `admin@caremi.com.bd`, password from `SEED_ADMIN_PASSWORD` (config `app.seed_admin_password`).
- Seed: `php artisan migrate --seed` on an empty db. Seed data lives in `database/seeders/data/caremi.php`.
- Demo media: `php database/seeders/fetch-caremi-media.php` downloads Pexels photos and 6 portrait videos into `public/uploads/seed/{photos,reels}` (already present). Placeholders until the client sends real product photos and reels.
- Tests: `php artisan test` (sqlite in memory), `tests/Feature/KBeautyCatalogueTest.php`.

## Brand
- Palette (changed 2026-11-04, client asked for light pink and no "AI look"): blush pink surfaces (`--bg #FFFAFB`, `--sage #FBEAEF`, `--hero #F9DCE5`), deep rose `#B03A62` for buttons and links (white text passes AA; plain light pink would not), wine `#7A2342` top bar and footer, ink `#24181D`. Old forest green is kept as the "Fresh Green" preset in Appearance.
- Square corners everywhere on the storefront: `--r-*` tokens are 0 and every radius uses them (only spinners stay round), so Appearance > Corners can still bring curves back. No uppercase eyebrow/kicker labels (hidden in CSS). Chat launcher shows a monogram, not a sparkle icon.
- Admin theme: Light / Dark / Same as device toggle in the top bar, saved in localStorage and `users.admin_theme`, applied by an inline head script before paint. Admin primary colour follows Appearance > Primary Color (`AppearanceController::adminCss()`); `admin.css` neutrals use Tabler variables (`--tblr-bg-surface`, `--tblr-body-color`, `--tblr-border-color`) so both themes work. Charts read theme colours and redraw on change.
- Fonts: Fraunces (headings), Manrope (body), Hind Siliguri (Bangla fallback). Radii 4/6/10px, 1px borders.
- No logo file yet: `site/partials/logo.blade.php` typesets the wordmark until Settings > Branding has a logo. Favicon `public/favicon.svg`, `apple-touch-icon.png`.
- Public site is light only.

## Catalogue model
- `brands` (products.brand_id; products.brand mirrors the name for search), `concerns` and `ingredients` (pivot tables to products), `products.skin_types` JSON (keys in `Product::SKIN_TYPES`, "all" matches every skin filter), `how_to_use` (one step per line), `key_ingredients` ("Name: text" per line), `full_ingredients`, `texture`, `origin`, `is_bestseller`.
- Flags: is_bestseller = Bestsellers tab and badge, is_featured = Trending tab, is_hot = Special offers, is_new = New badge.
- `reels` (mp4 + poster + product, play count once per session), `articles` (Beauty Journal, products mentioned via `article_product`).
- Admin generic CRUD field types added: `many` (belongsToMany checkboxes, sync after save), `checks` (array of fixed options), `video` (mp4/webm upload). Nav menus are cached as `nav_menu`, cleared on every resource save.

## Storefront
- One stylesheet `public/assets/site/caremi.css` (mobile first, breakpoints 600/1024) and `ui.js` (Alpine CSP build). Old Shahi site.css/theme.css are gone.
- Every product list (shop, category, brand, concern, ingredient, offers) goes through `ShopController::listing()` with facet filters (category, brand, concern, ingredient, skin, price, stock, sale) and AJAX load more. Filtered URLs get `noindex, follow`.
- Pages: home, `/brands`, `/concerns`, `/ingredients`, `/reels`, `/journal`, `/routine-builder` (`DiscoverController`), product page with JSON-LD Product and BreadcrumbList.
- Wholesale feature and photo credits were removed. Order numbers start with `CM`.
- Reviews and ratings are real only: nothing is seeded (brief forbids fabricated reviews).

## Not done yet
- Real product photos, logo, contact details (hotline/email/bKash numbers in settings are placeholders), prices to confirm.
- Brief Phase 2: Skin Finder quiz, bundles, landing page builder, loyalty. Card gateway (SSLCommerz) not wired; checkout has COD, bKash, Nagad manual.
- Models inherited from Shahi still use `$guarded`; the new models use `$fillable`.
- Deployed on https://caremi.shohojkena.com (cPanel user `shohojkena`): app `~/caremi_app`, public folder `~/caremi_public`, MySQL `shohojkena_caremi`. Uses PHP 8.4 (ea-php84). Admin credentials: `admin@caremi.com.bd` or `admin@shohojkena.com` (password `CareMi@2026`).

## Wholesale and multi-vendor marketplace (2026-11-05, local only)
- Retail is the default everywhere: home, shop, product pages, the main cart and the AI chat always show retail prices, for every shopper and guests.
- Wholesale: shoppers apply at `/wholesale` (footer link "Become a wholesaler", only when `wholesale_enabled`). Admin approves in Wholesale Accounts; licences sit on the private `local` disk and are served only through the admin controller. Approved accounts buy from `/wholesale/dashboard` with a separate session cart (`App\Support\WholesaleCart`, same totals shape as `Cart`) and their own checkout; `PlaceOrder::run(..., wholesale: true)` marks `orders.is_wholesale`. A product is wholesale when `wholesale_price` and `wholesale_min` are set; sized products ship in their first size.
- Vendors: own guard `vendor` (`vendors` table), panel at `/vendor` (dashboard, products, orders, earnings, profile). Pending/suspended vendors only see `/vendor/status` (`vendor.approved` middleware). `Product::active()` hides unapproved products and products of non-approved vendors. New vendor products and edits to name, description, category or photo need admin review unless `vendor_auto_approve_products` is on.
- Money: `PlaceOrder` writes `vendor_id`, commission and `vendor_earning` on each order item and one `vendor_orders` row per vendor. Commission is per line at the vendor rate (default setting `vendor_commission`); order discounts and delivery stay with CareMi. `Order::changeStatus` credits `vendor_ledger` on delivered and reverses if a delivered order changes again (`App\Actions\SettleVendorEarnings`, idempotent). Payout requests are checked against the available balance under a row lock; admin marks them paid with a reference, which writes the ledger debit.
- Vendors see items, quantity and order status but not the shopper's phone or address: CareMi delivers.
- Tests: `tests/Feature/MarketplaceTest.php`.

## AI sales chat and security (2026-11-04, local only)
- Gemini through Laravel `Http` (no SDK): `app/Services/Ai/GeminiClient.php`, agent + system prompt `SalesAgent.php`, tools `SalesTools.php` (search, details, cart, coupon, prepare_order, track, store info). Key in Settings > AI sales chat (encrypted, `secret_setting()`), or `GEMINI_API_KEY` in .env. Widget shows only when `ai_enabled` is on and a key exists.
- The model never places orders: `prepare_order` stores a draft + hashed token on `chat_conversations`; the shopper's Confirm button posts the token to `chat/confirm`, which re-runs the risk checks and calls `App\Actions\PlaceOrder` (shared with checkout). Orders from chat have `channel = ai_chat`.
- `App\Http\Middleware\Firewall` (web group): blocked IP/device get 403 on the storefront (admin is never locked), SQLi/XSS/traversal/RCE/scanner payloads are refused. `SecurityGuard` logs `security_events` and auto blocks (hard attacks at once, soft abuse after N strikes); blocks expire and double on repeat (`blocked_entries.expires_at`, `hits`, `source`).
- `OrderRiskGuard` runs on checkout and chat: fake details, repeat order from the same phone, too many orders/phones per IP or device, refused-parcel history (COD off).
- Admin: AI Sales Chat (transcripts with tool calls), Security Log, IP Block (source + expiry), Settings tabs "AI sales chat" and "Security". Local DB allow-lists 127.0.0.1 so testing attacks does not lock the dev machine.
- Tests: `tests/Feature/AiSalesChatTest.php` (Gemini faked), `tests/Feature/FirewallTest.php`.
- Free first: the client wants no AI API cost. `gemini_model` is a comma list of free-tier models tried in order (default `gemini-3.5-flash-lite, gemini-2.5-flash-lite`; `gemini-3.5-flash` free tier is only 20 requests a day). A model that returns 429 is paused until its quota resets (daily: midnight Pacific), there are no 429 retries, and `ai_requests_per_minute` throttles each model. When every model is out, shoppers get a "free limit reached" reply with the hotline. `AiModel` picks the provider: OpenAI is paid and only used when `ai_provider = openai` or the admin switches on `ai_openai_fallback` (off by default). Thinking is set to minimal and history is the last 10 messages.
- Quick answers (`chat_answers`, `App\Services\Ai\QuickAnswers`): common questions are answered from the DB with no AI call, typo and word-order tolerant, in English, Banglish and Bangla. Placeholders like `{inside_fee}` fill from settings at reply time; `action = products` rows run a live catalogue search. `ChatAnswerSeeder` builds about 1,850 rows (`php artisan db:seed --class=ChatAnswerSeeder`, safe to rerun, never overwrites learned or admin rows). Short context-free first questions the AI answered without catalogue tools are saved as `learned`; learned rows are deleted when non-AI settings are saved. Admin: Chat Quick Answers.
