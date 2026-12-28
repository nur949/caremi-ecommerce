<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('country', 60)->nullable();
            $t->string('tagline')->nullable();
            $t->text('description')->nullable();
            $t->string('logo')->nullable();
            $t->string('banner')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        // Skin concerns and ingredients share one shape: a browsable landing page linked to products.
        foreach (['concerns', 'ingredients'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->string('name');
                $t->string('slug')->unique();
                $t->string('icon', 40)->nullable();
                $t->string('tagline')->nullable();
                $t->text('description')->nullable();
                if ($table === 'ingredients') {
                    $t->text('benefits')->nullable();
                    $t->string('good_for')->nullable();
                }
                $t->string('image')->nullable();
                $t->integer('sort_order')->default(0);
                $t->boolean('is_active')->default(true);
                $t->string('meta_title')->nullable();
                $t->text('meta_description')->nullable();
                $t->timestamps();
            });
        }

        Schema::create('concern_product', function (Blueprint $t) {
            $t->foreignId('concern_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['concern_id', 'product_id']);
            $t->index('product_id');
        });

        Schema::create('ingredient_product', function (Blueprint $t) {
            $t->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['ingredient_id', 'product_id']);
            $t->index('product_id');
        });

        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('brand_id')->nullable()->after('subcategory_id')->constrained()->nullOnDelete();
            $t->json('skin_types')->nullable()->after('specifications');
            $t->text('how_to_use')->nullable()->after('description');
            $t->text('key_ingredients')->nullable()->after('how_to_use');
            $t->text('full_ingredients')->nullable()->after('key_ingredients');
            $t->string('texture', 80)->nullable()->after('unit');
            $t->string('origin', 60)->nullable()->after('texture');
            $t->boolean('is_bestseller')->default(false)->after('is_hot');
        });

        Schema::create('reels', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('caption')->nullable();
            $t->string('tag', 30)->default('routine');
            $t->string('video')->nullable();
            $t->string('poster')->nullable();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('views')->default(0);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('category', 40)->default('routine');
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->string('author', 80)->nullable();
            $t->unsignedTinyInteger('read_minutes')->default(4);
            $t->unsignedInteger('views')->default(0);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamp('published_at')->nullable();
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
            $t->index(['is_active', 'published_at']);
        });

        Schema::create('article_product', function (Blueprint $t) {
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['article_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_product');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('reels');
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('brand_id');
            $t->dropColumn(['skin_types', 'how_to_use', 'key_ingredients', 'full_ingredients', 'texture', 'origin', 'is_bestseller']);
        });
        Schema::dropIfExists('ingredient_product');
        Schema::dropIfExists('concern_product');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('concerns');
        Schema::dropIfExists('brands');
    }
};
