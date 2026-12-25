<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\CatalogueIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminProductListTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_use_bulk_actions(): void
    {
        $stone = $this->stone('Agra Red', 'Sandstone');
        $request = ['action' => 'delete', 'products' => [$stone->id]];

        $this->post('/admin/products/bulk', $request)->assertRedirect('/admin/login');

        $visitor = User::factory()->create(['is_site_admin' => false]);
        $this->actingAs($visitor)->post('/admin/products/bulk', $request)->assertForbidden();

        $this->assertModelExists($stone);
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('sortOrders')]
    public function test_stones_can_be_sorted(string $sort, array $expected): void
    {
        $this->stone('Bundi Green', 'Sandstone', changed: '2026-03-01');
        $this->stone('Agra Red', 'Sandstone', changed: '2026-01-01');
        $this->stone('Zebra Black', 'Marble', changed: '2026-02-01');

        $this->actingAs(User::factory()->create())
            ->get('/admin/products?sort='.$sort)
            ->assertOk()
            ->assertSeeInOrder($expected);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function sortOrders(): array
    {
        return [
            'name descending' => ['-name', ['Zebra Black', 'Bundi Green', 'Agra Red']],
            'material' => ['material', ['Zebra Black', 'Agra Red', 'Bundi Green']],
            'last changed first' => ['-updated', ['Bundi Green', 'Zebra Black', 'Agra Red']],
            'unknown value falls back to name' => ['password', ['Agra Red', 'Bundi Green', 'Zebra Black']],
        ];
    }

    public function test_search_also_matches_the_colour(): void
    {
        $this->stone('Agra Stone', 'Sandstone', color: 'Red');
        $this->stone('Bundi Stone', 'Sandstone', color: 'Green');

        $this->actingAs(User::factory()->create())
            ->get('/admin/products?q=green')
            ->assertOk()
            ->assertSee('Bundi Stone')
            ->assertDontSee('Agra Stone');
    }

    public function test_a_page_past_the_end_goes_to_the_last_page(): void
    {
        $this->stone('Agra Red', 'Sandstone');

        $this->actingAs(User::factory()->create())
            ->get('/admin/products?q=Agra&page=9')
            ->assertRedirect('/admin/products?q=Agra&page=1');
    }

    public function test_selected_stones_can_be_hidden_and_shown_on_the_website(): void
    {
        $chosen = $this->stone('Agra Red', 'Sandstone');
        $other = $this->stone('Bundi Green', 'Sandstone');
        $admin = User::factory()->create();
        $this->assertStringContainsString('Agra Red', CatalogueIndex::json());

        $this->actingAs($admin)
            ->post('/admin/products/bulk?shown=shown', ['action' => 'hide', 'products' => [$chosen->id]])
            ->assertRedirect('/admin/products?shown=shown')
            ->assertSessionHas('status', '1 stone hidden from the website.');

        $this->assertFalse($chosen->fresh()->is_published);
        $this->assertTrue($other->fresh()->is_published);
        $this->assertStringNotContainsString('Agra Red', CatalogueIndex::json());

        $this->actingAs($admin)->post('/admin/products/bulk', ['action' => 'show', 'products' => [$chosen->id]]);

        $this->assertTrue($chosen->fresh()->is_published);
    }

    public function test_selected_stones_can_be_moved_to_another_material(): void
    {
        $first = $this->stone('Agra Red', 'Sandstone');
        $second = $this->stone('Bundi Green', 'Sandstone');
        $marble = Category::query()->create(['name' => 'Marble', 'slug' => 'marble']);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post('/admin/products/bulk', ['action' => 'move', 'products' => [$first->id, $second->id]])
            ->assertSessionHasErrors('category_id');
        $this->assertNotSame($marble->id, $first->fresh()->category_id);

        $this->actingAs($admin)
            ->post('/admin/products/bulk', ['action' => 'move', 'products' => [$first->id, $second->id], 'category_id' => $marble->id])
            ->assertSessionHas('status', '2 stones moved to Marble.');
        $this->assertSame([$marble->id, $marble->id], [$first->fresh()->category_id, $second->fresh()->category_id]);
    }

    public function test_deleting_selected_stones_keeps_photographs_that_are_still_used(): void
    {
        $directory = storage_path('app/public/products/bulk-test');
        File::ensureDirectoryExists($directory);
        File::put($directory.'/own.jpg', 'own');
        File::put($directory.'/shared.jpg', 'shared');

        try {
            $first = $this->stone('Agra Red', 'Sandstone');
            $second = $this->stone('Bundi Green', 'Sandstone');
            $kept = $this->stone('Kota Blue', 'Sandstone');
            $first->images()->create(['path' => 'storage/products/bulk-test/own.jpg', 'alt' => 'Own', 'position' => 0]);
            $second->images()->create(['path' => 'storage/products/bulk-test/own.jpg', 'alt' => 'Own', 'position' => 0]);
            $second->images()->create(['path' => 'storage/products/bulk-test/shared.jpg', 'alt' => 'Shared', 'position' => 1]);
            $kept->images()->create(['path' => 'storage/products/bulk-test/shared.jpg', 'alt' => 'Shared', 'position' => 0]);

            $this->actingAs(User::factory()->create())
                ->post('/admin/products/bulk', ['action' => 'delete', 'products' => [$first->id, $second->id]])
                ->assertSessionHas('status', '2 stones deleted.');

            $this->assertModelMissing($first);
            $this->assertModelMissing($second);
            $this->assertModelExists($kept);
            $this->assertFileDoesNotExist($directory.'/own.jpg');
            $this->assertFileExists($directory.'/shared.jpg');
        } finally {
            File::deleteDirectory($directory);
        }
    }

    /**
     * @param  array<string, mixed>  $request
     */
    #[DataProvider('refusedBulkRequests')]
    public function test_an_incomplete_bulk_request_changes_nothing(array $request, string $field): void
    {
        $stone = $this->stone('Agra Red', 'Sandstone');

        $this->actingAs(User::factory()->create())
            ->from('/admin/products')
            ->post('/admin/products/bulk', $request)
            ->assertRedirect('/admin/products')
            ->assertSessionHasErrors($field);

        $this->assertTrue($stone->fresh()->is_published);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedBulkRequests(): array
    {
        return [
            'nothing selected' => [['action' => 'hide'], 'products'],
            'unknown action' => [['action' => 'archive', 'products' => [1]], 'action'],
            'more than a page of stones' => [['action' => 'hide', 'products' => range(1, 101)], 'products'],
        ];
    }

    private function stone(string $name, string $material, string $color = '', string $changed = '2026-01-01'): Product
    {
        $category = Category::query()->firstOrCreate(['slug' => str($material)->slug()->toString()], ['name' => $material]);
        $product = new Product([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'color' => $color,
            'finishes' => [],
            'applications' => [],
            'is_published' => true,
        ]);
        $product->updated_at = $changed;
        $product->save();

        return $product;
    }
}
