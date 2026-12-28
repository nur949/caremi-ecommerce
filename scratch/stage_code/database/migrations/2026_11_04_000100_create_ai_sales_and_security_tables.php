<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('ip', 45)->nullable();
            $t->string('device_id', 64)->nullable();
            $t->string('user_agent')->nullable();
            $t->string('status', 20)->default('open');
            $t->unsignedInteger('messages_count')->default(0);
            $t->unsignedTinyInteger('strikes')->default(0);
            $t->string('flag_reason')->nullable();
            // Order details the bot collected; the customer still has to press Confirm.
            $t->json('draft')->nullable();
            $t->string('draft_token', 64)->nullable();
            $t->timestamp('last_message_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'last_message_at']);
            $t->index('ip');
            $t->index('device_id');
        });

        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chat_conversation_id')->constrained()->cascadeOnDelete();
            $t->string('role', 10);
            $t->text('content')->nullable();
            $t->string('tool', 40)->nullable();
            $t->json('payload')->nullable();
            $t->boolean('flagged')->default(false);
            $t->timestamps();
            $t->index(['chat_conversation_id', 'id']);
        });

        Schema::create('security_events', function (Blueprint $t) {
            $t->id();
            $t->string('type', 30);
            $t->string('severity', 10)->default('medium');
            $t->string('ip', 45)->nullable();
            $t->string('device_id', 64)->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('path')->nullable();
            $t->text('detail')->nullable();
            $t->string('action', 20)->default('logged');
            $t->timestamps();
            $t->index(['ip', 'created_at']);
            $t->index(['device_id', 'created_at']);
            $t->index(['type', 'created_at']);
        });

        Schema::table('blocked_entries', function (Blueprint $t) {
            $t->string('source', 20)->default('manual')->after('reason');
            $t->timestamp('expires_at')->nullable()->after('source');
            $t->unsignedInteger('hits')->default(0)->after('expires_at');
            $t->index('expires_at');
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->string('channel', 20)->default('website')->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('channel'));
        Schema::table('blocked_entries', function (Blueprint $t) {
            $t->dropIndex(['expires_at']);
            $t->dropColumn(['source', 'expires_at', 'hits']);
        });
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
    }
};
