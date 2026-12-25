<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminArticleListTest extends TestCase
{
    use RefreshDatabase;

    public function test_articles_are_found_by_words_category_and_status(): void
    {
        $guides = PostCategory::query()->create(['name' => 'Guides', 'slug' => 'guides']);
        $this->article('Laying sandstone', 'published', $guides);
        $this->article('Sealing sandstone', 'draft', $guides);
        $this->article('Granite steps', 'draft');
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.posts.index', ['q' => 'sandstone', 'status' => 'draft']))
            ->assertOk()
            ->assertSee('Sealing sandstone')
            ->assertDontSee('Laying sandstone')
            ->assertDontSee('Granite steps')
            ->assertViewHas('statusCounts', ['' => 2, 'published' => 1, 'draft' => 1, 'scheduled' => 0, 'schedule_failed' => 0]);
        $this->get(route('admin.posts.index', ['category' => $guides->id]))
            ->assertOk()
            ->assertSee('Laying sandstone')
            ->assertSee('Sealing sandstone')
            ->assertDontSee('Granite steps');
    }

    public function test_the_list_shows_twenty_articles_on_a_page_and_ignores_an_unknown_order(): void
    {
        foreach (range(1, 21) as $number) {
            $this->article(sprintf('Article %02d', $number), 'published');
        }
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.posts.index', ['sort' => 'title']))->assertOk()->assertSee('Article 20')->assertDontSee('Article 21');
        $this->get(route('admin.posts.index', ['sort' => 'title', 'page' => 2]))->assertOk()->assertSee('Article 21')->assertDontSee('Article 20');
        $this->get(route('admin.posts.index', ['sort' => 'password']))->assertOk();
    }

    public function test_a_blog_category_is_edited_on_the_list_page(): void
    {
        $category = PostCategory::query()->create(['name' => 'Guides', 'slug' => 'guides']);
        PostCategory::query()->create(['name' => 'News', 'slug' => 'news']);
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.post-categories.index', ['edit' => $category->id]))
            ->assertOk()
            ->assertSee(route('admin.post-categories.update', $category), false);
        $this->put(route('admin.post-categories.update', $category), ['name' => 'Laying guides'])
            ->assertRedirect(route('admin.post-categories.index'));
        $this->put(route('admin.post-categories.update', $category), ['name' => 'News'])
            ->assertSessionHasErrors(['name' => 'A blog category with this name already exists.']);

        $this->assertSame('Laying guides', $category->refresh()->name);
        $this->assertSame('laying-guides', $category->slug);
    }

    private function article(string $title, string $status, ?PostCategory $category = null): Post
    {
        $post = new Post;
        $post->forceFill([
            'title' => $title,
            'slug' => str($title)->slug()->toString(),
            'summary' => 'A short note.',
            'body' => '<p>A short note.</p>',
            'published_on' => '2026-01-22',
            'status' => $status,
            'is_published' => $status === 'published',
            'post_category_id' => $category?->id,
        ])->save();

        return $post;
    }
}
