<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StoneDetailsTest extends TestCase
{
    use RefreshDatabase;

    private const CONFIRM = 'Have you made a database backup, and do you want to save these %d changes?';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-26 12:00:00');
    }

    protected function tearDown(): void
    {
        File::delete($this->undoFile());
        parent::tearDown();
    }

    public function test_the_finish_list_feeds_the_specification_the_text_and_the_cards(): void
    {
        $stone = $this->stone('agra-red', ['Honed', 'Polished', 'Flamed'], 'Offered in finishes like {finishes}.');
        $this->stone('jodhpur-pink', ['Natural', 'Sawn', 'Tumbled']);
        $stone->specs()->createMany([
            ['label' => 'Color', 'value' => 'Red', 'position' => 0],
            ['label' => 'Finish', 'value' => 'Brushed', 'position' => 1],
        ]);

        $this->get('/agra-red')->assertOk()
            ->assertSeeInOrder(['<dt>Colour</dt>', '<dd>Red</dd>', '<dt>Finishes</dt>', '<dd>Honed, Polished, Flamed</dd>'], false)
            ->assertSee('Offered in finishes like Honed, Polished and Flamed.')
            ->assertSee('Red · Natural, Sawn, Tumbled')
            ->assertDontSee('Brushed');
        $this->get('/sandstone')->assertOk()->assertSee('Red · Honed, Polished, Flamed');
    }

    public function test_the_editor_reports_finishes_that_only_the_text_names(): void
    {
        $stone = $this->stone('agra-red', ['Honed'], 'Offered in finishes like Honed and Polished.');

        $this->actingAs(User::factory()->create())->get('/admin/products/'.$stone->id.'/edit')->assertOk()
            ->assertSee('Only in the page text: Polished.')
            ->assertDontSee('Only in the finish list');
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('refusedStoneChanges')]
    public function test_a_stone_is_not_saved_with_a_detail_that_would_be_wrong_on_the_page(array $changes, string $field): void
    {
        $stone = $this->stone('agra-red', ['Honed']);

        $this->actingAs(User::factory()->create())
            ->put('/admin/products/'.$stone->id, $this->form($stone, $changes))
            ->assertSessionHasErrors($field);

        $this->assertSame(['Honed'], $stone->refresh()->finishes);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedStoneChanges(): array
    {
        return [
            'a second finish list' => [['specs' => [['label' => ' FINISH ', 'value' => 'Polished']]], 'specs.0.label'],
            'text that shows an empty finish list' => [['finishes_text' => '', 'application' => 'Finishes like {finishes}.'], 'finishes_text'],
        ];
    }

    public function test_only_texts_that_agree_with_the_finish_list_are_linked_and_the_others_are_reported(): void
    {
        $same = 'Offered in finishes like Bush-Hammered, Hand Tumbled, Sandblasted and Honed. Ask us.';
        $agreeing = $this->stone('agra-red', ['Honed', 'Sandblast', 'Bush Hammered', 'Tumbled'], $same);
        $differing = $this->stone('jodhpur-pink', ['Honed', 'Natural'], 'Offered in finishes like Honed and Polished.');

        $this->artisan('content:link-finishes', ['--dry-run' => true])
            ->expectsOutputToContain('1 in sandstone: Only in the finish list: Natural. Only in the page text: Polished. Stones: jodhpur-pink')
            ->expectsOutputToContain('1 fields would change. Nothing was saved.')
            ->assertSuccessful();
        $this->assertSame($same, $agreeing->refresh()->application);

        $this->artisan('content:link-finishes')->expectsConfirmation(sprintf(self::CONFIRM, 1), 'yes')->assertSuccessful();
        $this->assertSame('Offered in finishes like {finishes}. Ask us.', $agreeing->refresh()->application);
        $this->assertSame('Offered in finishes like Honed and Polished.', $differing->refresh()->application);
        $this->assertSame(['Honed', 'Natural'], $differing->finishes);

        $this->artisan('content:link-finishes', ['--restore' => $this->undoFile()])->assertSuccessful();
        $this->assertSame($same, $agreeing->refresh()->application);
    }

    /**
     * @param  list<string>  $finishes
     */
    #[DataProvider('decisions')]
    public function test_a_decision_settles_the_stones_of_one_category(string $use, array $finishes, int $changes): void
    {
        $stone = $this->stone('agra-red', ['Honed', 'Natural'], 'Offered in finishes like polished and Honed.');
        $other = $this->stone('makrana', ['Honed'], 'Offered in finishes like Polished.', 'marble');

        $this->artisan('content:link-finishes', ['--category' => 'sandstone', '--use' => $use])
            ->expectsConfirmation(sprintf(self::CONFIRM, $changes), 'yes')
            ->assertSuccessful();

        $this->assertSame($finishes, $stone->refresh()->finishes);
        $this->assertSame('Offered in finishes like {finishes}.', $stone->application);
        $this->assertSame(['Honed'], $other->refresh()->finishes);
        $this->assertSame('Offered in finishes like Polished.', $other->application);
    }

    /**
     * @return array<string, array{string, list<string>, int}>
     */
    public static function decisions(): array
    {
        return [
            'the list is right' => ['list', ['Honed', 'Natural'], 1],
            'the text is right' => ['text', ['Polished', 'Honed'], 2],
            'both are right' => ['both', ['Honed', 'Natural', 'Polished'], 2],
        ];
    }

    public function test_edge_finishes_and_general_advice_are_not_read_as_a_finish_list(): void
    {
        $text = 'The edge finish, including sawn and beveled, matters. We offer finishes including natural, and can be cut to size.';
        $stone = $this->stone('agra-red', ['Honed'], $text);

        $this->artisan('content:link-finishes', ['--use' => 'both'])->expectsOutputToContain('Nothing to correct.')->assertSuccessful();

        $this->assertSame($text, $stone->refresh()->application);
    }

    public function test_a_mistyped_option_changes_nothing(): void
    {
        $this->artisan('content:link-finishes', ['--use' => 'mine'])->assertFailed();
        $this->artisan('content:link-finishes', ['--category' => 'granit'])->assertFailed();
    }

    /**
     * @param  list<string>  $finishes
     */
    private function stone(string $slug, array $finishes, string $application = '', string $category = 'sandstone'): Product
    {
        return Product::query()->create([
            'category_id' => Category::query()->firstOrCreate(['slug' => $category], ['name' => ucfirst($category), 'position' => 0])->id,
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'color' => 'Red',
            'finishes' => $finishes,
            'applications' => ['Paving'],
            'application' => $application,
            'is_published' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function form(Product $stone, array $changes = []): array
    {
        return [
            'name' => $stone->name,
            'slug' => $stone->slug,
            'category_id' => $stone->category_id,
            'finishes_text' => implode(', ', $stone->finishes),
            'is_published' => '1',
            ...$changes,
        ];
    }

    private function undoFile(): string
    {
        return storage_path('app/private/content-fixes/finishes-20261226-120000.json');
    }
}
