<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\EngageController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\Vendor as VendorPanel;
use App\Http\Controllers\WholesaleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix(config('app.admin_path'))->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');

    // Every route below needs admin access plus a permission for its section (see AdminMiddleware).
    Route::middleware(['auth', 'admin', 'admin.audit'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // Orders and call center
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/bulk-status', [Admin\OrderController::class, 'bulkStatus'])->name('orders.bulk-status');
        Route::post('orders/bulk-assign', [Admin\OrderController::class, 'bulkAssign'])->name('orders.bulk-assign');
        Route::post('orders/bulk-courier', [Admin\OrderController::class, 'bulkCourier'])->name('orders.bulk-courier')->middleware('throttle:10,1');
        Route::post('orders/bulk-block', [Admin\BlockController::class, 'bulkBlock'])->name('orders.bulk-block');
        Route::get('orders/fraud-check', [Admin\CourierController::class, 'fraudCheck'])->name('orders.fraud-check')->middleware('throttle:30,1');
        Route::get('courier/pathao-locations', [Admin\OrderController::class, 'pathaoLocations'])->name('courier.pathao-locations')->middleware('throttle:120,1');
        Route::post('orders/{order}/courier', [Admin\OrderController::class, 'sendCourier'])->name('orders.courier')->middleware('throttle:30,1');
        Route::post('orders/{order}/courier/refresh', [Admin\OrderController::class, 'refreshCourier'])->name('orders.courier.refresh')->middleware('throttle:30,1');
        Route::get('orders/{order}/comments', [Admin\OrderCommentController::class, 'index'])->name('orders.comments');
        Route::post('orders/{order}/comments', [Admin\OrderCommentController::class, 'store'])->name('orders.comments.store')->middleware('throttle:60,1');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('call-center', [Admin\CallCenterController::class, 'index'])->name('call-center.index');
        Route::post('call-center/assign', [Admin\CallCenterController::class, 'assign'])->name('call-center.assign');
        Route::post('call-center/unassign', [Admin\CallCenterController::class, 'unassign'])->name('call-center.unassign');
        Route::post('call-center/orders/{order}/assign', [Admin\CallCenterController::class, 'assignSingle'])->name('call-center.assign-single');

        Route::get('incomplete-orders', [Admin\IncompleteOrderController::class, 'index'])->name('incomplete.index');
        Route::post('incomplete-orders/bulk-destroy', [Admin\IncompleteOrderController::class, 'bulkDestroy'])->name('incomplete.bulk-destroy');
        Route::post('incomplete-orders/bulk-make-order', [Admin\IncompleteOrderController::class, 'bulkMakeOrder'])->name('incomplete.bulk-make-order');
        Route::post('incomplete-orders/{incomplete}/make-order', [Admin\IncompleteOrderController::class, 'makeOrder'])->name('incomplete.make-order');
        Route::delete('incomplete-orders/{incomplete}', [Admin\IncompleteOrderController::class, 'destroy'])->name('incomplete.destroy');

        // Landing pages
        Route::get('landing-pages', [Admin\LandingPageController::class, 'index'])->name('landing.index');
        Route::get('landing-pages/create', [Admin\LandingPageController::class, 'create'])->name('landing.create');
        Route::post('landing-pages', [Admin\LandingPageController::class, 'store'])->name('landing.store');
        Route::get('landing-pages/{landing}/edit', [Admin\LandingPageController::class, 'edit'])->name('landing.edit');
        Route::put('landing-pages/{landing}', [Admin\LandingPageController::class, 'update'])->name('landing.update');
        Route::post('landing-pages/{landing}/toggle', [Admin\LandingPageController::class, 'toggle'])->name('landing.toggle');
        Route::delete('landing-pages/{landing}', [Admin\LandingPageController::class, 'destroy'])->name('landing.destroy');
        Route::post('editor/upload', [Admin\EditorController::class, 'upload'])->name('editor.upload')->middleware('throttle:60,1');

        // Customers by product, reports
        Route::get('product-customers', [Admin\ProductCustomerController::class, 'index'])->name('product-customers.index');
        Route::get('product-customers/export', [Admin\ProductCustomerController::class, 'export'])->name('product-customers.export');
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports');
        Route::get('products', [Admin\ResourceController::class, 'index'])->defaults('resource', 'products')->name('products.index');
        Route::get('products/create', [Admin\ResourceController::class, 'create'])->defaults('resource', 'products')->name('products.create');
        Route::get('products-import', [Admin\ProductImportController::class, 'index'])->name('products.import');
        Route::post('products-import', [Admin\ProductImportController::class, 'store'])->name('products.import.store')->middleware('throttle:10,1');
        Route::post('products-import/{import}/run', [Admin\ProductImportController::class, 'run'])->name('products.import.run')->middleware('throttle:240,1');
        Route::get('products-import/template', [Admin\ProductImportController::class, 'template'])->name('products.import.template');

        // Settings, IP and device blocking
        // Marketing, SEO, content and team history
        Route::get('sms', [Admin\SmsController::class, 'index'])->name('sms.index');
        Route::post('sms/send', [Admin\SmsController::class, 'send'])->name('sms.send')->middleware('throttle:20,1');
        Route::post('sms/templates', [Admin\SmsController::class, 'saveTemplate'])->name('sms.templates.save');
        Route::delete('sms/templates/{template}', [Admin\SmsController::class, 'deleteTemplate'])->name('sms.templates.delete');
        Route::post('sms/automation', [Admin\SmsController::class, 'automation'])->name('sms.automation');
        Route::get('tracking', [Admin\TrackingController::class, 'index'])->name('tracking.index');
        Route::put('tracking', [Admin\TrackingController::class, 'update'])->name('tracking.update');
        Route::post('tracking/verify', [Admin\TrackingController::class, 'verify'])->name('tracking.verify')->middleware('throttle:10,1');
        Route::get('seo', [Admin\SeoController::class, 'index'])->name('seo.index');
        Route::get('seo/products/{product}', [Admin\SeoController::class, 'edit'])->name('seo.edit');
        Route::put('seo/products/{product}', [Admin\SeoController::class, 'update'])->name('seo.update');
        Route::get('couriers', [Admin\CourierSetupController::class, 'index'])->name('couriers.index');
        Route::put('couriers', [Admin\CourierSetupController::class, 'update'])->name('couriers.update');
        Route::get('customers/{customer}/history', [Admin\CustomerHistoryController::class, 'show'])->name('customers.history');
        Route::get('activity', [Admin\ActivityController::class, 'index'])->name('activity.index');
        Route::get('activity/export', [Admin\ActivityController::class, 'export'])->name('activity.export');
        Route::get('content', [Admin\ContentController::class, 'index'])->name('content.index');
        Route::get('appearance', [Admin\AppearanceController::class, 'edit'])->name('appearance.edit');
        Route::put('appearance', [Admin\AppearanceController::class, 'update'])->name('appearance.update');
        Route::post('appearance/reset', [Admin\AppearanceController::class, 'reset'])->name('appearance.reset');

        Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::get('ai-chats', [Admin\AiChatController::class, 'index'])->name('ai-chats.index');
        Route::get('ai-chats/{conversation}', [Admin\AiChatController::class, 'show'])->name('ai-chats.show');
        Route::get('security-log', [Admin\SecurityLogController::class, 'index'])->name('security-log.index');

        Route::get('wholesale', [Admin\WholesaleAccountController::class, 'index'])->name('wholesale.index');
        Route::get('wholesale/{customer}', [Admin\WholesaleAccountController::class, 'show'])->name('wholesale.show');
        Route::post('wholesale/{customer}/approve', [Admin\WholesaleAccountController::class, 'approve'])->name('wholesale.approve');
        Route::post('wholesale/{customer}/reject', [Admin\WholesaleAccountController::class, 'reject'])->name('wholesale.reject');
        Route::get('wholesale/{customer}/licence', [Admin\WholesaleAccountController::class, 'license'])->name('wholesale.license');

        Route::get('vendors', [Admin\VendorController::class, 'index'])->name('vendors.index');
        Route::get('vendors/{vendor}', [Admin\VendorController::class, 'show'])->name('vendors.show');
        Route::post('vendors/{vendor}/status', [Admin\VendorController::class, 'status'])->name('vendors.status');
        Route::post('vendors/{vendor}/commission', [Admin\VendorController::class, 'commission'])->name('vendors.commission');
        Route::post('vendors/{vendor}/adjust', [Admin\VendorController::class, 'adjust'])->name('vendors.adjust');
        Route::post('vendors/{vendor}/products/{product}/approve', [Admin\VendorController::class, 'approveProduct'])->name('vendors.products.approve');
        Route::get('vendors/{vendor}/licence', [Admin\VendorController::class, 'license'])->name('vendors.license');
        Route::get('vendor-payouts', [Admin\VendorPayoutController::class, 'index'])->name('vendor-payouts.index');
        Route::post('vendor-payouts/{payout}/pay', [Admin\VendorPayoutController::class, 'pay'])->name('vendor-payouts.pay');
        Route::post('vendor-payouts/{payout}/reject', [Admin\VendorPayoutController::class, 'reject'])->name('vendor-payouts.reject');
        Route::get('ip-block', [Admin\BlockController::class, 'index'])->name('blocks.index');
        Route::post('ip-block', [Admin\BlockController::class, 'store'])->name('blocks.store');
        Route::delete('ip-block/{block}', [Admin\BlockController::class, 'destroy'])->name('blocks.destroy');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('profile', [Admin\UserController::class, 'profile'])->name('profile');
        Route::put('profile', [Admin\UserController::class, 'updateProfile'])->name('profile.update');
        Route::put('profile/theme', [Admin\UserController::class, 'updateTheme'])->middleware('throttle:30,1')->name('profile.theme');

        // Staff users, roles and permissions
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::resource('roles', Admin\RoleController::class)->except('show');
        Route::get('permissions', [Admin\PermissionController::class, 'index'])->name('permissions.index');
        Route::post('permissions', [Admin\PermissionController::class, 'store'])->name('permissions.store');
        Route::put('permissions/{permission}', [Admin\PermissionController::class, 'update'])->name('permissions.update');
        Route::delete('permissions/{permission}', [Admin\PermissionController::class, 'destroy'])->name('permissions.destroy');

        Route::delete('product-images/{id}', [Admin\ResourceController::class, 'deleteImage'])->name('product-images.destroy');
        Route::post('looks/detect-pins', [Admin\LookController::class, 'detectPins'])->name('looks.detect-pins');

        Route::get('r/{resource}', [Admin\ResourceController::class, 'index'])->name('resource.index');
        Route::get('r/{resource}/create', [Admin\ResourceController::class, 'create'])->name('resource.create');
        Route::post('r/{resource}', [Admin\ResourceController::class, 'store'])->name('resource.store');
        Route::get('r/{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->name('resource.edit');
        Route::put('r/{resource}/{id}', [Admin\ResourceController::class, 'update'])->name('resource.update');
        Route::delete('r/{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->name('resource.destroy');
        Route::post('r/{resource}/{id}/toggle', [Admin\ResourceController::class, 'toggle'])->name('resource.toggle');
    });
});

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('shop', [ShopController::class, 'shop'])->name('shop');
Route::get('offers', [ShopController::class, 'offers'])->name('offers');
Route::get('collections/{slug}', [ShopController::class, 'shop'])->name('collection');
Route::get('brands', [DiscoverController::class, 'brands'])->name('brands');
Route::get('brands/{slug}', [ShopController::class, 'brand'])->name('brand');
Route::get('concerns', [DiscoverController::class, 'concerns'])->name('concerns');
Route::get('concerns/{slug}', [ShopController::class, 'concern'])->name('concern');
Route::get('ingredients', [DiscoverController::class, 'ingredients'])->name('ingredients');
Route::get('ingredients/{slug}', [ShopController::class, 'ingredient'])->name('ingredient');
Route::get('reels', [DiscoverController::class, 'reels'])->name('reels');
Route::post('reels/{reel}/play', [DiscoverController::class, 'reelPlay'])->name('reels.play')->middleware('throttle:60,1');
Route::get('reels/{reel}/quick', [DiscoverController::class, 'reelQuick'])->name('reels.quick')->middleware('throttle:120,1');
Route::get('journal', [DiscoverController::class, 'journal'])->name('journal');
Route::get('journal/{slug}', [DiscoverController::class, 'article'])->name('journal.show');
Route::get('routine-builder', [DiscoverController::class, 'routine'])->name('routine');
Route::get('product/{slug}', [ShopController::class, 'product'])->name('product');
Route::get('product/{slug}/related', [ShopController::class, 'related'])->name('product.related')->middleware('throttle:120,1');
Route::get('product/{slug}/quick', [ShopController::class, 'quick'])->name('product.quick');
Route::post('product/{slug}/review', [EngageController::class, 'review'])->name('product.review')->middleware('throttle:5,10');
Route::post('product/{slug}/notify', [EngageController::class, 'notify'])->name('product.notify')->middleware('throttle:10,1');
Route::get('products/tab/{key}', [ShopController::class, 'tab'])->name('products.tab')->where('key', '[a-z]+')->middleware('throttle:120,1');
Route::get('products/by-ids', [ShopController::class, 'byIds'])->name('products.ids')->middleware('throttle:60,1');
Route::get('wishlist', [ShopController::class, 'wishlist'])->name('wishlist');
Route::get('search/suggest', [ShopController::class, 'suggest'])->name('search.suggest')->middleware('throttle:90,1');
Route::get('stores', [EngageController::class, 'stores'])->name('stores');
Route::get('return-request', [EngageController::class, 'returnForm'])->name('returns');
Route::post('return-request', [EngageController::class, 'submitReturn'])->name('returns.submit')->middleware('throttle:5,1');

