<?php

use App\Support\StoryText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_categories', function (Blueprint $table) {
            $table->string('description', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
        });

        // The main topic stays on posts.post_category_id. This table holds the extra topics.
        Schema::create('post_category_post', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'post_category_id']);
            $table->index('post_category_id');
        });

        Schema::table('post_drafts', function (Blueprint $table) {
            $table->json('extra_category_ids')->nullable();
            $table->date('published_on')->nullable();
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->longText('search_text')->nullable();
        });

        DB::table('posts')->orderBy('id')->lazyById(50)->each(function (object $post): void {
            DB::table('posts')->where('id', $post->id)->update([
                'search_text' => StoryText::from($post->content_source, $post->body, json_decode((string) $post->body_document, true)),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('search_text');
        });

        Schema::table('post_drafts', function (Blueprint $table) {
            $table->dropColumn(['extra_category_ids', 'published_on']);
        });

        Schema::dropIfExists('post_category_post');

        Schema::table('post_categories', function (Blueprint $table) {
            $table->dropColumn(['description', 'is_active', 'position']);
        });
    }
};
