<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_change_several_comments_at_once(): void
    {
        $comment = $this->comment('Asha');
        $payload = ['action' => 'delete', 'comments' => [$comment->id]];

        $this->post(route('admin.comments.bulk'), $payload)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['is_site_admin' => false]))
            ->post(route('admin.comments.bulk'), $payload)
            ->assertForbidden();

        $this->assertModelExists($comment);
    }

    public function test_search_looks_in_the_name_and_the_words_and_keeps_the_status(): void
    {
        $this->comment('Asha', 'How thick is the basalt?');
        $this->comment('Basalt Buyer', 'Lovely stone.', true);
        $this->comment('Ravi', 'Do you ship to Oman?');

        $this->actingAs(User::factory()->create());

        $this->get(route('admin.comments.index', ['q' => 'basalt']))
            ->assertOk()
            ->assertSee('Asha')
            ->assertSee('Basalt Buyer')
            ->assertDontSee('Ravi')
            ->assertViewHas('statusCounts', ['' => 2, 'pending' => 1, 'approved' => 1]);
        $this->get(route('admin.comments.index', ['q' => 'basalt', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Asha')
            ->assertDontSee('Basalt Buyer');
        $this->get(route('admin.comments.index', ['q' => '%']))
            ->assertOk()
            ->assertSee('No comment matched.');
    }

    public function test_selected_comments_are_approved_and_the_others_stay_as_they_were(): void
    {
        $first = $this->comment('Asha');
        $second = $this->comment('Ravi');
        $other = $this->comment('Meera');

        $this->actingAs(User::factory()->create())
            ->post(route('admin.comments.bulk', ['status' => 'pending']), ['action' => 'approve', 'comments' => [$first->id, $second->id]])
            ->assertRedirect(route('admin.comments.index', ['status' => 'pending']))
            ->assertSessionHas('status', '2 comments approved.');

        $this->assertTrue($first->refresh()->approved);
        $this->assertTrue($second->refresh()->approved);
        $this->assertFalse($other->refresh()->approved);
    }

    public function test_selected_comments_are_deleted_and_the_others_stay(): void
    {
        $chosen = $this->comment('Asha');
        $other = $this->comment('Meera');

        $this->actingAs(User::factory()->create())
            ->post(route('admin.comments.bulk'), ['action' => 'delete', 'comments' => [$chosen->id]])
            ->assertSessionHas('status', '1 comment deleted.');

        $this->assertModelMissing($chosen);
        $this->assertModelExists($other);
    }

    public function test_changing_several_comments_needs_a_selection_and_a_known_action(): void
    {
        $comment = $this->comment('Asha');
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.comments.bulk'), ['action' => 'approve'])
            ->assertSessionHasErrors(['comments' => 'Select at least one comment first.']);
        $this->post(route('admin.comments.bulk'), ['action' => 'publish', 'comments' => [$comment->id]])
            ->assertSessionHasErrors('action');

        $this->assertFalse($comment->refresh()->approved);
    }

    private function comment(string $name, string $body = 'A question about stone.', bool $approved = false): Comment
    {
        $post = Post::query()->firstOrCreate(['slug' => 'blog-black-stone'], [
            'title' => 'Black stone',
            'published_on' => '2026-01-22',
            'summary' => 'A note on black stone.',
            'body' => '<p>Stone from the Deccan Plateau.</p>',
        ]);

        return Comment::query()->create([
            'post_id' => $post->id,
            'name' => $name,
            'email' => 'reader@example.com',
            'body' => $body,
            'approved' => $approved,
        ]);
    }
}
