<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostAuthor;
use App\Models\PostCategory;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JournalPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_shows_published_stories_and_hides_drafts_scheduled_and_future_dated_ones(): void
    {
        $this->travelTo('2026-05-10 12:00:00');
        $this->story(['title' => 'Choosing sandstone for floors', 'published_on' => '2026-05-10']);
        $this->story(['title' => 'Unpublished quarry note', 'is_published' => false, 'status' => 'draft']);
        $this->story(['title' => 'Scheduled quarry note', 'is_published' => false, 'status' => 'scheduled', 'scheduled_for' => '2026-05-11 09:00:00']);
        $this->story(['title' => 'Dated tomorrow', 'published_on' => '2026-05-11']);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Choosing sandstone for floors')
            ->assertDontSee('Unpublished quarry note')
            ->assertDontSee('Scheduled quarry note')
            ->assertDontSee('Dated tomorrow');
    }

    public function test_a_story_dated_tomorrow_appears_when_its_day_comes(): void
    {
        $this->travelTo('2026-05-10 12:00:00');
        $this->story(['title' => 'Dated tomorrow', 'slug' => 'dated-tomorrow', 'published_on' => '2026-05-11']);
        $this->get('/dated-tomorrow')->assertNotFound();

        $this->travelTo('2026-05-11 00:05:00');

        $this->get('/blog')->assertOk()->assertSee('Dated tomorrow');
        $this->get('/dated-tomorrow')->assertOk();
    }

    public function test_a_due_story_is_published_and_a_blocked_schedule_stays_hidden(): void
    {
        Post::query()->create([
            'slug' => 'due-story',
            'title' => 'A story that came due',
            'summary' => 'Sandstone, limestone, marble and granite notes from the Jodhpur yard, written so a buyer can judge the colour, the finish, and how the surface will wear outdoors.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'scheduled',
            'is_published' => false,
            'scheduled_for' => now()->subMinute(),
            'lock_version' => 1,
            'body_document' => [
                'type' => 'doc',
                'schemaVersion' => 1,
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'The stone is ready.']]],
                ],
            ],
        ]);
        Post::query()->create([
            'slug' => 'blocked-schedule',
            'title' => 'Blocked schedule note',
            'summary' => 'Short',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'scheduled',
            'is_published' => false,
            'scheduled_for' => now()->subMinute(),
            'body_document' => ['type' => 'doc', 'schemaVersion' => 1, 'content' => []],
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('A story that came due')
            ->assertDontSee('Blocked schedule note');

        $this->assertDatabaseHas('posts', ['slug' => 'due-story', 'is_published' => true]);
        $this->assertDatabaseHas('posts', ['slug' => 'blocked-schedule', 'status' => 'schedule_failed']);
        $this->get('/due-story')->assertOk()->assertSee('BlogPosting', false)->assertSee('The stone is ready.');
    }

    public function test_parts_appear_in_page_order_and_no_story_is_shown_twice(): void
    {
        $this->product('Mint sandstone');
        $marble = $this->topic('Marble');
        $stories = $this->stories(20);
        $stories[2]->update(['post_category_id' => $marble->id]);
        $stories[4]->update(['post_category_id' => $marble->id]);
        $stories[19]->update(['post_category_id' => $marble->id]);
        JournalSetting::current()->update(['closer_category_id' => $marble->id]);

        $response = $this->get('/blog')->assertOk();

        $this->assertSame(['cover', 'browse', 'edit', 'shop', 'people', 'closer', 'list'], $this->parts($response));
        $this->assertSame(['Story 20', 'Story 19', 'Story 18'], $this->titles($response, 'edit'));
        $this->assertSame(['Story 5', 'Story 3'], $this->titles($response, 'closer'));
        $this->assertSame(
            ['Story 17', 'Story 16', 'Story 15', 'Story 14', 'Story 13', 'Story 12', 'Story 11', 'Story 10', 'Story 9', 'Story 8', 'Story 7', 'Story 6'],
            $this->titles($response, 'list'),
        );
        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function editLayouts(): array
    {
        return [
            'one story is full width' => [1, 'journal-edit--1'],
            'two stories sit side by side' => [2, 'journal-edit--2'],
            'three stories are one large and two stacked' => [3, 'journal-edit--3'],
        ];
    }

    #[DataProvider('editLayouts')]
    public function test_the_edit_follows_the_number_of_stories_and_leaves_out_the_empty_list(int $count, string $layout): void
    {
        $this->stories($count);

        $response = $this->get('/blog')->assertOk()->assertSee($layout, false);

        $this->assertSame(['cover', 'browse', 'edit', 'people'], $this->parts($response));
    }

    public function test_page_without_stories_keeps_the_cover_and_links_to_the_rest_of_the_site(): void
    {
        $this->product('Mint sandstone');

        $response = $this->get('/blog')
            ->assertOk()
            ->assertSee('Stories are on the way')
            ->assertSee('href="'.url('/products').'"', false)
            ->assertSee('href="'.route('contact').'"', false)
            ->assertDontSee('Read the stories');

        $this->assertSame(['cover'], $this->parts($response));
    }

    public function test_chosen_stories_lead_the_edit_and_the_newest_fill_the_other_places(): void
    {
        $stories = $this->stories(5);
        $hidden = $this->story(['title' => 'Hidden choice', 'is_published' => false, 'status' => 'draft']);
        JournalSetting::current()->update(['edit_post_ids' => [$hidden->id, $stories[0]->id]]);

        $response = $this->get('/blog')->assertOk();

        $this->assertSame(['Story 1', 'Story 5', 'Story 4'], $this->titles($response, 'edit'));
        $this->assertSame(['Story 3', 'Story 2'], $this->titles($response, 'list'));
    }

    public function test_shop_row_shows_the_newest_four_products_or_the_chosen_ones_that_are_on_sale(): void
    {
        $this->story();
        $products = [];
        foreach (['Agra Red', 'Black Basalt', 'Jet Black', 'Kota Blue', 'Mint Fossil'] as $index => $name) {
            $this->travelTo('2026-01-0'.($index + 1).' 10:00:00');
            $products[$name] = $this->product($name);
        }

        $newest = $this->get('/blog')->assertOk();
        JournalSetting::current()->update(['shop_product_ids' => [$products['Jet Black']->id, $products['Agra Red']->id]]);
        $products['Jet Black']->update(['is_published' => false]);
        $chosen = $this->get('/blog')->assertOk();

        $newest->assertSee('Mint Fossil')->assertSee('Black Basalt')->assertDontSee('Agra Red');
        $chosen->assertSee('Agra Red')->assertDontSee('Jet Black')->assertDontSee('Mint Fossil');
    }

    public function test_switched_off_parts_are_left_out(): void
    {
        $this->product('Mint sandstone');
        $marble = $this->topic('Marble');
        foreach ($this->stories(6) as $story) {
            $story->update(['post_category_id' => $marble->id]);
        }
        JournalSetting::current()->update([
            'closer_category_id' => $marble->id,
            'shop_enabled' => false,
            'maker_enabled' => false,
            'closer_enabled' => false,
        ]);

        $this->assertSame(['cover', 'browse', 'edit', 'list'], $this->parts($this->get('/blog')->assertOk()));
    }

    public function test_a_story_linked_from_the_people_panel_is_not_repeated_below(): void
    {
        $stories = $this->stories(6);
        JournalSetting::current()->update(['maker_post_id' => $stories[5]->id]);

        $response = $this->get('/blog')->assertOk()->assertSee('Read the story');

        $this->assertSame(['Story 5', 'Story 4', 'Story 3'], $this->titles($response, 'edit'));
        $this->assertSame(['Story 2', 'Story 1'], $this->titles($response, 'list'));
    }

    public function test_the_company_panel_shows_the_summary_from_the_company_details(): void
    {
        $this->story(['title' => 'Choosing sandstone for floors']);
        CompanySetting::current()->fill(['summary' => 'A stone yard in Jodhpur since 1990.'])->save();

        $this->get('/blog')->assertOk()->assertSee('A stone yard in Jodhpur since 1990.');
    }

    public function test_an_empty_text_uses_the_standard_wording_and_an_optional_line_stays_empty(): void
    {
        $this->story();
        JournalSetting::current()->update(['heading_lead' => '', 'heading_emphasis' => '', 'caption' => '', 'introduction' => 'Our own words.']);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('>Stories in</h1>', false)
            ->assertDontSee('<figcaption>', false)
            ->assertSee('Our own words.');
    }

    public function test_later_pages_list_only_the_other_stories_and_a_page_past_the_end_goes_to_the_last_one(): void
    {
        $this->stories(20);

        $second = $this->get('/blog?page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/blog').'?page=2">', false)
            ->assertSee('<link rel="prev" href="'.url('/blog').'">', false);

        $this->assertSame([], $this->parts($second, ['cover', 'edit', 'shop', 'people', 'closer']));
        $this->assertSame(['Story 5', 'Story 4', 'Story 3', 'Story 2', 'Story 1'], $this->titles($second));
        $this->get('/blog?page=99')->assertRedirect(url('/blog').'?page=2');
        $this->get('/blog?page=-3')->assertOk()->assertSee('Story 20');
    }

    public function test_topic_page_shows_its_description_number_of_stories_and_only_its_stories(): void
    {
        $marble = $this->topic('Marble', ['description' => 'White and green stone.']);
        $guides = $this->topic('Stone guides');
        $this->story(['title' => 'Main topic marble', 'post_category_id' => $marble->id]);
        $extra = $this->story(['title' => 'Also about marble', 'post_category_id' => $guides->id]);
        $extra->extraCategories()->attach($marble);
        $this->story(['title' => 'Only a guide', 'post_category_id' => $guides->id]);

        $response = $this->get('/blog?category=marble')
            ->assertOk()
            ->assertSee('<title>Marble | The Journal | Royal Indian Stones</title>', false)
            ->assertSee('White and green stone.')
            ->assertSee('2 stories')
            ->assertDontSee('noindex', false);

        $this->assertSame(['Also about marble', 'Main topic marble'], $this->titles($response));
        $this->assertSame([], $this->parts($response, ['cover', 'edit', 'shop', 'people', 'closer']));
    }

    public function test_only_topics_that_are_on_and_have_a_published_story_are_listed(): void
    {
        $this->story(['post_category_id' => $this->topic('Marble')->id]);
        $this->story(['post_category_id' => $this->topic('Switched off', ['is_active' => false])->id]);
        $this->story(['post_category_id' => $this->topic('Only drafts')->id, 'is_published' => false, 'status' => 'draft']);
        $this->topic('Empty topic');

        $this->get('/blog')
            ->assertOk()
            ->assertSee('category=marble', false)
            ->assertDontSee('Switched off')
            ->assertDontSee('Only drafts')
            ->assertDontSee('Empty topic');
        $this->get('/blog?category=empty-topic')->assertOk()->assertSee('content="noindex,follow"', false);
    }

    public function test_unknown_or_switched_off_topic_returns_404(): void
    {
        $this->story(['post_category_id' => $this->topic('Switched off', ['is_active' => false])->id]);

        $this->get('/blog?category=nothing-here')->assertNotFound();
        $this->get('/blog?category=switched-off')->assertNotFound();
        $this->get('/blog?category[]=marble')->assertNotFound();
    }

    public function test_search_covers_title_summary_and_full_text_and_works_inside_a_topic(): void
    {
        $marble = $this->topic('Marble');
        $this->story(['title' => 'Makrana quarry', 'post_category_id' => $marble->id]);
        $this->story(['title' => 'In the summary', 'summary' => 'A walk to Makrana.']);
        $this->story(['title' => 'In the body', 'body' => '<p>The road to <strong>Makrana</strong> is long.</p>']);
        $this->story(['title' => 'Something else']);
        $this->story(['title' => 'Makrana draft', 'is_published' => false, 'status' => 'draft']);

        $all = $this->get('/blog?q=makrana')->assertOk()->assertSee('content="noindex,follow"', false);
        $inTopic = $this->get('/blog?q=makrana&category=marble')->assertOk();

        $this->assertSame(['In the body', 'In the summary', 'Makrana quarry'], $this->titles($all));
        $this->assertSame(['Makrana quarry'], $this->titles($inTopic));
    }

    public function test_search_without_results_suggests_a_word_that_works_and_links_to_all_stories(): void
    {
        $this->story(['title' => 'Paving with sandstone']);

        $this->get('/blog?q=glass')
            ->assertOk()
            ->assertSee('No stories match “glass”')
            ->assertSee('href="'.url('/blog').'?q=sandstone"', false)
            ->assertDontSee('?q=marble', false)
            ->assertSee('All stories');
    }

    public function test_search_text_is_escaped_and_never_reaches_the_query_or_unpublished_stories(): void
    {
        $this->story(['title' => 'Public courtyard note']);
        $this->story(['title' => 'Secret quarry plan', 'is_published' => false, 'status' => 'draft']);

        $this->get('/blog?q='.urlencode("%' OR '1'='1"))
            ->assertOk()
            ->assertDontSee('Secret quarry plan')
            ->assertDontSee('Public courtyard note');
        $this->get('/blog?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_card_keeps_a_long_title_and_shows_an_icon_when_there_is_no_photo(): void
    {
        $title = 'A very long story title about sandstone courtyards and the care they need over many seasons of weather';
        $this->story(['title' => $title]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee($title)
            ->assertSee('journal-card__mark', false)
            ->assertSee('1 min read');
    }

    public function test_author_page_shows_the_biography_and_all_published_stories_of_that_author(): void
    {
        $author = PostAuthor::factory()->create(['name' => 'Asha Rao', 'slug' => 'asha-rao', 'bio' => 'Works with sandstone.']);
        $this->story(['title' => 'By Asha', 'post_author_id' => $author->id]);
        $this->story(['title' => 'Draft by Asha', 'post_author_id' => $author->id, 'is_published' => false, 'status' => 'draft']);
        $this->story(['title' => 'By someone else']);

        $response = $this->get('/blog/author/asha-rao')
            ->assertOk()
            ->assertSee('Works with sandstone.')
            ->assertSee('1 story')
            ->assertDontSee('noindex', false);

        $this->assertSame(['By Asha'], $this->titles($response));
        $this->get('/blog/author/nobody')->assertNotFound();
    }

    public function test_page_carries_search_and_share_details(): void
    {
        $this->story(['title' => 'Choosing sandstone', 'slug' => 'choosing-sandstone']);

        $response = $this->get('/blog')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/blog').'">', false)
            ->assertSee('<meta property="og:image" content="'.asset(JournalSetting::COVER_IMAGE).'">', false)
            ->assertDontSee('noindex', false);

        $schema = $this->schema($response);
        $this->assertSame(['BreadcrumbList', 'CollectionPage'], array_column($schema, '@type'));
        $this->assertStringContainsString(url('/choosing-sandstone'), (string) json_encode($schema[1], JSON_UNESCAPED_SLASHES));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function schema(TestResponse $response): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', (string) $response->getContent(), $matches);
        foreach ($matches[1] as $json) {
            $data = json_decode($json, true);
            if (isset($data['@graph'])) {
                return $data['@graph'];
            }
        }

        return [];
    }

    /**
     * The parts of the page in the order they are printed.
     *
     * @param  list<string>|null  $only
     * @return list<string>
     */
    private function parts(TestResponse $response, ?array $only = null): array
    {
        preg_match_all('/data-part="([a-z]+)"/', (string) $response->getContent(), $matches);

        return $only === null ? $matches[1] : array_values(array_intersect($matches[1], $only));
    }

    /**
     * The story titles on the page, or in one part of it.
     *
     * @return list<string>
     */
    private function titles(TestResponse $response, ?string $part = null): array
    {
        $html = (string) $response->getContent();
        if ($part !== null) {
            $html = explode('</section>', explode('data-part="'.$part.'"', $html)[1] ?? '')[0];
        }
        preg_match_all('#journal-card__title"><a [^>]+>([^<]+)</a>#', $html, $matches);

        return $matches[1];
    }

    /**
     * @return list<Post>
     */
    private function stories(int $count): array
    {
        $stories = [];
        for ($number = 1; $number <= $count; $number++) {
            $stories[] = $this->story(['title' => 'Story '.$number]);
        }

        return $stories;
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function topic(string $name, array $overrides = []): PostCategory
    {
        return PostCategory::query()->create(['name' => $name, 'slug' => str($name)->slug()->toString(), ...$overrides]);
    }

    private function product(string $name): Product
    {
        $category = Category::query()->firstOrCreate(['slug' => 'natural-stone'], ['name' => 'Natural stone', 'position' => 1]);
        $product = $category->products()->create(['name' => $name, 'slug' => str($name)->slug()->toString(), 'is_published' => true, 'finishes' => [], 'applications' => []]);
        $product->images()->create(['path' => 'assets/img/about.jpg', 'alt' => 'Stone', 'position' => 1]);

        return $product;
    }
}
