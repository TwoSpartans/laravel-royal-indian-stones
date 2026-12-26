<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\JournalMedia;
use App\Models\Post;
use App\Models\PostAuthor;
use App\Models\PostCategory;
use App\Models\PostDraft;
use App\Models\Product;
use App\Models\User;
use App\Services\BlogStudio\ArticleTemplates;
use App\Services\RichContent\DocumentValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_templates_are_valid_documents_the_writer_can_start_from(): void
    {
        $admin = User::factory()->create();
        $post = $this->studioPost();

        $this->actingAs($admin)->get('/admin/posts/'.$post->id.'/studio')
            ->assertOk()
            ->assertSee('Buying Guide')
            ->assertSee('What to look for')
            ->assertSee('Workshop Story')
            ->assertSee('Text and image')
            ->assertSee('A heading, with a key on the left and a value on the right.')
            ->assertSee('Care Guide');

        $validator = app(DocumentValidator::class);

        foreach (app(ArticleTemplates::class)->all() as $template) {
            $result = $validator->validate($template['document']);
            $this->assertTrue($result['valid'], $template['id'].' '.implode(' ', $result['errors']));
            $this->assertSame([], $result['errors']);
        }
    }

    public function test_a_document_with_a_bad_link_unknown_block_or_raw_image_url_is_rejected(): void
    {
        $admin = User::factory()->create();
        $post = $this->studioPost();

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'paragraph', 'content' => [[
                    'type' => 'text',
                    'text' => 'Read more',
                    'marks' => [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]],
                ]]],
            ]),
        ])->assertStatus(422);

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([['type' => 'widget']]),
        ])->assertStatus(422);

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([['type' => 'image', 'attrs' => ['src' => 'https://example.test/stone.jpg']]]),
        ])->assertStatus(422);

        $this->assertSame(1, $post->refresh()->lock_version);
    }

    public function test_a_text_and_image_block_saves_the_heading_paragraphs_and_chosen_side(): void
    {
        $admin = User::factory()->create();
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/slate-face.jpg',
            'alt' => 'Layered slate',
        ]);
        $post = $this->studioPost();

        $saved = $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'splitSection', 'attrs' => [
                    'heading' => '1. The Formation of Slate: <script>alert(1)</script>',
                    'body' => "Slate splits into thin sheets.\n\nThe rock cycle keeps the layers.",
                    'mediaId' => $media->id,
                    'alt' => 'Layered slate rock face',
                    'caption' => 'Quarry face',
                    'layout' => 'image-left',
                ]],
                ['type' => 'splitSection', 'attrs' => [
                    'heading' => 'Second section',
                    'body' => 'More stone.',
                    'mediaId' => $media->id,
                    'alt' => 'Another face',
                    'layout' => 'beside',
                ]],
            ]),
        ]);

        $saved->assertOk();
        $post->refresh();
        $first = $post->body_document['content'][0]['attrs'];
        $second = $post->body_document['content'][1]['attrs'];
        $this->assertSame('1. The Formation of Slate: alert(1)', $first['heading']);
        $this->assertSame("Slate splits into thin sheets.\n\nThe rock cycle keeps the layers.", $first['body']);
        $this->assertSame($media->id, $first['mediaId']);
        $this->assertSame('Layered slate rock face', $first['alt']);
        $this->assertSame('Quarry face', $first['caption']);
        $this->assertSame('image-left', $first['layout']);
        $this->assertArrayNotHasKey('src', $first);
        $this->assertSame('image-right', $second['layout']);
        $this->assertStringContainsString('storage/journal/9/slate-face.jpg', (string) $saved->json('document.content.0.attrs.url'));

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 2,
            'document' => $this->document([
                ['type' => 'splitSection', 'attrs' => ['src' => 'https://example.test/slate.jpg', 'heading' => 'Kept']],
            ]),
        ])->assertStatus(422);

        $this->assertSame('image-left', $post->refresh()->body_document['content'][0]['attrs']['layout']);
    }

    public function test_a_text_and_image_block_renders_the_photograph_beside_the_copy(): void
    {
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/slate-face.jpg',
            'alt' => 'Layered slate',
        ]);
        Post::query()->create([
            'slug' => 'slate-formation',
            'title' => 'The formation of slate',
            'summary' => 'How slate splits into sheets, and why the layers stay strong enough for floors and roofs.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'body_document' => $this->document([
                ['type' => 'splitSection', 'attrs' => [
                    'heading' => '1. The Formation of Slate:',
                    'body' => "Slate splits into thin sheets.\n\nThe rock cycle keeps the layers.",
                    'mediaId' => $media->id,
                    'alt' => 'Layered slate rock face',
                    'caption' => 'Quarry face',
                    'layout' => 'image-left',
                ]],
            ]),
        ]);

        $this->get('/slate-formation')
            ->assertOk()
            ->assertSee('rich-split', false)
            ->assertSee('is-image-left', false)
            ->assertSee('1. The Formation of Slate:')
            ->assertSee('Slate splits into thin sheets.')
            ->assertSee('The rock cycle keeps the layers.')
            ->assertSee('Layered slate rock face')
            ->assertSee('Quarry face')
            ->assertSee('storage/journal/9/slate-face.jpg', false);
    }

    public function test_list_quote_and_video_blocks_are_saved_and_printed_safely(): void
    {
        $post = $this->studioPost();

        $this->actingAs(User::factory()->create())->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'list', 'attrs' => ['style' => 'numbered'], 'content' => [
                    ['type' => 'listItem', 'content' => [['type' => 'text', 'text' => 'Measure the floor']]],
                    ['type' => 'listItem', 'content' => [['type' => 'text', 'text' => 'Order <script>alert(1)</script> samples']]],
                ]],
                ['type' => 'quote', 'attrs' => ['source' => 'A mason in Jodhpur'], 'content' => [['type' => 'text', 'text' => 'Stone keeps its own time.']]],
                ['type' => 'video', 'attrs' => ['url' => 'https://youtu.be/dQw4w9WgXcQ', 'title' => 'Cutting a slab']],
                ['type' => 'video', 'attrs' => ['url' => 'https://example.test/film.mp4', 'title' => 'Another site']],
            ]),
        ])->assertOk();
        $post->refresh()->update(['is_published' => true, 'status' => 'published', 'published_on' => '2024-05-01']);

        $this->get('/'.$post->slug)
            ->assertOk()
            ->assertSeeInOrder(['<ol class="rich-list', 'Measure the floor', 'rich-quote', 'Stone keeps its own time.', 'A mason in Jodhpur'], false)
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertDontSee('https://example.test/film.mp4', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/blog?q=mason')->assertOk()->assertSee('Studio draft');
    }

    public function test_topics_author_and_date_of_a_live_story_change_only_after_publishing(): void
    {
        $marble = PostCategory::query()->create(['name' => 'Marble', 'slug' => 'marble']);
        $guides = PostCategory::query()->create(['name' => 'Guides', 'slug' => 'guides']);
        $author = PostAuthor::factory()->create();
        $post = $this->studioPost();
        $post->update(['is_published' => true, 'status' => 'published', 'published_on' => '2024-05-01', 'post_category_id' => $guides->id]);

        $this->actingAs(User::factory()->create())->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'New words.']]]]),
            'metadata' => ['title' => $post->title, 'categoryIds' => [$marble->id, $guides->id], 'authorId' => $author->id, 'publishedOn' => '2024-06-02'],
        ])->assertOk();

        $post->refresh();
        $this->assertSame($guides->id, $post->post_category_id);
        $this->assertNotSame($author->id, $post->post_author_id);
        $this->assertSame('2024-05-01', $post->published_on->toDateString());
        $draft = $post->draft;
        $this->assertSame($marble->id, $draft->post_category_id);
        $this->assertSame($author->id, $draft->post_author_id);
        $this->assertSame('2024-06-02', $draft->published_on->toDateString());
    }

    public function test_publish_stays_blocked_until_a_text_and_image_block_has_a_described_photograph(): void
    {
        $admin = User::factory()->create();
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/slate-face.jpg',
            'alt' => 'Layered slate',
        ]);
        $post = $this->studioPost();
        $post->title = 'Slate in the yard';
        $post->summary = $this->readyExcerpt();
        $post->body_document = $this->document([
            ['type' => 'splitSection', 'attrs' => [
                'heading' => 'The formation',
                'body' => 'Slate splits into thin sheets.',
            ]],
        ]);
        $post->save();

        $missingPhoto = $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish');

        $missingPhoto->assertStatus(422);
        $missingPhoto->assertJsonFragment([
            'explanation' => 'Choose a photograph from the library. A typed web address is not stored.',
        ]);
        $this->assertFalse($post->refresh()->is_published);

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'splitSection', 'attrs' => [
                    'heading' => 'The formation',
                    'body' => 'Slate splits into thin sheets.',
                    'mediaId' => $media->id,
                    'alt' => '',
                ]],
            ]),
        ])->assertOk();

        $missingAlt = $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish');

        $missingAlt->assertStatus(422);
        $missingAlt->assertJsonFragment([
            'explanation' => 'Describe this photograph, or mark it decorative.',
        ]);
        $this->assertFalse($post->refresh()->is_published);
    }

    public function test_a_product_block_renders_the_catalogue_stone_and_its_frame(): void
    {
        $category = Category::query()->create(['name' => 'Sandstone', 'slug' => 'sandstone', 'position' => 0]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Raj Green Sandstone',
            'slug' => 'sandstone-raj-green',
            'finishes' => [],
            'applications' => [],
            'is_published' => true,
        ]);
        Post::query()->create([
            'slug' => 'courtyard-guide',
            'title' => 'A courtyard guide',
            'summary' => 'How to choose sandstone for a courtyard floor and keep the colour even.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Start with the colour.']]],
                ['type' => 'productSpotlight', 'attrs' => [
                    'productId' => $product->id,
                    'editorial' => ['eyebrow' => 'Sandstone', 'summary' => 'A green sandstone for floors.'],
                    'frame' => ['width' => 'wide'],
                ]],
            ]),
        ]);

        $this->get('/courtyard-guide')
            ->assertOk()
            ->assertSee('Start with the colour.')
            ->assertSee('Raj Green Sandstone')
            ->assertSee('rich-frame-width-wide', false)
            ->assertDontSee('Copied price');
    }

    public function test_a_second_save_with_the_same_version_conflicts_and_a_live_draft_stays_unpublished(): void
    {
        $admin = User::factory()->create();
        $post = Post::query()->create([
            'slug' => 'live-guide',
            'title' => 'Live guide',
            'summary' => 'Sandstone, limestone, marble and granite notes from the Jodhpur yard, written so a buyer can judge the colour, the finish, and how the surface will wear outdoors.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'lock_version' => 1,
            'featured_image_alt' => 'Sandstone courtyard',
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Live words']]],
            ]),
        ]);

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'metadata' => ['excerpt' => 'Sandstone, limestone, marble and granite notes from the Jodhpur yard, written so a buyer can judge the colour, the finish, and how the surface will wear outdoors.'],
            'document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Draft words']]],
            ]),
        ])->assertOk();

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Older words']]],
            ]),
        ])->assertStatus(409);

        $this->get('/live-guide')->assertOk()->assertSee('Live words')->assertDontSee('Draft words');

        $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish')->assertOk();
        $this->get('/live-guide')->assertOk()->assertSee('Draft words');
    }

    public function test_a_live_draft_keeps_the_new_photo_and_category_off_the_public_article(): void
    {
        $admin = User::factory()->create();
        $guides = PostCategory::query()->create(['name' => 'Guides', 'slug' => 'guides']);
        $yards = PostCategory::query()->create(['name' => 'Yards', 'slug' => 'yards']);
        $current = JournalMedia::query()->create(['path' => 'assets/img/about.jpg', 'alt' => 'Current stone']);
        $next = JournalMedia::query()->create(['path' => 'assets/img/slide/slide-3.jpg', 'alt' => 'Next stone']);
        $post = Post::query()->create([
            'slug' => 'live-stone',
            'title' => 'Live stone',
            'summary' => $this->readyExcerpt(),
            'body' => '',
            'image' => $current->path,
            'featured_image_alt' => 'Sandstone courtyard',
            'post_category_id' => $guides->id,
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'published_on' => now()->toDateString(),
            'lock_version' => 1,
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Live words']]],
            ]),
        ]);

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'metadata' => [
                'title' => 'Live stone revised',
                'excerpt' => $this->readyExcerpt(),
                'featuredMediaId' => $next->id,
                'categoryIds' => [$yards->id],
            ],
            'content' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Draft words']]],
            ]),
        ])->assertOk();

        $post->refresh();
        $this->assertSame($current->path, $post->image);
        $this->assertSame($guides->id, $post->post_category_id);
        $this->assertSame($next->path, $post->draft->image);
        $this->assertSame($yards->id, $post->draft->post_category_id);
        $this->get('/live-stone')->assertOk()->assertSee('Live words')->assertDontSee('Draft words')->assertSee($current->path, false);

        $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish')
            ->assertOk()
            ->assertJsonPath('url', url('/live-stone'));
        $this->get('/live-stone')->assertOk()->assertSee('Draft words')->assertSee($next->path, false);
        $this->assertSame($yards->id, $post->refresh()->post_category_id);
    }

    public function test_studio_save_keeps_bold_text_and_the_chosen_category(): void
    {
        $admin = User::factory()->create();
        $category = PostCategory::query()->create(['name' => 'Guides', 'slug' => 'guides']);
        $post = $this->studioPost();

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'metadata' => [
                'title' => 'Courtyard note',
                'excerpt' => 'A long enough excerpt for a sandstone courtyard story.',
                'categoryId' => $category->id,
            ],
            'document' => $this->document([
                ['type' => 'paragraph', 'content' => [[
                    'type' => 'text',
                    'text' => 'Warm stone',
                    'marks' => [['type' => 'bold']],
                ]]],
            ]),
        ])->assertOk();

        $post->refresh();
        $this->assertSame($category->id, $post->post_category_id);
        $this->assertSame('bold', $post->body_document['content'][0]['content'][0]['marks'][0]['type']);
    }

    public function test_saving_keeps_the_spaces_around_bold_text_and_links(): void
    {
        $admin = User::factory()->create();
        $post = Post::query()->create([
            'slug' => 'spaced-words',
            'title' => 'Spaced words',
            'summary' => '',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'draft',
            'is_published' => false,
            'lock_version' => 1,
        ]);

        $this->actingAs($admin)->putJson(route('admin.posts.studio.save', $post), [
            'baseVersion' => 1,
            'schemaVersion' => 1,
            'content' => ['type' => 'doc', 'schemaVersion' => 1, 'content' => [[
                'type' => 'paragraph',
                'content' => [
                    ['type' => 'text', 'text' => '  Use '],
                    ['type' => 'text', 'text' => 'honed', 'marks' => [['type' => 'bold']]],
                    ['type' => 'text', 'text' => ' '],
                    ['type' => 'text', 'text' => 'sandstone', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/sandstone']]]],
                    ['type' => 'text', 'text' => ' indoors. '],
                ],
            ]]],
        ])->assertOk();

        $words = array_column($post->fresh()->body_document['content'][0]['content'], 'text');
        $this->assertSame('Use honed sandstone indoors.', implode('', $words));
    }

    public function test_a_photograph_added_to_a_section_is_shown_with_its_address(): void
    {
        $admin = User::factory()->create();
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/photo-stone.jpg',
            'alt' => 'Sandstone chips',
        ]);
        $post = $this->studioPost();
        $post->body_document = $this->document([
            ['type' => 'image', 'attrs' => ['mediaId' => $media->id, 'alt' => 'Sandstone chips']],
            ['type' => 'gallery', 'attrs' => ['mode' => 'grid', 'items' => [
                ['mediaId' => $media->id, 'alt' => 'Sandstone chips'],
            ]]],
        ]);
        $post->save();

        $this->actingAs($admin)->get('/admin/posts/'.$post->id.'/studio')
            ->assertOk()
            ->assertSee('storage/journal/9/photo-stone.jpg', false);

        $saved = $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $post->body_document,
        ]);

        $saved->assertOk();
        $this->assertStringContainsString('storage/journal/9/photo-stone.jpg', (string) $saved->json('document.content.0.attrs.url'));
        $this->assertStringContainsString('storage/journal/9/photo-stone.jpg', (string) $saved->json('document.content.1.attrs.items.0.url'));
        $this->assertSame($media->id, $post->refresh()->body_document['content'][0]['attrs']['mediaId']);
    }

    public function test_publish_stops_when_a_check_is_blocked(): void
    {
        $admin = User::factory()->create();
        $post = $this->studioPost();

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'metadata' => ['title' => 'Untitled article', 'excerpt' => 'Too short'],
            'document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Not ready']]],
            ]),
        ])->assertOk();

        $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish')
            ->assertStatus(422);

        $this->assertFalse($post->refresh()->is_published);
    }

    public function test_converting_a_classic_article_keeps_the_original_body(): void
    {
        $admin = User::factory()->create();
        $post = Post::query()->create([
            'slug' => 'classic-note',
            'title' => 'Classic note',
            'summary' => 'A classic article that is long enough to publish later on.',
            'body' => '<p>Original quarry note.</p>',
            'content_source' => 'classic',
            'status' => 'published',
            'is_published' => true,
        ]);

        $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/convert')->assertOk();

        $post->refresh();
        $this->assertSame('<p>Original quarry note.</p>', $post->body);
        $this->assertSame('studio', $post->content_source);
        $this->get('/classic-note')->assertOk()->assertSee('Original quarry note.');
    }

    public function test_a_draft_is_hidden_and_a_missing_stone_does_not_break_the_article(): void
    {
        Post::query()->create([
            'slug' => 'hidden-studio-draft',
            'title' => 'Hidden studio draft',
            'summary' => '',
            'body' => '<p>Still in the workshop.</p>',
            'content_source' => 'studio',
            'status' => 'draft',
            'is_published' => false,
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Still in the workshop.']]],
            ]),
        ]);
        Post::query()->create([
            'slug' => 'missing-stone',
            'title' => 'Missing stone',
            'summary' => $this->readyExcerpt(),
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'published_on' => now()->toDateString(),
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'The stone is gone.']]],
                ['type' => 'productSpotlight', 'attrs' => ['productId' => 999999]],
            ]),
        ]);

        $this->get('/hidden-studio-draft')->assertNotFound();
        $this->get('/missing-stone')
            ->assertOk()
            ->assertSee('The stone is gone.')
            ->assertSee('This stone could not be found.')
            ->assertSee('og:type" content="article"', false)
            ->assertSee('BlogPosting', false);
    }

    public function test_a_scheduled_story_appears_only_after_the_publish_command(): void
    {
        Post::query()->create([
            'slug' => 'future-stone-note',
            'title' => 'Future stone note',
            'summary' => $this->readyExcerpt(),
            'body' => '',
            'content_source' => 'studio',
            'status' => 'scheduled',
            'is_published' => false,
            'scheduled_for' => now()->addMinutes(5),
            'lock_version' => 1,
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'The crate is not ready.']]],
            ]),
        ]);

        $this->get('/blog')->assertOk()->assertDontSee('Future stone note');
        $this->get('/future-stone-note')->assertNotFound();

        $this->travel(6)->minutes();
        $this->artisan('blogs:publish-scheduled')->assertSuccessful();

        $this->get('/future-stone-note')->assertOk()->assertSee('The crate is not ready.');
        $this->assertSame('published', Post::query()->where('slug', 'future-stone-note')->value('status'));
    }

    public function test_preview_shows_a_recent_story_and_the_draft_text_and_image_block(): void
    {
        $admin = User::factory()->create();
        Post::query()->create([
            'slug' => 'makrana-yard-notes',
            'title' => 'Makrana yard notes',
            'summary' => 'A short note from the yard.',
            'body' => 'The recent story body.',
            'content_source' => 'classic',
            'status' => 'published',
            'is_published' => true,
            'published_on' => '2026-11-01',
            'view_count' => 4,
        ]);
        $post = Post::query()->create([
            'slug' => 'granite-elegance-draft',
            'title' => 'Granite elegance',
            'summary' => 'The published summary stays on the live article.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'published_on' => '2026-10-01',
            'view_count' => 7,
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Published quarry note that preview must not show']]],
            ]),
        ]);
        PostDraft::query()->create([
            'post_id' => $post->id,
            'title' => 'Granite elegance',
            'slug' => 'granite-elegance-draft',
            'excerpt' => 'A draft excerpt for the preview.',
            'document' => $this->document([
                ['type' => 'splitSection', 'attrs' => [
                    'heading' => 'Draft split beside the photograph',
                    'body' => 'The draft places the photograph beside this paragraph.',
                    'layout' => 'image-right',
                ]],
            ]),
        ]);

        $this->actingAs($admin)
            ->get('/admin/posts/'.$post->id.'/preview')
            ->assertOk()
            ->assertSee('[Preview] Granite elegance')
            ->assertSee('Makrana yard notes')
            ->assertSee('rich-split', false)
            ->assertSee('Draft split beside the photograph')
            ->assertDontSee('Published quarry note that preview must not show');

        $this->assertSame(7, $post->refresh()->view_count);
    }

    public function test_a_gallery_keeps_its_heading_and_the_name_under_each_photograph(): void
    {
        $admin = User::factory()->create();
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/quarry-face.jpg',
            'alt' => 'Quarry face',
        ]);
        $post = $this->studioPost();

        $saved = $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'gallery', 'attrs' => [
                    'heading' => 'From the quarry <script>alert(1)</script>',
                    'mode' => 'carousel',
                    'items' => [
                        ['mediaId' => $media->id, 'alt' => '', 'caption' => 'Dholpur slab <b>cut</b>'],
                        ['mediaId' => $media->id, 'alt' => '', 'caption' => 'Stacked tiles', 'decorative' => true],
                    ],
                ]],
            ]),
        ]);

        $saved->assertOk();
        $attrs = $post->refresh()->body_document['content'][0]['attrs'];
        $this->assertSame('From the quarry alert(1)', $attrs['heading']);
        $this->assertSame('carousel', $attrs['mode']);
        $this->assertSame('Dholpur slab cut', $attrs['items'][0]['caption']);
        $this->assertSame('Dholpur slab cut', $attrs['items'][0]['alt']);
        $this->assertFalse($attrs['items'][0]['decorative']);
        $this->assertSame('Stacked tiles', $attrs['items'][1]['caption']);
        $this->assertSame('', $attrs['items'][1]['alt']);
        $this->assertTrue($attrs['items'][1]['decorative']);
    }

    public function test_a_carousel_gallery_renders_the_heading_name_and_controls(): void
    {
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/quarry-face.jpg',
            'alt' => 'Quarry face',
        ]);
        Post::query()->create([
            'slug' => 'quarry-gallery',
            'title' => 'Quarry gallery',
            'summary' => 'Photographs from the Dholpur quarry, with the stone named under each one.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'body_document' => $this->document([
                ['type' => 'gallery', 'attrs' => [
                    'heading' => 'From the Dholpur quarry',
                    'mode' => 'carousel',
                    'items' => [
                        ['mediaId' => $media->id, 'alt' => 'Dholpur slab', 'caption' => 'Dholpur slab'],
                        ['mediaId' => $media->id, 'alt' => '', 'caption' => 'Marker that stays hidden', 'decorative' => true],
                    ],
                ]],
            ]),
        ]);

        $this->get('/quarry-gallery')
            ->assertOk()
            ->assertSee('is-carousel', false)
            ->assertSee('rich-gallery__card', false)
            ->assertSee('From the Dholpur quarry')
            ->assertSee('Dholpur slab')
            ->assertSee('Previous photographs')
            ->assertSee('Next photographs')
            ->assertSee('storage/journal/9/quarry-face.jpg', false)
            ->assertDontSee('Marker that stays hidden');
    }

    public function test_a_grid_gallery_renders_the_heading_and_name_without_controls(): void
    {
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/paver.jpg',
            'alt' => 'Courtyard paver',
        ]);
        Post::query()->create([
            'slug' => 'paver-grid',
            'title' => 'Paver grid',
            'summary' => 'A grid of courtyard pavers with a name under the photograph.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'body_document' => $this->document([
                ['type' => 'gallery', 'attrs' => [
                    'heading' => 'Stone details',
                    'mode' => 'grid',
                    'items' => [
                        ['mediaId' => $media->id, 'alt' => 'Courtyard paver', 'caption' => 'Courtyard paver'],
                    ],
                ]],
            ]),
        ]);

        $this->get('/paver-grid')
            ->assertOk()
            ->assertSee('is-grid is-single', false)
            ->assertSee('Stone details')
            ->assertSee('Courtyard paver')
            ->assertDontSee('Previous photographs')
            ->assertDontSee('Next photographs');
    }

    public function test_publish_returns_422_until_a_gallery_photograph_has_a_name(): void
    {
        $admin = User::factory()->create();
        $media = JournalMedia::query()->create([
            'path' => 'storage/journal/9/quarry-face.jpg',
            'alt' => 'Quarry face',
        ]);
        $post = $this->studioPost();
        $post->title = 'Quarry faces';
        $post->summary = $this->readyExcerpt();
        $post->body_document = $this->document([
            ['type' => 'gallery', 'attrs' => [
                'heading' => 'Quarry faces',
                'mode' => 'carousel',
                'items' => [
                    ['mediaId' => $media->id, 'alt' => ''],
                ],
            ]],
        ]);
        $post->save();

        $missingName = $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish');

        $missingName->assertStatus(422);
        $missingName->assertJsonFragment([
            'explanation' => 'Every gallery photograph needs a library image and a name or alt text.',
        ]);
        $this->assertFalse($post->refresh()->is_published);

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'gallery', 'attrs' => [
                    'heading' => 'Quarry faces',
                    'mode' => 'carousel',
                    'items' => [
                        ['mediaId' => $media->id, 'alt' => '', 'caption' => 'Fresh-cut block'],
                    ],
                ]],
            ]),
        ])->assertOk();

        $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish')->assertOk();
        $published = $post->refresh();
        $this->assertTrue($published->is_published);
        $this->assertSame('Fresh-cut block', $published->body_document['content'][0]['attrs']['items'][0]['alt']);
        $this->assertSame('Fresh-cut block', $published->body_document['content'][0]['attrs']['items'][0]['caption']);
    }

    public function test_a_table_keeps_its_heading_and_each_key_and_value(): void
    {
        $admin = User::factory()->create();
        $post = $this->studioPost();

        $saved = $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'table', 'attrs' => [
                    'heading' => 'Standard formats <script>alert(1)</script>',
                    'rows' => [
                        ['label' => 'Square tiles <b>cut</b>', 'value' => '30 × 30 cm'],
                        ['label' => '', 'value' => ''],
                        ['label' => 'Pavers', 'value' => 'Project-specific'],
                    ],
                ]],
            ]),
        ]);

        $saved->assertOk();
        $attrs = $post->refresh()->body_document['content'][0]['attrs'];
        $this->assertSame('Standard formats alert(1)', $attrs['heading']);
        $this->assertCount(2, $attrs['rows']);
        $this->assertSame('Square tiles cut', $attrs['rows'][0]['label']);
        $this->assertSame('30 × 30 cm', $attrs['rows'][0]['value']);
        $this->assertSame('Pavers', $attrs['rows'][1]['label']);
        $this->assertSame('Project-specific', $attrs['rows'][1]['value']);
    }

    public function test_a_table_renders_keys_on_the_left_and_values_on_the_right(): void
    {
        Post::query()->create([
            'slug' => 'format-table',
            'title' => 'Format table',
            'summary' => 'Standard sizes for Agra Red sandstone, with each format named beside its size.',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'body_document' => $this->document([
                ['type' => 'table', 'attrs' => [
                    'heading' => 'Standard formats',
                    'rows' => [
                        ['label' => 'Square tiles', 'value' => '30 × 30 cm'],
                        ['label' => 'Pavers', 'value' => 'Project-specific'],
                    ],
                ]],
            ]),
        ]);

        $this->get('/format-table')
            ->assertOk()
            ->assertSee('rich-spec__title', false)
            ->assertSee('scope="row"', false)
            ->assertSee('Standard formats')
            ->assertSee('Square tiles')
            ->assertSee('30 × 30 cm')
            ->assertSee('Project-specific');
    }

    public function test_publish_returns_422_until_a_table_row_has_a_key_and_a_value(): void
    {
        $admin = User::factory()->create();
        $post = $this->studioPost();
        $post->title = 'Standard formats';
        $post->summary = $this->readyExcerpt();
        $post->body_document = $this->document([
            ['type' => 'table', 'attrs' => [
                'heading' => 'Standard formats',
                'rows' => [
                    ['label' => 'Square tiles', 'value' => ''],
                ],
            ]],
        ]);
        $post->save();

        $missingValue = $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish');

        $missingValue->assertStatus(422);
        $missingValue->assertJsonFragment([
            'explanation' => 'Each table row needs a key and a value.',
        ]);
        $this->assertFalse($post->refresh()->is_published);

        $this->actingAs($admin)->putJson('/admin/posts/'.$post->id.'/studio', [
            'baseVersion' => 1,
            'document' => $this->document([
                ['type' => 'table', 'attrs' => [
                    'heading' => 'Standard formats',
                    'rows' => [
                        ['label' => 'Square tiles', 'value' => '30 × 30 cm'],
                    ],
                ]],
            ]),
        ])->assertOk();

        $this->actingAs($admin)->postJson('/admin/posts/'.$post->id.'/studio/publish')->assertOk();
        $this->assertTrue($post->refresh()->is_published);
    }

    private function readyExcerpt(): string
    {
        return 'Sandstone, limestone, marble and granite notes from the Jodhpur yard, written so a buyer can judge the colour, the finish, and how the surface will wear outdoors.';
    }

    private function studioPost(): Post
    {
        return Post::query()->create([
            'slug' => 'studio-draft-'.fake()->unique()->numerify('###'),
            'title' => 'Studio draft',
            'summary' => '',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'draft',
            'is_published' => false,
            'lock_version' => 1,
            'body_document' => $this->document([
                ['type' => 'paragraph', 'content' => []],
            ]),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $content
     * @return array<string, mixed>
     */
    private function document(array $content): array
    {
        return [
            'type' => 'doc',
            'schemaVersion' => 1,
            'content' => $content,
        ];
    }
}
