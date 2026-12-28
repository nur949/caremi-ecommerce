<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_answers', function (Blueprint $table) {
            $table->id();
            $table->string('question', 250);
            $table->string('normalized', 250)->unique();
            $table->string('language', 10)->default('en')->index();
            $table->text('answer');
            $table->string('action', 20)->nullable();
            $table->json('action_args')->nullable();
            $table->string('source', 10)->default('seed')->index();
            $table->unsignedInteger('hits')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_answers');
    }
};
