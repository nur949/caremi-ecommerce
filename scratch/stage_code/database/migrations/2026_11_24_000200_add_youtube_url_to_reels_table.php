<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reels') && ! Schema::hasColumn('reels', 'youtube_url')) {
            Schema::table('reels', function (Blueprint $table) {
                $table->string('youtube_url', 500)->nullable()->after('video');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reels') && Schema::hasColumn('reels', 'youtube_url')) {
            Schema::table('reels', function (Blueprint $table) {
                $table->dropColumn('youtube_url');
            });
        }
    }
};
