<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Home page sections get a layout (product row, tabbed row, image tiles, coupons, brand
 * offers), image tiles of their own, product flags for combos and buy-one-get-one, and
 * coupon text for the offer tickets.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_sections', function (Blueprint $t) {
            $t->string('layout', 20)->default('products')->after('subtitle');
            $t->string('tab_by', 12)->nullable()->after('layout');
            $t->string('tint', 12)->nullable()->after('tab_by');
        });

        Schema::create('home_tiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('home_section_id')->constrained()->cascadeOnDelete();
            $t->string('image')->nullable();
            $t->string('title', 120);
            $t->string('subtitle', 160)->nullable();
            $t->string('badge', 60)->nullable();
            $t->string('url')->nullable();
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['home_section_id', 'is_active', 'sort_order']);
        });

        Schema::table('products', function (Blueprint $t) {
            $t->boolean('is_bundle')->default(false)->after('is_new')->index();
            $t->boolean('is_bogo')->default(false)->after('is_bundle')->index();
        });

        Schema::table('coupons', function (Blueprint $t) {
            $t->string('title', 80)->nullable()->after('code');
            $t->string('description', 200)->nullable()->after('title');
            $t->boolean('show_on_home')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn(['title', 'description', 'show_on_home']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['is_bundle', 'is_bogo']));
        Schema::dropIfExists('home_tiles');
        Schema::table('home_sections', fn (Blueprint $t) => $t->dropColumn(['layout', 'tab_by', 'tint']));
    }
};