// AI sales chat. Placing the order is a separate, rate-limited step the shopper triggers with a button.
Route::get('chat/history', [ChatController::class, 'history'])->name('chat.history')->middleware('throttle:60,1');
Route::post('chat/message', [ChatController::class, 'message'])->name('chat.message')->middleware('throttle:chat');
Route::post('chat/confirm', [ChatController::class, 'confirm'])->name('chat.confirm')->middleware('throttle:chat-confirm');

Route::get('cart', [CartController::class, 'index'])->name('cart');
Route::get('cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('cart/add', [CartController::class, 'add'])->name('cart.add')->middleware('throttle:60,1');
Route::post('cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('cart/coupon', [CartController::class, 'coupon'])->name('cart.coupon')->middleware('throttle:15,1');

Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('checkout', [CheckoutController::class, 'place'])->name('checkout.place')->middleware(['block.guard', 'throttle:8,1']);
Route::post('checkout/capture', [CheckoutController::class, 'capture'])->name('checkout.capture')->middleware('throttle:40,1');

// Single product landing pages (built in admin > Landing Page)
Route::get('lp/{slug}', [LandingController::class, 'show'])->name('landing');
Route::post('lp/{slug}/order', [LandingController::class, 'order'])->name('landing.order')->middleware(['block.guard', 'throttle:8,1']);
Route::post('lp/{slug}/donate', [LandingController::class, 'donate'])->name('landing.donate')->middleware(['block.guard', 'throttle:8,1']);
Route::get('order/complete/{number}', [CheckoutController::class, 'complete'])->name('order.complete');
Route::get('track-order', [CheckoutController::class, 'track'])->name('track')->middleware('throttle:30,1');

Route::prefix('account')->name('account.')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('login', [AccountController::class, 'showLogin'])->name('login');
        Route::post('login', [AccountController::class, 'login'])->name('login.submit')->middleware('throttle:15,1');
        Route::get('register', [AccountController::class, 'showRegister'])->name('register');
        Route::post('register', [AccountController::class, 'register'])->name('register.submit')->middleware('throttle:6,1');
        Route::get('forgot-password', [AccountController::class, 'showForgot'])->name('forgot');
        Route::post('forgot-password', [AccountController::class, 'sendReset'])->name('forgot.submit')->middleware('throttle:5,1');
        Route::get('reset-password/{token}', [AccountController::class, 'showReset'])->name('reset');
        Route::post('reset-password', [AccountController::class, 'reset'])->name('reset.submit')->middleware('throttle:6,1');
    });
    Route::middleware('auth:customer')->group(function () {
        Route::post('logout', [AccountController::class, 'logout'])->name('logout');
        Route::get('orders/{number}', [AccountController::class, 'order'])->name('order');
        Route::put('profile', [AccountController::class, 'updateProfile'])->name('profile');
        Route::put('password', [AccountController::class, 'updatePassword'])->name('password');
    });
});
Route::get('account', [AccountController::class, 'dashboard'])->name('account')->middleware('auth:customer');

