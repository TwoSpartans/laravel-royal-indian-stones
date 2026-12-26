<?php

namespace Tests\Feature;

use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostAuthor;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalTopicsAndAuthorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_without_permission_cannot_open_topics_or_authors(): void
    {
        $this->get(route('admin.post-categories.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.post-authors.index'))->assertRedirect(route('admin.login'));
        $visitor = User::factory()->create();
        $visitor->forceFill(['is_site_admin' => false])->save();

        $this->actingAs($visitor)->post(route('admin.post-categories.store'), ['name' => 'Marble'])->assertForbidden();
        $this->actingAs($visitor)->post(route('admin.post-authors.store'), ['name' => 'Asha Rao'])->assertForbidden();

        $this->assertDatabaseMissing('post_categories', ['name' => 'Marble']);
        $this->assertDatabaseMissing('post_authors', ['name' => 'Asha Rao']);
    }

    public function test_switching_a_topic_off_hides_it_and_keeps_its_stories(): void
    {
        $topic = PostCategory::query()->create(['name' => 'Marble', 'slug' => 'marble']);
        $this->story(['title' => 'Green marble', 'post_category_id' => $topic->id]);
        $this->get('/blog?category=marble')->assertOk();

        $this->actingAs(User::factory()->create())->put(route('admin.post-categories.update', $topic), [
            'name' => 'Marble',
            'description' => 'White and green stone.',
            'position' => 2,
            'is_active' => '0',
        ])->assertRedirect(route('admin.post-categories.index'));

        $this->assertDatabaseHas('post_categories', ['id' => $topic->id, 'description' => 'White and green stone.', 'is_active' => false]);
        $this->get('/blog?category=marble')->assertNotFound();
        $this->get('/blog')->assertOk()->assertSee('Green marble')->assertDontSee('category=marble', false);
    }

    public function test_deleting_an_author_signs_their_stories_with_the_company(): void
    {
        $author = PostAuthor::factory()->create();
        $story = $this->story(['post_author_id' => $author->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.post-authors.destroy', $author))
            ->assertRedirect(route('admin.post-authors.index'));

        $this->assertModelMissing($author);
        $this->assertTrue($story->refresh()->author->is_company);
    }

    public function test_the_company_author_cannot_be_deleted(): void
    {
        $company = PostAuthor::company();

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.post-authors.destroy', $company))
            ->assertSessionHas('error');

        $this->assertModelExists($company);
    }

    public function test_set_up_command_files_only_stories_without_a_topic_and_can_run_twice(): void
    {
        $own = PostCategory::query()->create(['name' => 'Own topic', 'slug' => 'own-topic']);
        $marble = $this->story(['slug' => 'blog-elegance-and-versatile-applications-of-green-marble-240131']);
        $kept = $this->story(['slug' => 'blog-indian-black-basalt-240122', 'post_category_id' => $own->id]);

        $this->artisan('journal:set-up-topics', ['--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseCount('post_categories', 1);

        $this->artisan('journal:set-up-topics')->assertSuccessful();
        $this->artisan('journal:set-up-topics')->assertSuccessful();

        $this->assertDatabaseCount('post_categories', 5);
        $this->assertSame('marble', $marble->refresh()->postCategory->slug);
        $this->assertSame($own->id, $kept->refresh()->post_category_id);
        $this->assertSame('marble', JournalSetting::current()->closerCategory->slug);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function story(array $overrides = []): Post
    {
        return Post::query()->create([
            'slug' => 'a-story',
            'title' => 'A story',
            'body' => '<p>Stone for a courtyard.</p>',
            'is_published' => true,
            'status' => 'published',
            'published_on' => '2024-05-01',
            ...$overrides,
        ]);
    }
}
