<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_site_administrator_can_sign_in(): void
    {
        $admin = User::factory()->create(['email' => 'studio@example.com']);

        $this->post('/admin/login', ['email' => 'studio@example.com', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_former_and_non_admin_accounts_cannot_sign_in_to_the_admin_panel(): void
    {
        User::factory()->deactivated()->create(['email' => 'former@example.com']);
        User::factory()->employee()->create(['email' => 'yard@example.com']);

        foreach (['former@example.com', 'yard@example.com'] as $email) {
            $this->post('/admin/login', ['email' => $email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_an_open_admin_session_ends_when_the_account_is_deactivated(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $admin->forceFill(['deactivated_at' => now()])->save();

        $this->actingAs($admin->fresh())->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_a_new_user_is_not_a_site_administrator_unless_the_admin_account_is_synced(): void
    {
        $user = User::query()->create(['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'secret-pass']);
        $this->assertFalse($user->fresh()->is_site_admin);

        config(['admin.email' => 'owner@example.com', 'admin.password' => 'secret-pass']);
        AdminAccount::sync();

        $this->assertTrue(User::query()->where('email', 'owner@example.com')->firstOrFail()->is_site_admin);
    }
}