// Seller panel: its own guard, so a vendor session never reaches the admin panel or another shop.
Route::prefix('seller')->name('vendor.')->group(function () {
    Route::middleware('guest:vendor')->group(function () {
        Route::get('register', [VendorPanel\AuthController::class, 'showRegister'])->name('register');
        Route::post('register', [VendorPanel\AuthController::class, 'register'])->name('register.submit')->middleware('throttle:5,1');
        Route::get('login', [VendorPanel\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [VendorPanel\AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');
    });
    Route::middleware('auth:vendor')->group(function () {
        Route::post('logout', [VendorPanel\AuthController::class, 'logout'])->name('logout');
        Route::get('status', [VendorPanel\AuthController::class, 'status'])->name('status');
        Route::middleware('vendor.approved')->group(function () {
            Route::get('/', VendorPanel\DashboardController::class)->name('dashboard');
            Route::get('products', [VendorPanel\ProductController::class, 'index'])->name('products.index');
            Route::get('products/create', [VendorPanel\ProductController::class, 'create'])->name('products.create');
            Route::post('products', [VendorPanel\ProductController::class, 'store'])->name('products.store')->middleware('throttle:30,1');
            Route::get('products/{product}/edit', [VendorPanel\ProductController::class, 'edit'])->name('products.edit');
            Route::put('products/{product}', [VendorPanel\ProductController::class, 'update'])->name('products.update')->middleware('throttle:60,1');
            Route::get('orders', [VendorPanel\OrderController::class, 'index'])->name('orders.index');
            Route::patch('orders/{vendorOrder}', [VendorPanel\OrderController::class, 'update'])->name('orders.update');
            Route::get('earnings', [VendorPanel\EarningController::class, 'index'])->name('earnings');
            Route::post('earnings/payout', [VendorPanel\EarningController::class, 'requestPayout'])->name('payout')->middleware('throttle:5,1');
            Route::get('profile', [VendorPanel\ProfileController::class, 'edit'])->name('profile');
            Route::put('profile', [VendorPanel\ProfileController::class, 'update'])->name('profile.update');
            Route::put('profile/password', [VendorPanel\ProfileController::class, 'password'])->name('profile.password')->middleware('throttle:6,1');
        });
    });
});

// Wholesale: apply on /wholesale, approved accounts buy from their own dashboard.
Route::get('wholesale', [WholesaleController::class, 'show'])->name('wholesale');
Route::post('wholesale', [WholesaleController::class, 'apply'])->name('wholesale.apply')->middleware('throttle:5,1');
Route::middleware('auth:customer')->prefix('wholesale')->name('wholesale.')->group(function () {
    Route::get('dashboard', [WholesaleController::class, 'dashboard'])->name('dashboard');
    Route::post('cart', [WholesaleController::class, 'add'])->name('cart.add')->middleware('throttle:60,1');
    Route::patch('cart/{product}', [WholesaleController::class, 'update'])->whereNumber('product')->name('cart.update')->middleware('throttle:60,1');
    Route::get('checkout', [WholesaleController::class, 'checkout'])->name('checkout');
    Route::post('checkout', [WholesaleController::class, 'place'])->name('place')->middleware('throttle:10,1');
});

Route::get('contact', [PageController::class, 'contact'])->name('contact');
Route::post('contact', [PageController::class, 'submitContact'])->name('contact.submit')->middleware('throttle:6,1');
Route::post('newsletter', [PageController::class, 'subscribe'])->name('newsletter')->middleware('throttle:6,1');
Route::get('faq', [PageController::class, 'faq'])->name('faq');
Route::get('sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [PageController::class, 'robots'])->name('robots');

// CMS pages (our story, quality, policies). Keep last.
Route::get('{slug}', [PageController::class, 'page'])->where('slug', '[a-z0-9\-]+')->name('page');
