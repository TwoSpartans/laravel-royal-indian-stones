<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Faq;
use App\Models\Product;
use App\Models\SampleSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TradeTermsTest extends TestCase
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

    public function test_contact_shows_the_terms_and_hides_rows_without_a_value(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('10 am to 7 pm, Indian Standard Time (IST)')
            ->assertSee('We usually reply in 1-2 working days.');

        CompanySetting::current()->fill(['contact_hours' => null, 'reply_time' => null])->save();

        $this->get('/contact')->assertOk()
            ->assertSee('id="trade-terms"', false)
            ->assertSee('One 20 ft container, about 27 tons')
            ->assertSee('Mundra, India. Other ports on request.')
            ->assertDontSee('<strong>Hours</strong>', false)
            ->assertDontSee('<strong>Reply time</strong>', false)
            ->assertDontSee('<strong>Map</strong>', false);
    }

    public function test_an_administrator_changes_a_term_once_for_the_whole_website(): void
    {
        $category = Category::query()->create(['name' => 'Sandstone', 'slug' => 'sandstone', 'position' => 0]);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Agra Red', 'slug' => 'agra-red', 'finishes' => ['Honed'], 'applications' => [], 'is_published' => true]);
        Faq::query()->create(['question' => 'Which port?', 'answer' => '<p>{port}. {minimum_order}.</p>', 'position' => 0]);

        $this->actingAs(User::factory()->create())->put('/admin/company', $this->details([
            'port' => 'Pipavav <India>.',
            'minimum_order' => 'Two containers',
            'phone' => '+91 (0) 12345 67890',
            'contact_hours' => 'Monday to Friday (IST)',
            'map_url' => 'https://maps.example.com/jodhpur',
            'reply_time' => 'within a day.',
        ]))->assertRedirect('/admin/company')->assertSessionHasNoErrors();

        $this->get('/contact')->assertOk()
            ->assertSee('Pipavav <India>.')
            ->assertSee('Monday to Friday (IST)')
            ->assertSee('We usually reply within a day.')
            ->assertSee('href="https://maps.example.com/jodhpur"', false)
            ->assertSee('href="tel:+9101234567890"', false)
            ->assertSee('href="https://wa.me/9101234567890"', false);
        $this->get('/faq')->assertOk()->assertSee('<p>Pipavav &lt;India&gt;. Two containers.</p>', false);
        $this->get('/agra-red')->assertOk()->assertSee('Two containers')->assertSee(route('contact').'#trade-terms', false);
        $this->get('/sandstone')->assertOk()->assertSee('Two containers');
    }

    public function test_contact_and_faq_show_the_sample_terms_from_the_sample_shop(): void
    {
        $faq = Faq::query()->create(['question' => 'Do you arrange for samples ?', 'answer' => '<p>Yes. A standard sample is 10 × 10 cm and costs USD 100, with each additional sample at USD 50. Shipping is free to the countries listed at checkout. Samples are dispatched in 5–7 working days and are non-refundable.</p>', 'position' => 0]);
        $this->artisan('content:link-faq-terms')
            ->expectsConfirmation('Have you made a database backup, and do you want to save these 1 changes?', 'yes')
            ->assertSuccessful();
        $this->assertSame('<p>Yes. {samples}.</p>', $faq->refresh()->answer);

        $settings = SampleSetting::current();
        $settings->fill(['standard_sample_dimensions' => '15 × 15 cm', 'standard_first_price' => 100, 'standard_additional_price' => 50, 'shipping_is_free' => true])->save();
        $terms = 'A standard sample is 15 × 15 cm and costs USD 100, with each additional sample at USD 50. Shipping is free to the countries listed at checkout. Dispatched in 5–7 working days. Sample orders are non-refundable.';
        $this->get('/contact')->assertOk()->assertSee($terms);
        $this->get('/faq')->assertOk()->assertSee('<p>Yes. '.$terms.'</p>', false);

        $settings->fill(['standard_sample_dimensions' => '20 × 20 cm', 'shipping_is_free' => false, 'shipping_amount' => 35.5, 'dispatch_time' => null, 'refund_note' => null])->save();
        $this->get('/faq')->assertOk()->assertSee('<p>Yes. A standard sample is 20 × 20 cm and costs USD 100, with each additional sample at USD 50. Shipping is USD 35.50 per order.</p>', false);
    }

    public function test_a_registration_is_shown_only_when_it_has_a_number(): void
    {
        $this->get('/aboutus')->assertOk()
            ->assertSeeText('Registered Indian exporter: IEC 1309006687 · GST 08ASYPP8166A1Z4')
            ->assertSee('<td>We are registered to export from India</td><td>1309006687</td>', false)
            ->assertDontSee('CAPEXIL');

        $this->actingAs(User::factory()->create())->put('/admin/company', $this->details(['registrations' => [
            ['name' => 'IEC (Importer Exporter Code)', 'meaning' => 'We are registered to export from India', 'number' => ''],
            ['name' => 'CAPEXIL', 'meaning' => 'We are registered with this export promotion council', 'number' => 'EXAMPLE-1'],
            ['name' => '', 'meaning' => '', 'number' => ''],
        ]]))->assertSessionHasNoErrors();

        $this->assertCount(2, CompanySetting::current()->registrations);
        foreach (['/aboutus', '/contact'] as $page) {
            $this->get($page)->assertOk()->assertSeeText('Registered Indian exporter: CAPEXIL EXAMPLE-1')->assertDontSee('1309006687')->assertDontSee('08ASYPP8166A1Z4');
        }
        $this->get('/admin/company')->assertOk()->assertSee('IEC (Importer Exporter Code)');
    }

    public function test_the_registrations_disappear_when_none_has_a_number(): void
    {
        CompanySetting::current()->fill(['registrations' => [['name' => 'GST', 'meaning' => '', 'number' => '']]])->save();

        $this->get('/aboutus')->assertOk()->assertDontSee('Company registrations')->assertDontSee('Registered Indian exporter:');
    }

    #[DataProvider('wrongDetails')]
    public function test_wrong_company_details_are_not_saved(string $field, mixed $value, ?string $error = null): void
    {
        $this->actingAs(User::factory()->create())->put('/admin/company', $this->details([$field => $value]))->assertSessionHasErrors($error ?? $field);

        $this->assertDatabaseEmpty('company_settings');
    }

    /**
     * @return array<string, array{0: string, 1: mixed, 2?: string}>
     */
    public static function wrongDetails(): array
    {
        return [
            'empty minimum order' => ['minimum_order', ''],
            'unsafe map link' => ['map_url', 'javascript:alert(1)'],
            'phone without a country code' => ['phone', '876 987 3114'],
            'registration number without a name' => ['registrations', [['name' => '', 'meaning' => '', 'number' => '123']], 'registrations.0.name'],
        ];
    }

    public function test_only_administrators_can_open_or_save_company_details(): void
    {
        $this->get('/admin/company')->assertRedirect('/admin/login');
        $this->put('/admin/company', $this->details())->assertRedirect('/admin/login');

        $member = User::factory()->create(['is_site_admin' => false]);
        $this->actingAs($member)->get('/admin/company')->assertForbidden();
        $this->actingAs($member)->put('/admin/company', $this->details())->assertForbidden();
        $this->assertDatabaseEmpty('company_settings');

        $this->actingAs(User::factory()->create())->get('/admin/company')->assertOk()->assertSee('One 20 ft container, about 27 tons');
    }

    public function test_faq_answers_are_linked_only_after_a_backup_is_confirmed_and_can_be_put_back(): void
    {
        $old = "<p>The raw material is available ex-stock, time required for processing and delivery to port is 3- 4\n weeks after receipt of a confirmed order or L/C for standard sizes, shipping time is actual as per vessel\n planning. We suggest transit insurance.</p>";
        $faq = Faq::query()->create(['question' => 'What are the Delivery terms ?', 'answer' => $old, 'position' => 0]);
        $question = 'Have you made a database backup, and do you want to save these 1 changes?';

        $this->artisan('content:link-faq-terms', ['--dry-run' => true])->expectsOutputToContain('{time_to_port}')->assertSuccessful();
        $this->artisan('content:link-faq-terms')->expectsConfirmation($question, 'no')->assertFailed();
        $this->assertSame($old, $faq->refresh()->answer);

        $this->artisan('content:link-faq-terms')->expectsConfirmation($question, 'yes')->assertSuccessful();
        $this->get('/faq')->assertOk()->assertSee('<p>The raw material is available ex-stock, time to port is 3-4 weeks after a confirmed order or letter of credit, for standard sizes, shipping time is actual as per vessel planning. Port of shipment: Mundra, India. Other ports on request. We suggest transit insurance.</p>', false);
        $this->artisan('content:link-faq-terms')->expectsOutputToContain('Nothing to correct.')->assertSuccessful();

        $this->artisan('content:link-faq-terms', ['--restore' => $this->undoFile()])->assertSuccessful();
        $this->assertSame($old, $faq->refresh()->answer);
    }

    public function test_an_answer_with_other_wording_is_reported_and_left_alone(): void
    {
        $faq = Faq::query()->create(['question' => 'Minimum Order Quantity ?', 'answer' => '<p>Please ask us.</p>', 'position' => 0]);

        $this->artisan('content:link-faq-terms')
            ->expectsOutputToContain('the text for {minimum_order} was not found')
            ->assertSuccessful();

        $this->assertSame('<p>Please ask us.</p>', $faq->refresh()->answer);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function details(array $changes = []): array
    {
        return [...CompanySetting::defaults(), ...$changes];
    }

    private function undoFile(): string
    {
        return storage_path('app/private/content-fixes/faq-terms-20261225-120000.json');
    }
}
