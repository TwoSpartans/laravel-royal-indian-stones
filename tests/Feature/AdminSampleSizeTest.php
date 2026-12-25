<?php

namespace Tests\Feature;

use App\Models\SampleSize;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSampleSizeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_open_sample_sizes(): void
    {
        $this->get('/admin/sample-sizes')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create())
            ->get('/admin/sample-sizes')
            ->assertOk()
            ->assertSeeInOrder(['30 × 30 cm', '30 × 60 cm', '60 × 60 cm', '60 × 90 cm', '90 × 90 cm']);
    }

    public function test_a_size_needs_both_prices_before_customers_can_order_it(): void
    {
        $size = SampleSize::query()->where('dimensions', '30 × 30 cm')->firstOrFail();
        $admin = User::factory()->create();
        $url = '/admin/sample-sizes/'.$size->id;

        $this->actingAs($admin)
            ->put($url, ['dimensions' => '30 × 30 cm', 'first_price' => '120', 'is_available' => '1'])
            ->assertSessionHasErrorsIn('size'.$size->id, ['additional_price']);
        $this->assertFalse($size->fresh()->is_available);

        $this->actingAs($admin)
            ->put($url, ['dimensions' => '30 × 30 cm', 'first_price' => '120', 'additional_price' => '60', 'is_available' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($size->fresh()->is_available);
    }

    public function test_the_same_size_cannot_be_added_twice(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/sample-sizes', ['dimensions' => '60 × 60 cm'])
            ->assertSessionHasErrorsIn('newSize', ['dimensions']);
    }
}
