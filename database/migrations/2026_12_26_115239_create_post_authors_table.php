<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every story was signed "By Royal Indian Stones" before authors existed.
     * The company becomes the first author, so no byline changes.
     */
    public function up(): void
    {
        Schema::create('post_authors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 160)->unique();
            $table->string('role', 120)->nullable();
            $table->text('bio')->nullable();
            $table->string('photo')->nullable();
            $table->string('photo_alt', 180)->nullable();
            $table->boolean('is_company')->default(false);
            $table->timestamps();
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('post_author_id')->nullable()->constrained('post_authors')->nullOnDelete();
        });

        Schema::table('post_drafts', function (Blueprint $table) {
            $table->foreignId('post_author_id')->nullable()->constrained('post_authors')->nullOnDelete();
        });

        $companyId = DB::table('post_authors')->insertGetId([
            'name' => 'Royal Indian Stones',
            'slug' => 'royal-indian-stones',
            'bio' => 'Royal Indian Stones is the natural stone brand of Royal Indian Exports, a registered Indian exporter, manufacturer and factory owner in Jodhpur.',
            'is_company' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('posts')->update(['post_author_id' => $companyId]);
        DB::table('post_drafts')->update(['post_author_id' => $companyId]);
    }

    public function down(): void
    {
        Schema::table('post_drafts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('post_author_id');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('post_author_id');
        });

        Schema::dropIfExists('post_authors');
    }
};
