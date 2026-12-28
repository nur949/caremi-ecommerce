<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Settings
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'site_name')->update(['value' => 'Skin Rosy']);
            DB::table('settings')->where('key', 'meta_title')->update(['value' => 'Skin Rosy | Authentic Korean Skincare in Bangladesh']);
            DB::table('settings')->where('key', 'email')->update(['value' => 'hello@skinrosy.com']);
            DB::table('settings')->where('key', 'order_email')->update(['value' => 'orders@skinrosy.com']);

            if (DB::table('settings')->where('key', 'ai_bot_name')->exists()) {
                DB::table('settings')->where('key', 'ai_bot_name')->update(['value' => 'Skin Rosy beauty advisor']);
            }
            if (DB::table('settings')->where('key', 'home_reels_title')->exists()) {
                DB::table('settings')->where('key', 'home_reels_title')->update(['value' => 'Skin Rosy Beauty Reels']);
            }

            foreach (DB::table('settings')->get() as $s) {
                $val = $s->value;
                $newVal = str_ireplace(['caremibeauty.com', 'caremi beauty', 'caremi', 'shohojkena'], ['skinrosy.com', 'Skin Rosy', 'Skin Rosy', 'Skin Rosy'], $val);
                if ($newVal !== $val) {
                    DB::table('settings')->where('id', $s->id)->update(['value' => $newVal]);
                }
            }
        }

        // 2. Pages
        if (Schema::hasTable('pages')) {
            foreach (DB::table('pages')->get() as $p) {
                $title = str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $p->title);
                $metaTitle = $p->meta_title ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $p->meta_title) : null;
                $metaDesc = $p->meta_description ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $p->meta_description) : null;
                $content = str_ireplace(['caremibeauty.com', 'caremi beauty', 'caremi', 'shohojkena'], ['skinrosy.com', 'Skin Rosy', 'Skin Rosy', 'Skin Rosy'], $p->content);
                
                DB::table('pages')->where('id', $p->id)->update([
                    'slug' => $p->id == 8 ? 'why-skin-rosy' : $p->slug,
                    'title' => $title,
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDesc,
                    'content' => $content,
                ]);
            }
        }

        // 3. Articles
        if (Schema::hasTable('articles')) {
            foreach (DB::table('articles')->get() as $a) {
                $author = str_ireplace(['caremi', 'shohojkena team', 'shohojkena'], ['Skin Rosy Team', 'Skin Rosy Team', 'Skin Rosy'], $a->author);
                $title = str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $a->title);
                $excerpt = $a->excerpt ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $a->excerpt) : null;
                $body = str_ireplace(['caremibeauty.com', 'caremi beauty', 'caremi', 'shohojkena'], ['skinrosy.com', 'Skin Rosy', 'Skin Rosy', 'Skin Rosy'], $a->body);
                $metaTitle = $a->meta_title ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $a->meta_title) : null;
                $metaDesc = $a->meta_description ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $a->meta_description) : null;

                DB::table('articles')->where('id', $a->id)->update([
                    'author' => $author,
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => $body,
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDesc,
                ]);
            }
        }

        // 4. Products
        if (Schema::hasTable('products')) {
            foreach (DB::table('products')->get() as $p) {
                $short = $p->short_description ? str_ireplace(['caremibeauty.com', 'caremi beauty', 'caremi', 'shohojkena'], ['skinrosy.com', 'Skin Rosy', 'Skin Rosy', 'Skin Rosy'], $p->short_description) : null;
                $desc = $p->description ? str_ireplace(['caremibeauty.com', 'caremi beauty', 'caremi', 'shohojkena'], ['skinrosy.com', 'Skin Rosy', 'Skin Rosy', 'Skin Rosy'], $p->description) : null;
                $metaDesc = $p->meta_description ? str_ireplace(['caremibeauty.com', 'caremi beauty', 'caremi', 'shohojkena'], ['skinrosy.com', 'Skin Rosy', 'Skin Rosy', 'Skin Rosy'], $p->meta_description) : null;
                $slug = str_replace('-caremi-beauty', '-skin-rosy', $p->slug);

                if ($short !== $p->short_description || $desc !== $p->description || $metaDesc !== $p->meta_description || $slug !== $p->slug) {
                    DB::table('products')->where('id', $p->id)->update([
                        'short_description' => $short,
                        'description' => $desc,
                        'meta_description' => $metaDesc,
                        'slug' => $slug,
                    ]);
                }
            }
        }

        // 5. Users
        if (Schema::hasTable('users')) {
            DB::table('users')->where('id', 1)->update([
                'name' => 'Skin Rosy Admin',
                'email' => 'admin@skinrosy.com',
            ]);
            DB::table('users')->where('id', 2)->update([
                'email' => 'superadmin@skinrosy.com',
            ]);
            DB::table('users')->where('id', 3)->update([
                'email' => 'lead@skinrosy.com',
            ]);
        }

        // 6. Chat answers
        if (Schema::hasTable('chat_answers')) {
            foreach (DB::table('chat_answers')->get() as $ca) {
                $en = $ca->answer_en ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $ca->answer_en) : null;
                $bn = $ca->answer_bn ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $ca->answer_bn) : null;
                $banglish = $ca->answer_banglish ? str_ireplace(['caremi', 'shohojkena'], 'Skin Rosy', $ca->answer_banglish) : null;
                DB::table('chat_answers')->where('id', $ca->id)->update([
                    'answer_en' => $en,
                    'answer_bn' => $bn,
                    'answer_banglish' => $banglish,
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
