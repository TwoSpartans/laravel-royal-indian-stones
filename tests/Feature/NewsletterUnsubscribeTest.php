<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterUnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_footer_and_the_admin_list_link_to_the_unsubscribe_page(): void
    {
        $link = route('newsletter.unsubscribe');

        $this->get('/newsletter/unsubscribe')
            ->assertOk()
            ->assertSee('Unsubscribe from our newsletter')
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertSee('href="'.$link.'">Unsubscribe any time</a>', false);

        $this->actingAs(User::factory()->create())->get('/admin/newsletter')->assertOk()->assertSee($link);
    }

    public function test_only_the_given_address_is_removed_whatever_its_capitals(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'Buyer@Example.com']);
        NewsletterSubscriber::query()->create(['email' => 'other@example.com']);

        $this->post('/newsletter/unsubscribe', ['email_address' => ' buyer@example.COM '])
            ->assertOk()
            ->assertSee('You are unsubscribed.');

        $this->assertSame(['other@example.com'], NewsletterSubscriber::query()->pluck('email')->all());
    }

    public function test_an_unknown_address_gets_the_same_answer_as_a_subscriber(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'buyer@example.com']);

        $known = $this->postJson('/newsletter/unsubscribe', ['email_address' => 'buyer@example.com'])->assertOk();
        $unknown = $this->postJson('/newsletter/unsubscribe', ['email_address' => 'stranger@example.com'])->assertOk();

        $this->assertSame($known->json(), $unknown->json());
    }

    public function test_an_invalid_address_is_refused(): void
    {
        $this->post('/newsletter/unsubscribe', ['email_address' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertSee('Please enter a valid email address.');
    }

    public function test_the_sixth_attempt_in_a_minute_is_refused_and_removes_nobody(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'buyer@example.com']);
        foreach (range(1, 5) as $attempt) {
            $this->post('/newsletter/unsubscribe', ['email_address' => 'guess'.$attempt.'@example.com'])->assertOk();
        }

        $this->post('/newsletter/unsubscribe', ['email_address' => 'buyer@example.com'])->assertTooManyRequests();

        $this->assertSame(1, NewsletterSubscriber::query()->count());
    }

    public function test_somebody_who_unsubscribed_can_join_again(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'buyer@example.com']);
        $this->post('/newsletter/unsubscribe', ['email_address' => 'buyer@example.com'])->assertOk();

        $this->postJson('/newsletter', ['email_address' => 'buyer@example.com'])->assertOk();

        $this->assertSame(1, NewsletterSubscriber::query()->where('email', 'buyer@example.com')->count());
    }
}
