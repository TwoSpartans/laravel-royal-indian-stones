<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNewsletterTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_copy_the_addresses(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'buyer@example.com']);

        $this->get(route('admin.newsletter.addresses'))->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['is_site_admin' => false]))
            ->get(route('admin.newsletter.addresses'))
            ->assertForbidden()
            ->assertDontSee('buyer@example.com');
    }

    public function test_every_address_is_listed_one_on_each_line_and_never_stored_by_the_browser(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'second@example.com']);
        NewsletterSubscriber::query()->create(['email' => 'first@example.com']);

        $response = $this->actingAs(User::factory()->create())->get(route('admin.newsletter.addresses'))->assertOk();

        $this->assertSame("first@example.com\nsecond@example.com", $response->getContent());
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_search_finds_part_of_an_address(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'mason@example.com']);
        NewsletterSubscriber::query()->create(['email' => 'architect@example.com']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.newsletter', ['q' => 'mason']))
            ->assertOk()
            ->assertSee('mason@example.com')
            ->assertDontSee('architect@example.com');
    }

    public function test_deleting_the_last_address_on_a_page_opens_the_page_before_it(): void
    {
        foreach (range(1, 21) as $number) {
            NewsletterSubscriber::query()->create(['email' => sprintf('buyer%02d@example.com', $number)]);
        }
        $last = NewsletterSubscriber::query()->where('email', 'buyer21@example.com')->firstOrFail();
        $list = ['sort' => 'email', 'page' => 2];
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.newsletter', $list))->assertOk()->assertSee('buyer21@example.com')->assertDontSee('buyer20@example.com');
        $this->followingRedirects()
            ->delete(route('admin.newsletter.destroy', ['subscriber' => $last, ...$list]))
            ->assertOk()
            ->assertSee('Subscriber deleted.')
            ->assertSee('buyer20@example.com');

        $this->assertModelMissing($last);
    }
}
