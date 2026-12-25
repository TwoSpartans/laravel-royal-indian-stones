<?php

namespace Tests\Feature;

use App\Mail\EnquiryBuyerReceived;
use App\Mail\EnquiryReceived;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuoteRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        $this->travelTo('2026-12-25 12:00:00');
    }

    #[DataProvider('quoteLabels')]
    public function test_a_category_page_offers_a_quote_at_the_top_and_after_the_list(string $name, string $label): void
    {
        $category = Category::query()->create(['name' => $name, 'slug' => 'stone-range', 'position' => 0]);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Agra Red', 'slug' => 'agra-red', 'finishes' => ['Honed'], 'applications' => [], 'is_published' => true]);

        $page = $this->get('/stone-range')->assertOk()
            ->assertSeeInOrder([$label, 'Agra Red', $label])
            ->assertSee('Minimum order:');

        $this->assertSame(2, substr_count($page->getContent(), 'href="'.e(route('contact', ['category' => 'stone-range'])).'" data-track="quote_click"'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function quoteLabels(): array
    {
        return [
            'single stone' => ['Sandstone', 'Get a sandstone quote'],
            'vowel' => ['Onyx', 'Get an onyx quote'],
            'plural' => ['Stone chips', 'Get a quote for stone chips'],
        ];
    }

    public function test_the_contact_form_opens_with_the_chosen_category_or_stone(): void
    {
        $category = Category::query()->create(['name' => 'Sandstone', 'slug' => 'sandstone', 'position' => 0]);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Agra Red', 'slug' => 'agra-red', 'finishes' => ['Honed'], 'applications' => [], 'is_published' => true]);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Secret Stone', 'slug' => 'secret-stone', 'finishes' => ['Honed'], 'applications' => [], 'is_published' => false]);

        $this->get('/contact?category=sandstone')->assertOk()->assertSee('value="Sandstone"', false)->assertDontSee('name="subject"', false);
        $this->get('/contact?product=agra-red&category=sandstone')->assertOk()->assertSee('value="Agra Red"', false);
        $this->get('/contact?product=secret-stone')->assertOk()->assertDontSee('Secret Stone');
        $this->get('/contact?category[]=sandstone&project[]=x')->assertOk()->assertDontSee('Enquiring about');
    }

    #[DataProvider('subjects')]
    public function test_the_subject_is_written_from_what_the_buyer_asks_about(array $fields, string $subject): void
    {
        $this->sendQuote($fields)->assertOk();

        $this->assertSame($subject, Enquiry::query()->sole()->subject);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function subjects(): array
    {
        return [
            'stone' => [['product' => 'Agra Red', 'project' => 'Hotel'], 'Quotation: Agra Red'],
            'project' => [['project' => 'Hotel facade'], 'Project enquiry: Hotel facade'],
            'nothing chosen' => [[], 'Natural stone quotation'],
        ];
    }

    public function test_a_quote_request_is_saved_and_confirmed_on_screen_and_by_email(): void
    {
        CompanySetting::current()->fill(['reply_time' => 'within two working days'])->save();

        $response = $this->sendQuote([
            'company_name' => 'Sharma Stone',
            'phone' => '+44 20 7946 0000',
            'product' => 'Agra Red',
            'target_date' => '2027-02-01',
            'attachments' => [UploadedFile::fake()->create('plan.pdf', 120, 'application/pdf')],
        ])->assertOk();

        $enquiry = Enquiry::query()->sole();
        $this->assertSame('Sharma Stone', $enquiry->company_name);
        $this->assertSame('+44 20 7946 0000', $enquiry->phone);
        $this->assertSame('2027-02-01', $enquiry->target_date->toDateString());
        $response->assertJsonPath('message', 'Thank you. We have received your enquiry. Your reference is '.$enquiry->reference.'. We will reply to asha@example.com. We usually reply within two working days.');

        Mail::assertSent(EnquiryBuyerReceived::class, function (EnquiryBuyerReceived $mail) use ($enquiry): bool {
            $mail->assertSeeInText($enquiry->reference)->assertSeeInText('Date needed: 1 February 2027')->assertSeeInText('Files: plan.pdf')->assertSeeInText('We usually reply within two working days.');

            return $mail->hasTo('asha@example.com');
        });
        Mail::assertSent(EnquiryReceived::class, function (EnquiryReceived $mail): bool {
            $mail->assertSeeInText('Company: Sharma Stone')->assertSeeInText('Phone or WhatsApp: +44 20 7946 0000');

            return $mail->hasTo(config('mail.enquiry_address'));
        });
    }

    public function test_files_stay_in_private_storage_and_only_administrators_can_download_them(): void
    {
        $this->sendQuote(['attachments' => [UploadedFile::fake()->create('plan.pdf', 120, 'application/pdf')]])->assertOk();
        $enquiry = Enquiry::query()->sole();
        $file = $enquiry->attachments()->sole();
        $address = route('admin.enquiries.attachments.download', [$enquiry, $file]);

        Storage::disk('local')->assertExists($file->path);
        $this->get($address)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['is_site_admin' => false]))->get($address)->assertForbidden();

        $admin = User::factory()->create();
        $this->actingAs($admin)->get(route('admin.enquiries.show', $enquiry))->assertOk()->assertSee('plan.pdf');
        $this->actingAs($admin)->get($address)->assertOk()->assertDownload('plan.pdf');

        $other = Enquiry::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com', 'subject' => 'Marble', 'message' => 'Marble slabs.', 'inquiry_type' => 'contact']);
        $this->actingAs($admin)->get(route('admin.enquiries.attachments.download', [$other, $file]))->assertNotFound();
    }

    #[DataProvider('refusedFields')]
    public function test_wrong_details_are_refused_with_a_clear_message(array $fields, string $message): void
    {
        $this->sendQuote($fields)->assertUnprocessable()->assertJson(['ok' => false, 'message' => $message]);

        $this->assertDatabaseEmpty('enquiries');
        $this->assertSame([], Storage::disk('local')->allFiles());
        Mail::assertNothingSent();
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedFields(): array
    {
        $types = 'Please attach JPG, PNG, WebP, PDF, Word or Excel files only.';

        return [
            'program file' => [['attachments' => [UploadedFile::fake()->create('tool.php', 5, 'text/x-php')]], $types],
            'renamed program file' => [['attachments' => [new UploadedFile(__FILE__, 'plan.pdf', 'application/pdf', null, true)]], $types],
            'wrong ending' => [['attachments' => [UploadedFile::fake()->create('plan.html', 5, 'application/pdf')]], $types],
            'large file' => [['attachments' => [UploadedFile::fake()->create('plan.pdf', 8193, 'application/pdf')]], 'Each file must be 8 MB or smaller.'],
            'too many files' => [['attachments' => array_fill(0, 6, UploadedFile::fake()->create('plan.pdf', 1, 'application/pdf'))], 'You can attach up to 5 files.'],
            'past date' => [['target_date' => '2026-12-01'], 'Please choose a date from today onwards.'],
            'phone without a number' => [['phone' => 'call me'], 'Please enter a full phone or WhatsApp number with the country code.'],
            'email address' => [['email' => 'asha'], 'Please enter a valid email address.'],
            'second line in the company' => [['company_name' => "Sharma\nBcc: x@example.com"], 'Please use a single line for the company field.'],
            'hidden trap field' => [['website' => 'https://example.com'], 'Please leave the website field empty.'],
        ];
    }

    public function test_repeated_requests_are_limited(): void
    {
        $this->sendQuote()->assertOk();
        $this->sendQuote()->assertTooManyRequests()->assertHeader('Retry-After');

        for ($sent = 1; $sent < 10; $sent++) {
            $this->travel(31)->seconds();
            $this->sendQuote()->assertOk();
        }
        $this->travel(31)->seconds();
        $this->sendQuote()->assertTooManyRequests();
        $this->assertDatabaseCount('enquiries', 10);

        $this->travel(1)->hours();
        $this->sendQuote()->assertOk();
    }

    public function test_nothing_is_kept_and_the_buyer_is_told_when_a_file_cannot_be_stored(): void
    {
        Storage::shouldReceive('disk->putFileAs')->andReturn(false);
        Storage::shouldReceive('disk->deleteDirectory')->andReturn(true);

        $this->sendQuote(['attachments' => [UploadedFile::fake()->create('plan.pdf', 5, 'application/pdf')]])
            ->assertInternalServerError()
            ->assertJsonPath('ok', false);

        $this->assertDatabaseEmpty('enquiries');
        Mail::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function sendQuote(array $fields = []): TestResponse
    {
        return $this->post('/contact', [
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'message' => 'We need red sandstone for a courtyard.',
            ...$fields,
        ], ['Accept' => 'application/json']);
    }
}
