<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Slab and tile sizes from the owner. They have no price yet, so they stay switched off.
     */
    private const SIZES = ['30 × 30 cm', '30 × 60 cm', '60 × 60 cm', '60 × 90 cm', '90 × 90 cm'];

    /**
     * Sizes printed on the product pages. One 15 × 15 × 10 cm cobble weighs about 6 kg, so that size starts at 6 kg.
     */
    private const CATEGORY_GRADES = [
        'stone-pebbles' => [
            'medium' => ['min_dimension' => 25, 'max_dimension' => 50],
            'large' => ['min_dimension' => 50, 'max_dimension' => 75],
            'extra_large' => ['min_dimension' => 75, 'max_dimension' => 100],
        ],
        'stone-cobbles' => [
            'small' => ['exact_dimensions' => '10 × 10 × 5 cm'],
            'medium' => ['exact_dimensions' => '10 × 10 × 10 cm'],
            'large' => ['exact_dimensions' => '15 × 15 × 10 cm', 'min_weight_kg' => 6],
        ],
        'stone-chips' => [
            'fine' => ['min_dimension' => 1, 'max_dimension' => 5],
            'small' => ['min_dimension' => 5, 'max_dimension' => 10],
            'medium' => ['min_dimension' => 10, 'max_dimension' => 20],
        ],
    ];

    /**
     * Pebbles whose product page lists other sizes than the category. Boulders above 200 mm weigh more than the 20 kg limit.
     */
    private const PEBBLE_EXCEPTIONS = [
        '10 to 25, 25 to 50 mm' => [
            'small' => ['min_dimension' => 10, 'max_dimension' => 25, 'is_available' => true],
            'large' => ['is_available' => false],
            'extra_large' => ['is_available' => false],
        ],
        '10 to 50 mm, 25 to 50 mm' => [
            'small' => ['min_dimension' => 10, 'max_dimension' => 50, 'is_available' => true],
            'large' => ['is_available' => false],
            'extra_large' => ['is_available' => false],
        ],
        '100 to 200, 200 to 300, 300 to 500 mm' => [
            'medium' => ['min_dimension' => 100, 'max_dimension' => 200, 'is_available' => true],
            'large' => ['is_available' => false],
            'extra_large' => ['is_available' => false],
        ],
    ];

    private const GRADES = ['super_fine' => 'Super Fine', 'fine' => 'Fine', 'small' => 'Small', 'medium' => 'Medium', 'large' => 'Large', 'extra_large' => 'Extra Large'];

    public function up(): void
    {
        $now = now();
        $stamps = ['created_at' => $now, 'updated_at' => $now];

        foreach (self::SIZES as $index => $dimensions) {
            DB::table('sample_sizes')->insertOrIgnore(['dimensions' => $dimensions, 'position' => $index + 1, 'is_available' => false, ...$stamps]);
        }

        foreach (array_keys(self::GRADES) as $index => $key) {
            DB::table('sample_size_grades')->insertOrIgnore(['key' => $key, 'name' => self::GRADES[$key], 'position' => $index + 1, ...$stamps]);
        }
        $gradeIds = DB::table('sample_size_grades')->pluck('id', 'key');

        foreach (self::CATEGORY_GRADES as $slug => $grades) {
            $categoryId = DB::table('categories')->where('slug', $slug)->value('id');
            if ($categoryId === null) {
                continue;
            }
            foreach ($grades as $key => $values) {
                DB::table('category_size_grades')->insertOrIgnore([
                    'category_id' => $categoryId,
                    'sample_size_grade_id' => $gradeIds[$key],
                    'measurement_unit' => 'mm',
                    'is_available' => true,
                    ...$values,
                    ...$stamps,
                ]);
            }
        }

        $pebbles = DB::table('categories')->where('slug', 'stone-pebbles')->value('id');
        if ($pebbles !== null) {
            // The first setup limited every pebble to one finish. Without it, each stone offers the finishes on its own page.
            $medium = DB::table('category_size_grades')
                ->where('category_id', $pebbles)
                ->where('sample_size_grade_id', $gradeIds['medium'])
                ->first();
            if ($medium !== null && json_decode((string) $medium->finishes, true) === ['Natural Smooth']) {
                DB::table('category_size_grades')->where('id', $medium->id)->update(['finishes' => null, 'updated_at' => $now]);
            }

            foreach (self::PEBBLE_EXCEPTIONS as $printed => $grades) {
                $productIds = DB::table('products')
                    ->join('product_specs', 'product_specs.product_id', '=', 'products.id')
                    ->where('products.category_id', $pebbles)
                    ->where('product_specs.label', 'Size')
                    ->where('product_specs.value', $printed)
                    ->distinct()
                    ->pluck('products.id');
                foreach ($productIds as $productId) {
                    foreach ($grades as $key => $values) {
                        DB::table('product_size_grades')->insertOrIgnore([
                            'product_id' => $productId,
                            'sample_size_grade_id' => $gradeIds[$key],
                            'measurement_unit' => 'mm',
                            ...$values,
                            ...$stamps,
                        ]);
                    }
                }
            }
        }

        // The question and the old 3 inch offer contradicted the sample shop.
        DB::table('faqs')
            ->where('question', 'like', '%samples%')
            ->where('answer', 'like', '%3"x3"%')
            ->update(['answer' => '<p>Yes. You can <a href="/samples">order samples online</a>. A standard sample is 10 × 10 cm and costs USD 100, with each additional sample at USD 50. Shipping is free to the countries listed at checkout. Samples are dispatched in 5–7 working days and are non-refundable.</p>']);
    }

    /**
     * Sizes may have been edited in the admin panel since, so nothing is removed.
     */
    public function down(): void {}
};
