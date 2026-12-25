<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_product_list_follows_admin_edits_straight_away(): void
    {
        $category = Category::query()->create(['name' => 'Sandstone', 'slug' => 'sandstone', 'position' => 1]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Agra Red',
            'slug' => 'agra-red',
            'color' => 'Red',
            'summary' => 'Red sandstone.',
            'finishes' => [],
            'applications' => [],
            'is_published' => true,
        ]);
        $hidden = $product->replicate()->fill(['name' => 'Hidden Stone', 'slug' => 'hidden-stone', 'is_published' => false]);
        $hidden->save();

        $this->get(route('catalogue.data'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Agra Red')
            ->assertJsonPath('0.url', '/agra-red');

        $this->actingAs(User::factory()->create())->put(route('admin.products.update', $product), [
            'name' => 'Agra Red Sandstone',
            'slug' => 'agra-red',
            'category_id' => $category->id,
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $this->get(route('catalogue.data'))->assertJsonPath('0.name', 'Agra Red Sandstone');
    }

    public function test_a_repeated_blog_category_name_is_explained(): void
    {
        $admin = User::factory()->create();
        PostCategory::query()->create(['name' => 'Stone care', 'slug' => 'stone-care']);
        $guides = PostCategory::query()->create(['name' => 'Guides', 'slug' => 'guides']);

        $this->actingAs($admin)->post(route('admin.post-categories.store'), ['name' => 'Stone Care'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->put(route('admin.post-categories.update', $guides), ['name' => 'Stone care'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->put(route('admin.post-categories.update', $guides), ['name' => 'Guides'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('post_categories', 2);
    }
}
