<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Faq;
use App\Models\JournalMedia;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostDraft;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FixAuditTextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-25 12:00:00');
    }

    protected function tearDown(): void
    {
        File::delete($this->undoFile());
        parent::tearDown();
    }

    public function test_a_dry_run_lists_old_and_new_text_and_saves_nothing(): void
    {
        $product = $this->cobbles();

        $this->artisan('content:fix-audit-text', ['--dry-run' => true])
            ->expectsOutputToContain('old: Automn Brown Cobbles')
            ->expectsOutputToContain('new: Autumn Brown Cobbles')
            ->assertSuccessful();

        $this->assertSame('Automn Brown Cobbles', $product->refresh()->name);
        $this->assertFileDoesNotExist($this->undoFile());
    }

    public function test_nothing_is_saved_until_a_backup_is_confirmed(): void
    {
        $product = $this->cobbles();

        $this->artisan('content:fix-audit-text')
            ->expectsConfirmation('Have you made a database backup, and do you want to save these 2 changes?', 'no')
            ->assertFailed();

        $this->assertSame('Automn Brown Cobbles', $product->refresh()->name);
    }

    public function test_a_stone_name_is_corrected_while_its_address_and_file_names_stay(): void
    {
        $product = $this->cobbles();
        $image = $product->images()->create(['path' => 'assets/img/automn-brown.jpg', 'alt' => 'automn brown sandstone circle', 'position' => 0]);
        $page = Page::query()->create([
            'slug' => 'packaging-type-cobbles',
            'title' => 'Cobbles',
            'body' => '<a href="/granite-south-indian-tumkur-porphery"><img src="/assets/img/automn-brown.jpg" alt="automn-brown-cobbles"></a> Tumkur Porphery, see https://example.com/porphery',
        ]);

        $this->applyCorrections(4);

        $product->refresh();
        $this->assertSame('Autumn Brown Cobbles', $product->name);
        $this->assertSame('Autumn Brown', $product->color);
        $this->assertSame('stone-cobbles-autumn-brown-sandstone', $product->slug);
        $this->assertSame('assets/img/automn-brown.jpg', $image->refresh()->path);
        $this->assertSame('autumn brown sandstone circle', $image->alt);
        $this->assertSame(
            '<a href="/granite-south-indian-tumkur-porphery"><img src="/assets/img/automn-brown.jpg" alt="autumn-brown-cobbles"></a> Tumkur Porphyry, see https://example.com/porphery',
            $page->refresh()->body,
        );
    }

    #[DataProvider('faqAnswers')]
    public function test_faq_mistakes_are_corrected(string $wrong, string $right): void
    {
        $faq = Faq::query()->create(['question' => 'Question', 'answer' => $wrong, 'position' => 0]);

        $this->applyCorrections(1);

        $this->assertSame($right, $faq->refresh()->answer);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function faqAnswers(): array
    {
        return [
            'container length' => ['A 27 ft long container takes about 27 boxes of', 'A 20 ft long container takes about 27 boxes of'],
            'whichever' => ['we will gladly use which so ever you prefer', 'we will gladly use whichever you prefer'],
            'proforma over a line break' => ["50% of the performa\n invoice value", "50% of the proforma\n invoice value"],
            'against' => ['50% payment againt scan copy', '50% payment against scan copy'],
            'dispatched' => ['All products dispatches from our workshop', 'All products dispatched from our workshop'],
            'details' => ['about your company detail to for further business', 'about your company details for further business'],
        ];
    }

    public function test_claims_of_certification_are_removed_from_company_pages(): void
    {
        $about = Page::query()->create(['slug' => 'aboutus', 'title' => 'About', 'body' => "has grown to become India's largest professional certified manufacturer, exporter, importer"]);
        $quality = Page::query()->create(['slug' => 'quality-control', 'title' => 'Quality', 'body' => "where product improvement and\n certification jobs are carried out"]);

        $this->applyCorrections(2);

        $this->assertSame('has grown to become a registered Indian exporter, manufacturer, importer', $about->refresh()->body);
        $this->assertSame("where product improvement\n jobs are carried out", $quality->refresh()->body);
    }

    public function test_photo_descriptions_are_replaced_in_the_cover_the_article_and_its_draft(): void
    {
        $photo = JournalMedia::query()->create(['path' => 'storage/journal/15/photo-sb0cakd4.webp', 'alt' => 'asdfasdf', 'width' => 960, 'height' => 960]);
        $document = ['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['mediaId' => $photo->id, 'alt' => 'asdfasdf', 'decorative' => false]]]];
        $post = $this->article([
            'image' => 'storage/journal/15/photo-gkk0pgif.jpg',
            'featured_image_alt' => 'asdasd',
            'body_document' => $document,
        ]);
        $draft = PostDraft::query()->create(['post_id' => $post->id, 'document' => $document, 'title' => 'Note', 'slug' => 'note', 'excerpt' => '', 'tags' => []]);

        $this->applyCorrections(4);

        $post->refresh();
        $cabinet = 'Carved cabinet with pierced floral doors in a sunlit room';
        $this->assertSame('Large red stone fort on a hill, seen from below', $post->featured_image_alt);
        $this->assertSame($cabinet, $post->body_document['content'][0]['attrs']['alt']);
        $this->assertSame($cabinet, $draft->refresh()->document['content'][0]['attrs']['alt']);
        $this->assertSame($cabinet, $photo->refresh()->alt);
        $this->assertSame(3, $post->lock_version);
    }

    public function test_a_wrong_description_on_an_unknown_photo_is_reported_and_kept(): void
    {
        $post = $this->article(['image' => 'storage/journal/9/photo-other.jpg', 'featured_image_alt' => 'asdasd']);

        $this->artisan('content:fix-audit-text', ['--dry-run' => true])
            ->expectsOutputToContain('Not changed, needs a person: Post #'.$post->id)
            ->assertSuccessful();
    }

    public function test_the_agra_guide_text_and_apostrophe_are_corrected_and_links_stay(): void
    {
        $post = $this->article([
            'body_document' => ['type' => 'doc', 'content' => [
                ['type' => 'image', 'attrs' => ['mediaId' => null, 'alt' => 'Humayun&#039;s Tomb', 'decorative' => false]],
                ['type' => 'paragraph', 'content' => [[
                    'type' => 'text',
                    'text' => 'Subject to Availibility. Potential applications include carved jail screens',
                    'marks' => [['type' => 'link', 'attrs' => ['href' => '/granite-south-indian-tumkur-porphery']]],
                ]]],
            ]],
        ]);

        $this->applyCorrections(1);

        $content = $post->refresh()->body_document['content'];
        $this->assertSame("Humayun's Tomb", $content[0]['attrs']['alt']);
        $this->assertSame('Subject to Availability. Potential applications include carved jali screens', $content[1]['content'][0]['text']);
        $this->assertSame('/granite-south-indian-tumkur-porphery', $content[1]['content'][0]['marks'][0]['attrs']['href']);
    }

    public function test_a_second_run_finds_nothing(): void
    {
        $this->cobbles();
        $this->applyCorrections(2);

        $this->artisan('content:fix-audit-text')->expectsOutputToContain('Nothing to correct.')->assertSuccessful();
    }

    public function test_the_undo_file_puts_old_text_back_except_where_somebody_edited_later(): void
    {
        $product = $this->cobbles();
        $post = $this->article(['body_document' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Automn colours']]]]]]);
        $this->applyCorrections(3);
        $product->refresh()->update(['name' => 'Autumn Brown Setts']);

        $this->artisan('content:fix-audit-text', ['--restore' => $this->undoFile()])
            ->expectsOutputToContain('Left alone, because it was edited later')
            ->expectsOutputToContain('2 fields put back.')
            ->assertSuccessful();

        $product->refresh();
        $this->assertSame('Autumn Brown Setts', $product->name);
        $this->assertSame('Automn Brown', $product->color);
        $this->assertSame('Automn colours', $post->refresh()->body_document['content'][0]['content'][0]['text']);
    }

    private function applyCorrections(int $count): void
    {
        $this->artisan('content:fix-audit-text')
            ->expectsConfirmation('Have you made a database backup, and do you want to save these '.$count.' changes?', 'yes')
            ->assertSuccessful();
    }

    private function undoFile(): string
    {
        return storage_path('app/private/content-fixes/audit-20261225-120000.json');
    }

    private function cobbles(): Product
    {
        $category = Category::query()->create(['name' => 'Cobbles', 'slug' => 'stone-cobbles']);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Automn Brown Cobbles',
            'slug' => 'stone-cobbles-autumn-brown-sandstone',
            'color' => 'Automn Brown',
            'finishes' => [],
            'applications' => [],
            'is_published' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function article(array $attributes): Post
    {
        return Post::query()->create($attributes + [
            'slug' => 'note',
            'title' => 'Note',
            'body' => '',
            'content_source' => 'studio',
            'status' => 'published',
            'is_published' => true,
            'lock_version' => 1,
        ]);
    }
}
