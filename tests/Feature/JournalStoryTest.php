<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostAuthor;
use App\Models\PostCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class JournalStoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_story_page_shows_topic_author_date_reading_time_and_body(): void
    {
        $author = PostAuthor::factory()->create(['name' => 'Asha Rao', 'slug' => 'asha-rao']);
        $topic = $this->topic('Marble');
        $this->story([
            'title' => 'Green marble floors',
            'slug' => 'green-marble-floors',
            'summary' => 'Where green marble works well.',
            'body' => '<p>'.trim(str_repeat('stone ', 500)).'</p>',
            'published_on' => '2024-05-03',
            'post_category_id' => $topic->id,
            'post_author_id' => $author->id,
        ]);

        $response = $this->get('/green-marble-floors')
            ->assertOk()
            ->assertSee('<h1>Green marble floors</h1>', false)
            ->assertSee('Where green marble works well.')
            ->assertSee('href="'.route('journal.author', 'asha-rao').'"', false)
            ->assertSee('href="'.$topic->url().'"', false)
            ->assertSee('3 May 2024')
            ->assertSee('3 min read');

        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    public function test_old_address_redirects_to_the_new_one_even_after_two_changes(): void
    {
        $story = $this->story(['slug' => 'first-address']);
        $story->update(['slug' => 'second-address']);
        $story->update(['slug' => 'third-address']);

        $this->get('/first-address')->assertMovedPermanently()->assertRedirect(url('/third-address'));
        $this->get('/second-address')->assertMovedPermanently()->assertRedirect(url('/third-address'));
        $this->get('/third-address')->assertOk();
    }

    public function test_a_story_that_goes_back_to_an_old_address_is_not_redirected_away_from_it(): void
    {
        $story = $this->story(['slug' => 'first-address']);
        $story->update(['slug' => 'second-address']);
        $story->update(['slug' => 'first-address']);

        $this->get('/first-address')->assertOk();
        $this->get('/second-address')->assertRedirect(url('/first-address'));
    }

    public function test_old_address_of_an_unpublished_story_returns_404(): void
    {
        $story = $this->story(['slug' => 'first-address']);
        $story->update(['slug' => 'second-address']);
        $story->update(['is_published' => false, 'status' => 'draft']);

        $this->get('/first-address')->assertNotFound();
        $this->get('/second-address')->assertNotFound();
    }

    public function test_keep_reading_prefers_the_topic_then_shared_tags_then_the_most_read(): void
    {
        $marble = $this->topic('Marble');
        $this->story(['title' => 'Same topic', 'post_category_id' => $marble->id]);
        $this->story(['title' => 'Same tag', 'tags' => ['jodhpur']]);
        $this->story(['title' => 'Most read', 'view_count' => 90]);
        $this->story(['title' => 'Less read', 'view_count' => 10]);
        $this->story(['title' => 'Newest unread']);
        $this->story(['title' => 'Draft of the topic', 'post_category_id' => $marble->id, 'is_published' => false, 'status' => 'draft']);
        $this->story(['title' => 'Open story', 'slug' => 'open-story', 'post_category_id' => $marble->id, 'tags' => ['jodhpur']]);

        $response = $this->get('/open-story')->assertOk()->assertDontSee('Draft of the topic');

        $this->assertSame(['Same topic', 'Same tag', 'Most read'], $this->cardTitles($response));
        $this->assertSame(['Newest unread', 'Less read'], $this->latestTitles($response));
    }

    public function test_views_are_counted_for_staff_and_the_number_is_not_shown_to_visitors(): void
    {
        $story = $this->story(['slug' => 'counted', 'view_count' => 4170]);

        $this->get('/counted')->assertOk()->assertDontSee('4170')->assertDontSee('4171')->assertDontSee('4,171');

        $this->assertDatabaseHas('posts', ['id' => $story->id, 'view_count' => 4171]);
    }

    public function test_story_carries_its_own_search_and_share_details(): void
    {
        $this->story([
            'title' => 'Green marble floors',
            'slug' => 'green-marble-floors',
            'meta_title' => 'Green marble for floors',
            'meta_description' => 'Where green marble works.',
            'image' => 'assets/img/about.jpg',
            'published_on' => '2024-05-03',
        ]);

        $this->get('/green-marble-floors')
            ->assertOk()
            ->assertSee('<title>Green marble for floors | Royal Indian Stones</title>', false)
            ->assertSee('content="Where green marble works."', false)
            ->assertSee('<link rel="canonical" href="'.url('/green-marble-floors').'">', false)
            ->assertSee('<meta property="og:image" content="'.asset('assets/img/about.jpg').'">', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('"datePublished":"2024-05-03', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_switching_off_the_shop_row_also_hides_it_below_a_story(): void
    {
        $this->story(['slug' => 'a-story']);
        $product = Category::query()->create(['name' => 'Natural stone', 'slug' => 'natural-stone', 'position' => 1])
            ->products()->create(['name' => 'Mint sandstone', 'slug' => 'mint-sandstone', 'is_published' => true, 'finishes' => [], 'applications' => []]);
        $product->images()->create(['path' => 'assets/img/about.jpg', 'alt' => 'Stone', 'position' => 1]);

        $this->get('/a-story')->assertOk()->assertSee('data-part="shop"', false)->assertSee('Mint sandstone');
        JournalSetting::current()->update(['shop_enabled' => false]);

        $this->get('/a-story')->assertOk()->assertDontSee('data-part="shop"', false);
    }

    /**
     * @return list<string>
     */
    private function cardTitles(TestResponse $response): array
    {
        preg_match_all('#journal-card__title"><a [^>]+>([^<]+)</a>#', (string) $response->getContent(), $matches);

        return $matches[1];
    }

    /**
     * @return list<string>
     */
    private function latestTitles(TestResponse $response): array
    {
        $list = explode('</ul>', explode('journal-side__stories', (string) $response->getContent())[1] ?? '')[0];
        preg_match_all('#<strong>([^<]+)</strong>#', $list, $matches);

        return $matches[1];
    }

    /**
     * Each new story is one day newer than the one before.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function story(array $overrides = []): Post
    {
        $number = Post::query()->count() + 1;

        return Post::query()->create([
            'slug' => 'journal-story-'.$number,
            'title' => 'Journal story '.$number,
            'summary' => 'A short summary of the story.',
            'body' => '<p>Stone for a courtyard.</p>',
            'is_published' => true,
            'status' => 'published',
            'published_on' => '2024-05-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            ...$overrides,
        ]);
    }

    private function topic(string $name): PostCategory
    {
        return PostCategory::query()->create(['name' => $name, 'slug' => str($name)->slug()->toString()]);
    }
}
