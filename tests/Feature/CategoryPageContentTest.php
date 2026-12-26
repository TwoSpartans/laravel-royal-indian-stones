<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CategoryPageContentTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_a_category_page_compares_its_stones_and_answers_questions(): void
    {
        $category = $this->sandstone([
            'heading' => 'Indian Sandstone Slabs',
            'introduction' => "Our range has {stone_count} stones.\n\nPort: {port}.",
            'show_comparison' => true,
            'questions' => [['question' => 'How much fits?', 'answer' => '{container_quantity}.']],
        ]);
        $this->stone($category, 'Agra Red', ['finishes' => ['Honed'], 'thickness' => '20 mm', 'water_absorption' => '2.1%', 'test_standard' => 'EN 1936'], 'Tiles');
        $this->stone($category, 'Fossil Mint', ['finishes' => ['Natural', 'Sawn']], 'Tiles');
        $this->stone($category, 'Hidden Grey', ['is_published' => false], 'Tiles');
        CompanySetting::current()->fill(['container_quantity' => 'About 100 m² <approx>.'])->save();

        $this->get('/sandstone')->assertOk()
            ->assertSee('<h1>Indian Sandstone Slabs</h1>', false)
            ->assertSee('<p>Our range has 2 stones.</p>', false)
            ->assertSee('<p>Port: Mundra, India. Other ports on request.</p>', false)
            ->assertSeeInOrder(['Compare the stones', '<dt>Offered In, all stones</dt><dd>Tiles</dd>', '<th scope="col">Finishes</th>', '<th scope="col">Thickness</th>', 'Agra Red</a></th>', '<td>20 mm</td>', 'Fossil Mint</a></th>', '<td>Natural, Sawn</td>', '<td>Ask us</td>'], false)
            ->assertDontSee('<th scope="col">Offered In</th>', false)
            ->assertSee('<th scope="col">Water absorption</th>', false)
            ->assertDontSee('<th scope="col">Density</th>', false)
            ->assertDontSee('Test standard')
            ->assertSeeInOrder(['<h3>How much fits?</h3>', '<p>About 100 m² &lt;approx&gt;.</p>'], false)
            ->assertDontSee('Hidden Grey');
    }

    public function test_a_category_without_page_text_keeps_its_name_and_short_description(): void
    {
        $category = $this->sandstone(['description' => 'Short line.']);
        $this->stone($category, 'Agra Red');
        $this->stone($category, 'Fossil Mint');

        $this->get('/sandstone')->assertOk()
            ->assertSee('<h1>Sandstone</h1>', false)
            ->assertSee('<p>Short line.</p>', false)
            ->assertDontSee('Compare the stones')
            ->assertDontSee('Questions from buyers');
    }

    public function test_an_administrator_edits_the_page_text_and_empty_question_rows_are_dropped(): void
    {
        $category = $this->sandstone();

        $this->actingAs(User::factory()->create())->put('/admin/categories/'.$category->id, [
            'name' => 'Sandstone',
            'slug' => 'sandstone',
            'heading' => 'Indian Sandstone',
            'show_comparison' => '1',
            'questions' => [
                ['question' => '', 'answer' => ''],
                ['question' => 'Can I get a sample?', 'answer' => 'Yes. {samples}.'],
            ],
        ])->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('Indian Sandstone', $category->heading);
        $this->assertTrue($category->show_comparison);
        $this->assertSame([['question' => 'Can I get a sample?', 'answer' => 'Yes. {samples}.']], $category->questions);
        $this->get('/admin/categories/'.$category->id.'/edit')->assertOk()->assertSee('Can I get a sample?')->assertSee('name="questions[2][question]"', false);
    }

    public function test_a_question_without_an_answer_is_refused(): void
    {
        $category = $this->sandstone();

        $this->actingAs(User::factory()->create())
            ->put('/admin/categories/'.$category->id, ['name' => 'Sandstone', 'slug' => 'sandstone', 'questions' => [['question' => 'Can I get a sample?', 'answer' => '']]])
            ->assertSessionHasErrors('questions.0.answer');

        $this->assertNull($category->refresh()->questions);
    }

    public function test_the_approved_sandstone_text_is_added_after_a_backup_and_can_be_taken_back(): void
    {
        $category = $this->sandstone(['introduction' => 'An older introduction.']);
        $this->stone($category, 'Agra Red');
        $question = 'Have you made a database backup, and do you want to save these 4 changes?';

        $this->artisan('content:add-category-text', ['--dry-run' => true])
            ->expectsOutputToContain('old: An older introduction.')
            ->expectsOutputToContain('4 fields would change. Nothing was saved.')
            ->assertSuccessful();
        $this->artisan('content:add-category-text')->expectsConfirmation($question, 'no')->assertFailed();
        $this->assertSame('An older introduction.', $category->refresh()->introduction);

        $this->artisan('content:add-category-text')->expectsConfirmation($question, 'yes')->assertSuccessful();
        $this->get('/sandstone')->assertOk()
            ->assertSee('Indian Sandstone Slabs, Tiles and Paving')
            ->assertSee('Our range has 1 stones', false)
            ->assertSee('About 975 m² at 7-15 mm thick')
            ->assertSee('Yes. A standard sample is 15 × 15 cm');
        $this->artisan('content:add-category-text')->expectsOutputToContain('Nothing to correct.')->assertSuccessful();

        $this->artisan('content:add-category-text', ['--restore' => $this->undoFile()])->assertSuccessful();
        $category->refresh();
        $this->assertSame('An older introduction.', $category->introduction);
        $this->assertNull($category->heading);
        $this->assertNull($category->questions);
        $this->assertFalse($category->show_comparison);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function sandstone(array $details = []): Category
    {
        return Category::query()->create(['name' => 'Sandstone', 'slug' => 'sandstone', 'position' => 0, ...$details]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function stone(Category $category, string $name, array $details = [], ?string $offeredIn = null): Product
    {
        $stone = $category->products()->create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'color' => $name.' colour',
            'finishes' => ['Honed'],
            'applications' => ['Paving'],
            'is_published' => true,
            ...$details,
        ]);
        if ($offeredIn !== null) {
            $stone->specs()->create(['label' => 'Offered In', 'value' => $offeredIn, 'position' => 0]);
        }

        return $stone;
    }

    private function undoFile(): string
    {
        return storage_path('app/private/content-fixes/category-text-20261226-120000.json');
    }
}
