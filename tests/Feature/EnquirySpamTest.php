<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Mail\EnquiryAdminReceived;
use App\Mail\EnquiryBuyerReceived;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnquirySpamTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $values
     */
    #[DataProvider('spamMessages')]
    public function test_a_message_that_looks_like_spam_is_saved_without_sending_any_email(array $values): void
    {
        Mail::fake();

        $this->postJson('/contact', $this->contactForm($values))
            ->assertOk()
            ->assertJsonPath('message', 'Your enquiry has been received. Thank you for sharing your requirements.');

        $this->assertSame(EnquiryStatus::Spam, Enquiry::query()->sole()->status);
        Mail::assertNothingOutgoing();
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function spamMessages(): array
    {
        return [
            'spam phrase in the message' => [['message' => 'We offer SEO services for your company.']],
            'spam phrase in the subject' => [['subject' => 'Online Casino bonus for you']],
            'link in the name' => [['name' => 'Win now https://prize.example']],
            'html link' => [['message' => 'Please look <a href="https://prize.example">here</a> today.']],
            'forum link' => [['message' => 'Please look [url=https://prize.example]here[/url] today.']],
            'links to three websites' => [['message' => 'See https://one.example/a and www.two.example and http://three.example now.']],
        ];
    }

    /**
     * @param  array<string, string>  $values
     */
    #[DataProvider('genuineMessages')]
    public function test_a_genuine_message_is_emailed_to_the_team_and_the_buyer(array $values): void
    {
        Mail::fake();

        $this->postJson('/contact', $this->contactForm($values))->assertOk();

        $this->assertSame(EnquiryStatus::New, Enquiry::query()->sole()->status);
        Mail::assertSent(EnquiryReceived::class, fn (EnquiryReceived $mail): bool => $mail->hasTo(config('mail.enquiry_address')));
        Mail::assertSent(EnquiryBuyerReceived::class, fn (EnquiryBuyerReceived $mail): bool => $mail->hasTo('asha@example.com'));
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function genuineMessages(): array
    {
        return [
            'plain request' => [[]],
            'word that contains a spam word' => [['message' => 'Our paving specialist needs 200 m2 of sandstone.']],
            'building project words' => [['message' => 'Cladding for a casino hotel and the link building beside it.']],
            'links to two websites' => [['message' => 'Our site is https://studio.example and the look is www.pins.example/42.']],
            'many links to one website' => [['message' => 'Like https://pins.example/1, https://pins.example/2 and https://www.pins.example/3.']],
            'another language' => [['message' => 'Wir benötigen Sandsteinplatten für einen Innenhof in Köln.']],
        ];
    }

    public function test_links_to_our_own_pages_do_not_count_as_spam(): void
    {
        config(['app.url' => 'https://www.royalindianstones.com']);
        Mail::fake();

        $this->postJson('/contact', $this->contactForm([
            'message' => 'Price for https://royalindianstones.com/mint please, like https://one.example and https://two.example.',
        ]))->assertOk();

        $this->assertSame(EnquiryStatus::New, Enquiry::query()->sole()->status);
    }

    public function test_the_team_email_has_a_fixed_subject_and_keeps_the_visitors_subject_in_the_text(): void
    {
        $enquiry = $this->enquiry(['subject' => 'Cheap & fast paving', 'reference' => 'RIS-INQ-2026-00042']);

        $mail = new EnquiryReceived($enquiry);

        $mail->assertHasSubject('New website enquiry RIS-INQ-2026-00042');
        $mail->assertHasReplyTo('asha@example.com');
        $mail->assertSeeInText('Subject: Cheap & fast paving', false);
    }

    public function test_a_bulk_inquiry_that_looks_like_spam_is_saved_without_sending_any_email(): void
    {
        Mail::fake();

        $this->postJson('/inquiries', [
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'project_requirements' => 'We sell backlinks for your website.',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertSame(EnquiryStatus::Spam, Enquiry::query()->bulk()->sole()->status);
        Mail::assertNothingOutgoing();
    }

    public function test_a_genuine_bulk_inquiry_is_still_emailed(): void
    {
        Mail::fake();

        $this->postJson('/inquiries', [
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'project_requirements' => 'Two containers of Agra Red sandstone.',
        ])->assertOk();

        $this->assertSame(EnquiryStatus::New, Enquiry::query()->bulk()->sole()->status);
        Mail::assertSent(EnquiryAdminReceived::class);
        Mail::assertSent(EnquiryBuyerReceived::class);
    }

    public function test_spam_has_its_own_tab_and_is_not_listed_as_new_or_handled(): void
    {
        $this->enquiry(['subject' => 'Rank higher', 'status' => EnquiryStatus::Spam]);
        $this->enquiry(['subject' => 'Courtyard paving']);
        $this->enquiry(['subject' => 'Marble top', 'status' => EnquiryStatus::Closed]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/enquiries?state=spam')
            ->assertOk()
            ->assertViewHas('stateCounts', ['' => 3, 'new' => 1, 'handled' => 1, 'spam' => 1])
            ->assertSee('Rank higher')
            ->assertDontSee('Courtyard paving')
            ->assertDontSee('Marble top');
        $this->actingAs($admin)->get('/admin/enquiries?state=handled')
            ->assertSee('Marble top')
            ->assertDontSee('Rank higher');
        $this->actingAs($admin)->get('/admin/enquiries?state=new')
            ->assertSee('Courtyard paving')
            ->assertDontSee('Rank higher');
    }

    public function test_a_spam_message_explains_the_missing_emails_and_can_be_marked_new(): void
    {
        $enquiry = $this->enquiry(['status' => EnquiryStatus::Spam]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/enquiries/'.$enquiry->id)
            ->assertOk()
            ->assertSee('This message looked like spam, so no emails were sent.');
        $this->actingAs($admin)->put('/admin/enquiries/'.$enquiry->id, ['state' => 'new'])->assertRedirect();

        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function contactForm(array $values = []): array
    {
        return [
            'name' => 'Asha Sharma',
            'email' => 'asha@example.com',
            'subject' => 'Natural stone quotation',
            'message' => 'We need pink sandstone tiles for a courtyard.',
            ...$values,
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function enquiry(array $values = []): Enquiry
    {
        return Enquiry::query()->create([
            ...$this->contactForm(),
            'inquiry_type' => 'contact',
            'status' => EnquiryStatus::New,
            ...$values,
        ]);
    }
}
