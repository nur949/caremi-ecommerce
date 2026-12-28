<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Home page product rows built in the admin: a brand, a category, a concern, a flag or hand-picked products.
        Schema::create('home_sections', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('subtitle')->nullable();
            $t->string('source', 20)->default('brand');
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('concern_id')->nullable()->constrained()->nullOnDelete();
            $t->string('sort', 20)->default('featured');
            $t->unsignedSmallInteger('limit')->default(10);
            $t->string('position', 20)->default('after_best');
            $t->string('button_text')->nullable();
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        Schema::create('home_section_product', function (Blueprint $t) {
            $t->foreignId('home_section_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['home_section_id', 'product_id']);
        });

        // Product page promise icons start filled in; the views read them without defaults so an emptied point stays hidden.
        $now = now();
        $defaults = [
            'pdp_trust_1_icon' => 'shield-check', 'pdp_trust_1_title' => '100% Genuine Products',
            'pdp_trust_2_icon' => 'shield-lock', 'pdp_trust_2_title' => '100% Secure Payments',
            'pdp_trust_3_icon' => 'truck', 'pdp_trust_3_title' => 'Fast Delivery Across Bangladesh',
            'pdp_trust_4_icon' => 'headset', 'pdp_trust_4_title' => 'Help Center ({hotline})',
        ];
        DB::table('settings')->insertOrIgnore(collect($defaults)
            ->map(fn ($v, $k) => ['key' => $k, 'value' => $v, 'created_at' => $now, 'updated_at' => $now])->values()->all());
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::dropIfExists('home_section_product');
        Schema::dropIfExists('home_sections');
    }
};
