<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            // Order event this template answers (order_placed, shipped, delivered, cancelled); null for manual templates.
            $t->string('event', 40)->nullable()->unique();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('sms_logs', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 20);
            $t->text('message');
            $t->string('type', 20)->default('manual');
            $t->string('status', 12);
            $t->unsignedTinyInteger('parts')->default(1);
            $t->string('response', 500)->nullable();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['created_at', 'status']);
        });

        Schema::create('admin_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('module', 40);
            $t->string('action', 80);
            $t->string('details', 255)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['created_at', 'user_id']);
            $t->index('module');
        });

        Schema::create('admin_logins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['created_at', 'user_id']);
        });

        Schema::table('products', function (Blueprint $t) {
            $t->string('focus_keyword', 120)->nullable()->after('meta_description');
            $t->json('seo_keywords')->nullable()->after('focus_keyword');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['focus_keyword', 'seo_keywords']);
        });
        Schema::dropIfExists('admin_logins');
        Schema::dropIfExists('admin_activities');
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('sms_templates');
    }
};
