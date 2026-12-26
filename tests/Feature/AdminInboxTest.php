<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Mail\EnquiryReplySent;
use App\Models\Enquiry;
use App\Models\EnquiryAttachment;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AdminInboxTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('protectedRequests')]
    public function test_only_administrators_can_use_the_inbox(string $method, string $path, bool $bulk): void
    {
        $enquiry = $bulk ? $this->inquiry('Ravi') : $this->message('Asha');
        $path = str_replace('{id}', (string) $enquiry->id, $path);

        $this->call($method, $path)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['is_site_admin' => false]))->call($method, $path)->assertForbidden();

        $this->assertModelExists($enquiry);
        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function protectedRequests(): array
    {
        return [
            'message list' => ['GET', '/admin/enquiries', false],
            'message' => ['GET', '/admin/enquiries/{id}', false],
            'message state' => ['PUT', '/admin/enquiries/{id}', false],
            'message delete' => ['DELETE', '/admin/enquiries/{id}', false],
            'message bulk' => ['POST', '/admin/enquiries/bulk', false],
            'inquiry' => ['GET', '/admin/inquiries/{id}', true],
            'inquiry update' => ['PUT', '/admin/inquiries/{id}', true],
            'inquiry delete' => ['DELETE', '/admin/inquiries/{id}', true],
            'inquiry bulk' => ['POST', '/admin/inquiries/bulk', true],
            'inquiry reply' => ['POST', '/admin/inquiries/{id}/replies', true],
        ];
    }

    public function test_messages_can_be_searched_and_filtered_by_state(): void
    {
        $this->message('Asha', ['subject' => 'Courtyard paving']);
        $this->message('Meera', ['subject' => 'Courtyard steps', 'status' => EnquiryStatus::Closed]);
        $this->message('Ravi', ['subject' => 'Marble top']);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/enquiries?q=courtyard&state=new')
            ->assertOk()
            ->assertSee('1 message')
            ->assertSee('Courtyard paving')
            ->assertDontSee('Courtyard steps')
            ->assertDontSee('Marble top');

        $this->actingAs($admin)->get('/admin/enquiries?q=nothing-here')->assertOk()->assertSee('No message matched.');
    }

    public function test_opening_a_message_shows_it_in_full_and_does_not_change_its_state(): void
    {
        $message = $this->message('Asha', ['message' => str_repeat('Long text. ', 30).'<b>End</b>']);

        $this->actingAs(User::factory()->create())
            ->get('/admin/enquiries/'.$message->id)
            ->assertOk()
            ->assertSee('<b>End</b>')
            ->assertDontSee('<b>End</b>', false);

        $this->assertSame(EnquiryStatus::New, $message->fresh()->status);
    }

    public function test_a_message_can_be_marked_handled_and_new_again(): void
    {
        $message = $this->message('Asha');
        $admin = User::factory()->create();

        $this->actingAs($admin)->put('/admin/enquiries/'.$message->id, ['state' => 'handled'])->assertRedirect();
        $this->assertSame(EnquiryStatus::Closed, $message->fresh()->status);

        $this->actingAs($admin)->put('/admin/enquiries/'.$message->id, ['state' => 'new'])->assertRedirect();
        $this->assertSame(EnquiryStatus::New, $message->fresh()->status);

        $this->actingAs($admin)->put('/admin/enquiries/'.$message->id, ['state' => 'quoted'])->assertSessionHasErrors('state');
    }

    public function test_message_bulk_actions_keep_the_filters_and_never_touch_bulk_inquiries(): void
    {
        $first = $this->message('Asha');
        $second = $this->message('Meera');
        $inquiry = $this->inquiry('Ravi');
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post('/admin/enquiries/bulk?state=new', ['action' => 'handled', 'messages' => [$first->id, $second->id, $inquiry->id]])
            ->assertRedirect('/admin/enquiries?state=new')
            ->assertSessionHas('status', '2 messages marked as handled.');
        $this->assertSame(EnquiryStatus::New, $inquiry->fresh()->status);

        $this->actingAs($admin)
            ->post('/admin/enquiries/bulk', ['action' => 'delete', 'messages' => [$first->id, $inquiry->id]])
            ->assertSessionHas('status', '1 message deleted.');
        $this->assertModelMissing($first);
        $this->assertModelExists($second);
        $this->assertModelExists($inquiry);
    }

    public function test_deleting_the_last_message_on_a_page_still_shows_the_result(): void
    {
        foreach (range(1, 21) as $number) {
            $last = $this->message('Buyer '.$number, ['created_at' => now()->subDays($number)]);
        }

        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->delete('/admin/enquiries/'.$last->id.'?page=2')
            ->assertOk()
            ->assertSee('Message deleted.')
            ->assertSee('20 messages');
    }

    public function test_search_treats_special_characters_as_typed(): void
    {
        $this->message('Asha', ['email' => 'asha_k@example.com']);
        $this->message('Meera', ['email' => 'ashaxk@example.com']);
        $this->message('Ravi', ['message' => 'Is 50% off possible!']);

        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin/enquiries?q=asha_k')->assertSee('asha_k@example.com')->assertDontSee('ashaxk@example.com');
        $this->actingAs($admin)->get('/admin/enquiries?q='.urlencode('50% off possible!'))->assertSee('Ravi')->assertDontSee('ashaxk@example.com');
        $this->actingAs($admin)->get('/admin/search?q=asha_k')->assertSee('asha_k@example.com')->assertDontSee('ashaxk@example.com');
    }

    public function test_the_message_pages_do_not_open_or_delete_a_bulk_inquiry(): void
    {
        $inquiry = $this->inquiry('Ravi');
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/enquiries/'.$inquiry->id)->assertNotFound();
        $this->actingAs($admin)->delete('/admin/enquiries/'.$inquiry->id)->assertNotFound();
        $this->assertModelExists($inquiry);
    }

    public function test_inquiries_can_be_filtered_by_status_and_assignee(): void
    {
        $admin = User::factory()->create();
        $this->inquiry('Asha Buyer', ['assigned_to' => $admin->id, 'status' => EnquiryStatus::Quoted]);
        $this->inquiry('Meera Buyer', ['status' => EnquiryStatus::Quoted]);
        $this->inquiry('Ravi Buyer', ['assigned_to' => $admin->id]);

        $this->actingAs($admin)->get('/admin/inquiries?status=quoted&assigned='.$admin->id)
            ->assertOk()
            ->assertSee('Asha Buyer')
            ->assertDontSee('Meera Buyer')
            ->assertDontSee('Ravi Buyer');

        $this->actingAs($admin)->get('/admin/inquiries?assigned=none')
            ->assertSee('Meera Buyer')
            ->assertDontSee('Asha Buyer');
    }

    public function test_the_status_of_several_inquiries_can_be_changed(): void
    {
        $first = $this->inquiry('Asha');
        $second = $this->inquiry('Meera');
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post('/admin/inquiries/bulk', ['action' => 'status', 'inquiries' => [$first->id, $second->id]])
            ->assertSessionHasErrors('new_status');
        $this->actingAs($admin)
            ->get('/admin/inquiries')
            ->assertSeeInOrder(['value="'.$second->id.'"', 'checked', 'value="'.$first->id.'"', 'checked'], false);

        $this->actingAs($admin)
            ->post('/admin/inquiries/bulk', ['action' => 'status', 'new_status' => 'in_review', 'inquiries' => [$first->id, $second->id]])
            ->assertSessionHas('status', '2 inquiries moved to In review.');
        $this->assertSame([EnquiryStatus::InReview, EnquiryStatus::InReview], [$first->fresh()->status, $second->fresh()->status]);
    }

    public function test_deleting_an_inquiry_removes_its_notes_replies_and_files_only(): void
    {
        Storage::fake();
        $inquiry = $this->inquiry('Asha');
        $other = $this->inquiry('Meera');
        foreach ([$inquiry, $other] as $owner) {
            $path = Enquiry::attachmentDirectory($owner->id).'/plan.pdf';
            Storage::put($path, 'plan');
            $owner->attachments()->create(['path' => $path, 'original_name' => 'plan.pdf', 'size' => 4]);
            $owner->notes()->create(['note' => 'Call back.']);
        }

        $this->actingAs(User::factory()->create())
            ->delete('/admin/inquiries/'.$inquiry->id.'?status=new')
            ->assertRedirect('/admin/inquiries?status=new');

        $this->assertModelMissing($inquiry);
        $this->assertDatabaseMissing('enquiry_attachments', ['enquiry_id' => $inquiry->id]);
        $this->assertDatabaseMissing('enquiry_notes', ['enquiry_id' => $inquiry->id]);
        Storage::assertMissing(Enquiry::attachmentDirectory($inquiry->id).'/plan.pdf');
        Storage::assertExists(Enquiry::attachmentDirectory($other->id).'/plan.pdf');
    }

    public function test_one_folder_that_cannot_be_removed_does_not_keep_the_other_files(): void
    {
        $inquiries = [$this->inquiry('Asha'), $this->inquiry('Meera')];
        $disk = $this->mock(Filesystem::class);
        Storage::shouldReceive('disk')->with(EnquiryAttachment::DISK)->andReturn($disk);
        foreach ($inquiries as $index => $inquiry) {
            $disk->shouldReceive('deleteDirectory')->once()->with(Enquiry::attachmentDirectory($inquiry->id))->andReturn($index === 1);
        }

        $this->actingAs(User::factory()->create())
            ->post('/admin/inquiries/bulk', ['action' => 'delete', 'inquiries' => array_column($inquiries, 'id')])
            ->assertSessionHas('status', '2 inquiries deleted.');
    }

    public function test_a_reply_that_cannot_be_emailed_is_kept_and_reported(): void
    {
        $inquiry = $this->inquiry('Asha');
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Mail server is down.'));

        $this->actingAs(User::factory()->create())
            ->from('/admin/inquiries/'.$inquiry->id)
            ->followingRedirects()
            ->post('/admin/inquiries/'.$inquiry->id.'/replies', ['body' => 'Your quote is ready.'])
            ->assertOk()
            ->assertSee('The buyer has not received it.')
            ->assertSee('Not emailed');
    }

    public function test_plain_text_emails_show_punctuation_as_typed(): void
    {
        $inquiry = $this->inquiry("Asha O'Neil");
        $reply = $inquiry->replies()->create(['body' => "It's 20 mm & honed, \"sawn\" edges."]);

        (new EnquiryReplySent($inquiry, $reply))->assertSeeInText("It's 20 mm & honed, \"sawn\" edges.", false);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function message(string $name, array $values = []): Enquiry
    {
        return Enquiry::query()->create([
            'name' => $name,
            'email' => str($name)->slug().'@example.com',
            'subject' => 'Question',
            'message' => 'Please send a price.',
            'inquiry_type' => 'contact',
            'status' => EnquiryStatus::New,
            ...$values,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function inquiry(string $name, array $values = []): Enquiry
    {
        return $this->message($name, ['inquiry_type' => Enquiry::BULK, 'product' => 'Agra Red', ...$values]);
    }
}
