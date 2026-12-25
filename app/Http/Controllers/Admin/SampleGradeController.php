<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategorySizeGrade;
use App\Models\Product;
use App\Models\ProductSizeGrade;
use App\Models\SampleSizeGrade;
use App\Support\SampleDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SampleGradeController extends Controller
{
    public function index(Request $request): View
    {
        SampleDefaults::ensure();
        $categoryId = $request->integer('category');
        $categories = Category::query()
            ->whereIn('slug', SampleDefaults::WEIGHT_CATEGORY_SLUGS)
            ->orderBy('position')
            ->get();
        $category = $categories->firstWhere('id', $categoryId) ?? $categories->first();
        $products = $category
            ? Product::query()->where('category_id', $category->id)->orderBy('name')->get(['id', 'name'])
            : collect();
        $product = $products->firstWhere('id', $request->integer('product'));

        return view('admin.samples.grades', [
            'grades' => SampleSizeGrade::query()->orderBy('position')->get(),
            'categories' => $categories,
            'category' => $category,
            'categoryGrades' => $category
                ? CategorySizeGrade::query()->where('category_id', $category->id)->get()->keyBy('sample_size_grade_id')
                : collect(),
            'products' => $products,
            'product' => $product,
            'productGrades' => $product
                ? ProductSizeGrade::query()->where('product_id', $product->id)->get()->keyBy('sample_size_grade_id')
                : collect(),
        ]);
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $this->saveGrades($request, function (int $gradeId, array $row) use ($category): void {
            CategorySizeGrade::query()->updateOrCreate(
                ['category_id' => $category->id, 'sample_size_grade_id' => $gradeId],
                $row,
            );
        });

        return back()->with('status', $category->name.' size grades saved.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $this->saveGrades($request, function (int $gradeId, array $row) use ($product): void {
            ProductSizeGrade::query()->updateOrCreate(
                ['product_id' => $product->id, 'sample_size_grade_id' => $gradeId],
                $row,
            );
        }, true);

        return back()->with('status', $product->name.' size grades saved.');
    }

    /**
     * @param  callable(int, array<string, mixed>): void  $persist
     */
    private function saveGrades(Request $request, callable $persist, bool $productLevel = false): void
    {
        $rows = $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.min_dimension' => ['nullable', 'numeric', 'min:0'],
            'grades.*.max_dimension' => ['nullable', 'numeric', 'min:0'],
            'grades.*.measurement_unit' => ['nullable', 'string', 'max:20'],
            'grades.*.exact_dimensions' => ['nullable', 'string', 'max:120'],
            'grades.*.finishes' => ['nullable', 'string', 'max:255'],
            'grades.*.min_weight_kg' => ['nullable', 'numeric', 'min:0.1'],
            'grades.*.max_weight_kg' => ['nullable', 'numeric', 'min:0.1'],
            'grades.*.weight_increment_kg' => ['nullable', 'numeric', 'min:0.1'],
            'grades.*.base_price' => ['nullable', 'numeric', 'min:0'],
            'grades.*.additional_price_per_kg' => ['nullable', 'numeric', 'min:0'],
            'grades.*.is_available' => ['nullable', Rule::in(['', '0', '1', 0, 1, true, false])],
        ])['grades'];

        foreach ($rows as $gradeId => $row) {
            $finishes = array_values(array_filter(array_map('trim', explode(',', (string) ($row['finishes'] ?? '')))));
            if ($productLevel) {
                $raw = $row['is_available'] ?? '';
                $available = $raw === '' || $raw === null ? null : in_array($raw, [1, '1', true], true);
            } else {
                $available = array_key_exists('is_available', $row) ? (bool) $row['is_available'] : false;
            }
            $persist((int) $gradeId, [
                'min_dimension' => $row['min_dimension'] ?? null,
                'max_dimension' => $row['max_dimension'] ?? null,
                'measurement_unit' => $row['measurement_unit'] ?? null,
                'exact_dimensions' => $row['exact_dimensions'] ?? null,
                'finishes' => $finishes !== [] ? $finishes : null,
                'min_weight_kg' => $row['min_weight_kg'] ?? null,
                'max_weight_kg' => $row['max_weight_kg'] ?? null,
                'weight_increment_kg' => $row['weight_increment_kg'] ?? null,
                'base_price' => $row['base_price'] ?? null,
                'additional_price_per_kg' => $row['additional_price_per_kg'] ?? null,
                'is_available' => $available,
            ]);
        }
    }
}
