<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JournalEditorTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $uploads = [];

    protected function tearDown(): void
    {
        foreach ($this->uploads as $path) {
            $hash = substr(md5($path), 0, 16);
            $files = [storage_path('app/public/'.substr($path, 8)), ...(glob(storage_path('app/public/img/optimized/'.$hash.'-*')) ?: [])];
            array_map(unlink(...), array_filter($files, is_file(...)));
        }
        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function editorAddresses(): array
    {
        return [
            'open' => ['get', '/admin/journal'],
            'save' => ['put', '/admin/journal'],
            'open the preview' => ['get', '/admin/journal/preview'],
            'preview unsaved changes' => ['post', '/admin/journal/preview'],
            'search stories' => ['get', '/admin/journal/stories'],
            'search products' => ['get', '/admin/journal/products'],
        ];
    }

    #[DataProvider('editorAddresses')]
    public function test_guests_and_staff_without_permission_cannot_use_the_editor(string $method, string $address): void
    {
        $this->call($method, $address)->assertRedirect(route('admin.login'));

        $response = $this->actingAs(User::factory()->employee()->create())->call($method, $address);

        $this->assertContains($response->getStatusCode(), [302, 403]);
        $this->assertStringNotContainsString('data-journal-editor', (string) $response->getContent());
        $this->assertDatabaseMissing('journal_settings', ['heading_lead' => 'Changed']);
    }

    public function test_editor_shows_one_section_per_part_in_page_order(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/admin/journal')->assertOk();

        preg_match_all('/data-editor-part="([a-z]+)"/', (string) $response->getContent(), $matches);
        $this->assertSame(['cover', 'browse', 'edit', 'shop', 'people', 'closer', 'list'], $matches[1]);
    }

    public function test_saved_texts_choices_and_switches_are_on_the_public_page_at_once(): void
    {
        $topic = PostCategory::query()->create(['name' => 'Marble', 'slug' => 'marble']);
        $first = $this->story('First story');
        $this->story('Second story');
        $product = $this->product('Mint sandstone');
        $this->get('/blog')->assertOk()->assertSee('From the catalogue');

        $this->actingAs(User::factory()->create())->put('/admin/journal', [
            'heading_lead' => 'Notes on',
            'edit_heading' => '',
            'edit_posts' => [$first->id],
            'shop_enabled' => '0',
            'shop_products' => [$product->id],
            'maker_enabled' => '1',
            'maker_link' => 'page',
            'maker_path' => '/contact/',
            'closer_enabled' => '1',
            'closer_category_id' => $topic->id,
        ])->assertRedirect(route('admin.journal.edit'))->assertSessionHas('status', 'Blog page saved.');

        $settings = JournalSetting::current();
        $this->assertSame([$first->id], $settings->edit_post_ids);
        $this->assertSame([$product->id], $settings->shop_product_ids);
        $this->assertSame('/contact', $settings->maker_path);
        $this->assertSame($topic->id, $settings->closer_category_id);
        $this->get('/blog')
            ->assertOk()
            ->assertSee('Notes on')
            ->assertSee('Good places to start')
            ->assertDontSee('data-part="shop"', false);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function wrongValues(): array
    {
        return [
            'text that is too long' => [['heading_lead' => str_repeat('a', 81)], 'heading_lead', 'Keep this under 80 characters.'],
            'a page that does not exist' => [['maker_path' => '/no-such-page'], 'maker_path', 'There is no page at this address. Copy the address of a page on this website, for example /aboutus.'],
            'a page on another website' => [['maker_path' => 'https://example.test/'], 'maker_path', 'There is no page at this address. Copy the address of a page on this website, for example /aboutus.'],
            'a story link without a story' => [['maker_enabled' => '1', 'maker_link' => 'story'], 'maker_story', 'Choose a story, or link to a page instead.'],
            'a story that is gone' => [['edit_posts' => [999]], 'edit_posts.0', 'This story is not published any more. Choose another one.'],
            'too many stories' => [['edit_posts' => [1, 2, 3, 4]], 'edit_posts', 'Choose at most 3 stories.'],
            'too many products' => [['shop_products' => range(1, 9)], 'shop_products', 'Choose at most 8 products.'],
            'a product that is gone' => [['shop_products' => [999]], 'shop_products.0', 'This product is not on sale any more. Choose another one.'],
            'a topic that is gone' => [['closer_category_id' => 999], 'closer_category_id', 'This topic is switched off. Choose another one.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    #[DataProvider('wrongValues')]
    public function test_wrong_value_is_refused_with_a_clear_message_and_nothing_is_saved(array $values, string $field, string $message): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->putJson('/admin/journal', ['eyebrow' => 'Changed', ...$values])
            ->assertUnprocessable();

        $this->assertSame($message, $response->json('errors')[$field][0] ?? null);
        $this->assertDatabaseMissing('journal_settings', ['eyebrow' => 'Changed']);
    }

    public function test_a_story_cannot_be_chosen_twice(): void
    {
        $story = $this->story('Only story');
        $this->actingAs(User::factory()->create());

        $twice = $this->putJson('/admin/journal', ['edit_posts' => [$story->id, $story->id]])->assertUnprocessable();
        $twoParts = $this->putJson('/admin/journal', ['edit_posts' => [$story->id], 'maker_link' => 'story', 'maker_story' => $story->id])->assertUnprocessable();

        $this->assertSame('This story is chosen twice.', $twice->json('errors')['edit_posts.0'][0]);
        $this->assertSame('This story is already in The Edit. Choose another one.', $twoParts->json('errors')['maker_story'][0]);
    }

    public function test_drafts_and_products_that_are_not_on_sale_cannot_be_found_or_chosen(): void
    {
        $this->story('Public story');
        $draft = $this->story('Draft story', ['is_published' => false, 'status' => 'draft']);
        $this->product('Mint sandstone');
        $hidden = $this->product('Mint hidden', false);
        $this->actingAs(User::factory()->create());

        $this->getJson('/admin/journal/stories?q=story')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Public story');
        $this->getJson('/admin/journal/products?q=mint')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Mint sandstone');
        $this->putJson('/admin/journal', ['edit_posts' => [$draft->id]])->assertUnprocessable();
        $this->putJson('/admin/journal', ['shop_products' => [$hidden->id]])->assertUnprocessable();
    }

    public function test_preview_shows_unsaved_changes_to_staff_only_and_stays_out_of_search_engines(): void
    {
        $this->story('Only story');

        $this->actingAs(User::factory()->create())
            ->post('/admin/journal/preview', ['heading_lead' => 'Not saved yet', 'maker_enabled' => '0'])
            ->assertOk()
            ->assertSee('Not saved yet')
            ->assertDontSee('data-part="people"', false)
            ->assertSee('content="noindex, nofollow"', false)
            ->assertHeader('X-Robots-Tag')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertDatabaseMissing('journal_settings', ['heading_lead' => 'Not saved yet']);
        $this->get('/blog')->assertOk()->assertDontSee('Not saved yet')->assertSee('data-part="people"', false);
    }

    public function test_preview_leaves_out_a_wrong_value_and_escapes_what_staff_type(): void
    {
        $this->story('Only story');

        $this->actingAs(User::factory()->create())
            ->post('/admin/journal/preview', [
                'heading_lead' => str_repeat('a', 81),
                'introduction' => '<script>alert(1)</script>',
            ])
            ->assertOk()
            ->assertSee('Stories in')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_photo_needs_a_description_and_the_standard_photo_can_come_back(): void
    {
        $this->story('Only story');
        $this->actingAs(User::factory()->create());

        $this->post('/admin/journal', ['_method' => 'PUT', 'cover' => UploadedFile::fake()->image('yard.jpg', 900, 600)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cover_image_alt.0', 'Describe the photo for people who cannot see it.');

        $this->post('/admin/journal', [
            '_method' => 'PUT',
            'cover' => UploadedFile::fake()->image('yard.jpg', 900, 600),
            'cover_image_alt' => 'Stone in the yard',
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('photos.cover.own', true);
        $photo = (string) JournalSetting::current()->cover_image;
        $this->uploads[] = $photo;
        $this->assertFileExists(storage_path('app/public/'.substr($photo, 8)));
        $this->get('/blog')->assertOk()->assertSee($photo, false)->assertSee('alt="Stone in the yard"', false);

        $this->putJson('/admin/journal', ['remove_cover' => '1'])->assertOk()->assertJsonPath('photos.cover.own', false);

        $this->assertFileDoesNotExist(storage_path('app/public/'.substr($photo, 8)));
        $this->get('/blog')->assertOk()->assertSee(JournalSetting::COVER_IMAGE, false)->assertDontSee($photo, false);
    }

    public function test_file_that_is_not_a_photo_is_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/journal', [
                '_method' => 'PUT',
                'cover' => UploadedFile::fake()->create('page.php', 4, 'application/x-php'),
                'cover_image_alt' => 'Not a photo',
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cover.0', 'Use a JPG, PNG or WebP photo.');

        $this->assertNull(JournalSetting::current()->cover_image);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function story(string $title, array $overrides = []): Post
    {
        return Post::query()->create([
            'slug' => str($title)->slug()->toString(),
            'title' => $title,
            'summary' => 'A short summary.',
            'body' => '<p>Stone for a courtyard.</p>',
            'is_published' => true,
            'status' => 'published',
            'published_on' => '2024-05-01',
            ...$overrides,
        ]);
    }

    private function product(string $name, bool $isPublished = true): Product
    {
        $category = Category::query()->firstOrCreate(['slug' => 'natural-stone'], ['name' => 'Natural stone', 'position' => 1]);
        $product = $category->products()->create(['name' => $name, 'slug' => str($name)->slug()->toString(), 'is_published' => $isPublished, 'finishes' => [], 'applications' => []]);
        $product->images()->create(['path' => 'assets/img/about.jpg', 'alt' => 'Stone', 'position' => 1]);

        return $product;
    }
}
