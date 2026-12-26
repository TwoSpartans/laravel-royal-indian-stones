<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SampleMode;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategorySampleProfile;
use App\Models\Product;
use App\Models\ProductSampleConfig;
use App\Services\SampleConfiguration;
use App\Support\AdminList;
use App\Support\SampleDefaults;
use App\Support\ServedUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SampleProductConfigController extends Controller
{
    public function index(Request $request, SampleConfiguration $samples): View|RedirectResponse
    {
        SampleDefaults::ensure();
        $list = AdminList::from($request, ['name', '-name'], ['category']);
        $categoryId = $request->integer('category');

        $products = $list->paginate(Product::query()
            ->with([...SampleConfiguration::RELATIONS, 'images'])
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['name'], $list->search))
            ->when($categoryId > 0, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->orderBy('name', $list->direction())
            ->orderBy('id'));

        return $list->lastPageRedirect($products) ?? view('admin.samples.products', [
            'products' => $products,
            'list' => $list,
            'offered' => $products->getCollection()->mapWithKeys(fn (Product $product): array => [$product->id => $samples->isOffered($product)])->all(),
            'categories' => Category::query()->with('sampleProfile')->orderBy('position')->get(),
            'categoryId' => $categoryId,
            'defaultSize' => $samples->settings()->standard_sample_dimensions,
        ]);
    }

    public function edit(Product $product): View
    {
        SampleDefaults::ensure();
        $product->load(['category.sampleProfile', 'sampleConfig', 'images']);

        return view('admin.samples.product-edit', [
            'product' => $product,
            'config' => $product->sampleConfig ?? new ProductSampleConfig(['product_id' => $product->id]),
        ]);
    }

    public function update(Request $request, Product $product, ServedUpload $uploads): RedirectResponse
    {
        $data = $request->validate([
            'samples_enabled' => ['nullable', Rule::in(['', '0', '1'])],
            'sample_mode' => ['nullable', Rule::enum(SampleMode::class)],
            'sample_dimensions' => ['nullable', 'string', 'max:120'],
            'sample_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'representative_material' => ['sometimes', 'boolean'],
            'standard_first_price' => ['nullable', 'numeric', 'min:0'],
            'standard_additional_price' => ['nullable', 'numeric', 'min:0'],
            'weight_base_kg' => ['nullable', 'numeric', 'min:0.1'],
            'weight_base_price' => ['nullable', 'numeric', 'min:0'],
            'weight_additional_price_per_kg' => ['nullable', 'numeric', 'min:0'],
            'weight_increment_kg' => ['nullable', 'numeric', 'min:0.1'],
            'weight_max_kg' => ['nullable', 'numeric', 'min:0.1'],
        ]);

        $existing = ProductSampleConfig::query()->where('product_id', $product->id)->first();
        $imagePath = $existing?->sample_image_path;
        if ($request->hasFile('sample_image')) {
            $file = $request->file('sample_image');
            $imagePath = $uploads->store(
                $file,
                'sample-images',
                'product-'.$product->id.'-'.Str::lower(Str::random(8)).'.'.$file->extension(),
            );
        }

        ProductSampleConfig::query()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'samples_enabled' => ($data['samples_enabled'] ?? '') === '' || ($data['samples_enabled'] ?? null) === null ? null : (bool) $data['samples_enabled'],
                'sample_mode' => $data['sample_mode'] ?: null,
                'sample_dimensions' => $data['sample_dimensions'] ?: null,
                'sample_image_path' => $imagePath,
                'representative_material' => $request->boolean('representative_material'),
                'standard_first_price' => $data['standard_first_price'] ?? null,
                'standard_additional_price' => $data['standard_additional_price'] ?? null,
                'weight_base_kg' => $data['weight_base_kg'] ?? null,
                'weight_base_price' => $data['weight_base_price'] ?? null,
                'weight_additional_price_per_kg' => $data['weight_additional_price_per_kg'] ?? null,
                'weight_increment_kg' => array_key_exists('weight_increment_kg', $data) ? $data['weight_increment_kg'] : $existing?->weight_increment_kg,
                'weight_max_kg' => $data['weight_max_kg'] ?? null,
            ],
        );

        return back()->with('status', 'Product sample configuration saved.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'sample_mode' => ['required', Rule::enum(SampleMode::class)],
            'samples_enabled' => ['sometimes', 'boolean'],
            'sample_dimensions' => ['nullable', 'string', 'max:120'],
            'standard_first_price' => ['nullable', 'numeric', 'min:0'],
            'standard_additional_price' => ['nullable', 'numeric', 'min:0'],
            'weight_base_kg' => ['nullable', 'numeric', 'min:0.1'],
            'weight_base_price' => ['nullable', 'numeric', 'min:0'],
            'weight_additional_price_per_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        CategorySampleProfile::query()->updateOrCreate(
            ['category_id' => $category->id],
            [
                ...$data,
                'samples_enabled' => $request->boolean('samples_enabled'),
            ],
        );

        return back()->with('status', $category->name.' sample defaults saved.');
    }
}
