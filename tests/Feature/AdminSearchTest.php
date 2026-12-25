<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_search(): void
    {
        $this->get('/admin/search?q=agra')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create(['is_site_admin' => false]))
            ->get('/admin/search?q=agra')
            ->assertForbidden();
    }

    public function test_search_links_to_matching_records_in_each_section(): void
    {
        $category = Category::query()->create(['name' => 'Agra stones', 'slug' => 'agra-stones']);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Agra Red', 'slug' => 'agra-red', 'finishes' => [], 'applications' => []]);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Kota Blue', 'slug' => 'kota-blue', 'finishes' => [], 'applications' => []]);
        $message = Enquiry::query()->create(['name' => 'Asha', 'email' => 'asha@example.com', 'subject' => 'Agra paving', 'message' => 'Price please.', 'inquiry_type' => 'contact']);
        $inquiry = Enquiry::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com', 'subject' => 'Bulk', 'message' => 'Container.', 'product' => 'Agra Red', 'inquiry_type' => 'bulk_export', 'reference' => 'BI-1']);

        $this->actingAs(User::factory()->create())
            ->get('/admin/search?q=agra')
            ->assertOk()
            ->assertSee(route('admin.categories.edit', $category))
            ->assertSee(route('admin.products.edit', $product))
            ->assertSee(route('admin.enquiries').'#message-'.$message->id)
            ->assertSee(route('admin.inquiries.show', $inquiry))
            ->assertDontSee('Kota Blue');
    }

    public function test_the_search_word_is_escaped_and_one_letter_is_not_searched(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get('/admin/search?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertSee('Nothing matched')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($admin)->get('/admin/search?q=a')->assertOk()->assertSee('at least two letters');
    }
}
