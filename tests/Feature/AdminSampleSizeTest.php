<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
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

    public function test_sample_products_are_found_by_name_and_category(): void
    {
        $products = collect(['Sandstone' => 'Garden Buff', 'Granite' => 'Garden Black'])->map(function (string $name, string $material): Product {
            $category = Category::query()->create(['name' => $material, 'slug' => strtolower($material), 'position' => 0]);

            return Product::query()->create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => str($name)->slug()->toString(),
                'color' => 'Buff',
                'finishes' => ['Natural'],
                'applications' => ['Paving'],
                'summary' => 'A stone.',
                'is_published' => true,
            ]);
        });
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.sample-products.index', ['q' => 'garden', 'category' => $products['Granite']->category_id]))
            ->assertOk()
            ->assertSee('Garden Black')
            ->assertDontSee('Garden Buff');
        $this->get(route('admin.sample-products.index', ['q' => 'marble']))
            ->assertOk()
            ->assertSee('No stone matched.');
    }
}
