<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpec;
use App\Services\CatalogueIndex;
use App\Services\FinishLists;
use App\Support\AdminList;
use App\Support\ResponsivePicture;
use App\Support\ServedUpload;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const SORTS = ['name', '-name', 'material', '-material', 'updated', '-updated'];

    private const FILTERS = ['category', 'shown'];

    public function __construct(private ResponsivePicture $pictures, private ServedUpload $uploads) {}

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $categoryId = $request->integer('category');
        $visibility = in_array($request->query('shown'), ['shown', 'hidden'], true) ? $request->query('shown') : '';

        $matches = Product::query()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['name', 'color'], $list->search))
            ->when($categoryId > 0, fn (Builder $query) => $query->where('category_id', $categoryId));
        $shownCount = (clone $matches)->where('is_published', true)->count();
        $hiddenCount = (clone $matches)->where('is_published', false)->count();

        $products = $list->paginate($this->sorted($matches, $list)
            ->with(['category', 'images'])
            ->when($visibility !== '', fn (Builder $query) => $query->where('is_published', $visibility === 'shown')));

        return $list->lastPageRedirect($products) ?? view('admin.products.index', [
            'products' => $products,
            'list' => $list,
            'categories' => Category::query()->orderBy('name')->get(),
            'categoryId' => $categoryId,
            'visibility' => $visibility,
            'tabCounts' => ['' => $shownCount + $hiddenCount, 'shown' => $shownCount, 'hidden' => $hiddenCount],
        ]);
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['show', 'hide', 'move', 'delete'])],
            'products' => ['required', 'array', 'max:'.max(AdminList::PAGE_SIZES)],
            'products.*' => ['integer'],
            'category_id' => ['nullable', 'required_if:action,move', 'integer', 'exists:categories,id'],
        ], [
            'products.required' => 'Select at least one stone first.',
            'category_id.required_if' => 'Choose the material to move the stones to.',
        ]);

        $products = Product::query()->whereKey($data['products'])->get();

        if ($data['action'] === 'delete') {
            $this->deleteStones($products);
        } else {
            $changes = match ($data['action']) {
                'show' => ['is_published' => true],
                'hide' => ['is_published' => false],
                'move' => ['category_id' => (int) $data['category_id']],
            };
            DB::transaction(function () use ($products, $changes): void {
                $products->each(fn (Product $product) => $product->update($changes));
                CatalogueIndex::write();
            });
        }

        $stones = $products->count() === 1 ? '1 stone' : $products->count().' stones';

        return $this->backToList($request)->with('status', match ($data['action']) {
            'show' => $stones.' shown on the website.',
            'hide' => $stones.' hidden from the website.',
            'move' => $stones.' moved to '.Category::query()->whereKey($data['category_id'])->value('name').'.',
            'delete' => $stones.' deleted.',
        });
    }

    public function create(): View
    {
        return $this->formView(new Product([
            'is_published' => true,
            'color' => '',
            'summary' => '',
            'finishes' => [],
            'applications' => [],
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $product = $this->save($request, new Product);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product saved.');
    }

    public function edit(Product $product): View
    {
        $product->load(['specs', 'images']);

        return $this->formView($product);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->save($request, $product);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->deleteStones(new Collection([$product]));

        return $this->backToList($request)->with('status', 'Stone deleted.');
    }

    public function duplicate(Product $product): RedirectResponse
    {
        $product->load(['specs', 'images']);

        $copy = DB::transaction(function () use ($product): Product {
            $copy = $product->replicate(['thickness', ...array_keys(Product::TEST_RESULTS), 'test_standard', 'test_date', 'data_sheet']);
            $copy->name = Str::limit($product->name.' copy', 200, '');
            $copy->slug = $this->uniqueCopySlug($product->slug);
            $copy->is_published = false;
            $copy->save();

            foreach ($product->specs as $spec) {
                $copy->specs()->create([
                    'label' => $spec->label,
                    'value' => $spec->value,
                    'position' => $spec->position,
                ]);
            }

            foreach ($product->images as $image) {
                $copy->images()->create([
                    'path' => $image->path,
                    'alt' => $image->alt,
                    'width' => $image->width,
                    'height' => $image->height,
                    'srcset' => $image->srcset,
                    'position' => $image->position,
                ]);
            }

            CatalogueIndex::write();

            return $copy;
        });

        return redirect()
            ->route('admin.products.edit', $copy)
            ->with('status', 'A hidden copy was created, without the thickness and test results. The original stone was not changed.');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function sorted(Builder $query, AdminList $list): Builder
    {
        $direction = $list->direction();

        return match ($list->sortKey()) {
            'material' => $query
                ->orderBy(Category::query()->select('name')->whereColumn('categories.id', 'products.category_id'), $direction)
                ->orderBy('name'),
            'updated' => $query->orderBy('updated_at', $direction)->orderBy('name'),
            default => $query->orderBy('name', $direction)->orderBy('id'),
        };
    }

    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.products.index', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
    }

    /**
     * Delete stones, then remove the photographs nothing else uses.
     *
     * @param  Collection<int, Product>  $products
     */
    private function deleteStones(Collection $products): void
    {
        $paths = ProductImage::query()->whereIn('product_id', $products->modelKeys())->pluck('path')
            ->filter(fn ($path): bool => is_string($path) && $path !== '')
            ->unique();
        $dataSheets = $products->pluck('data_sheet')->filter();

        DB::transaction(function () use ($products): void {
            $products->each(fn (Product $product) => $product->delete());
            CatalogueIndex::write();
        });

        $paths->reject(fn (string $path): bool => ProductImage::query()->where('path', $path)->exists() || Category::query()->where('image', $path)->exists())
            ->each(fn (string $path) => $this->uploads->delete($path));
        $dataSheets->each(fn (string $path) => $this->uploads->delete($path));
    }

    private function formView(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
            'specTemplates' => config('product_spec_templates', []),
            'imageDetails' => $this->imageDetails($product),
            'finishDifference' => $this->finishDifference($product),
        ]);
    }

    /**
     * What to tell the editor when the page text names other finishes than the finish list.
     */
    private function finishDifference(Product $product): ?string
    {
        $lists = app(FinishLists::class);
        $difference = $lists->difference($product);

        return $difference === null ? null : $lists->describe($difference);
    }

    /**
     * @return array<int, array{bytes: int|null, label: string|null}>
     */
    private function imageDetails(Product $product): array
    {
        if (! $product->exists) {
            return [];
        }

        $details = [];
        foreach ($product->images as $image) {
            $fullPath = public_path(str_replace('\\', '/', (string) $image->path));
            $bytes = is_file($fullPath) ? filesize($fullPath) : false;
            $details[$image->id] = [
                'bytes' => $bytes === false ? null : $bytes,
                'label' => $this->formatBytes($bytes === false ? null : $bytes),
            ];
        }

        return $details;
    }

    private function formatBytes(?int $bytes): ?string
    {
        if ($bytes === null) {
            return null;
        }

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024).' KB';
        }

        return number_format($bytes / 1048576, 1).' MB';
    }

    private function uniqueCopySlug(string $slug): string
    {
        $base = Str::limit($slug, 180, '');
        $candidate = $base.'-copy';
        $suffix = 2;

        while (Product::query()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-copy-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function save(Request $request, Product $product): Product
    {
        $request->merge([
            'slug' => $request->filled('slug')
                ? $request->string('slug')->toString()
                : Str::slug($request->string('name')->toString()),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('products', 'slug')->ignore($product->id)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'color' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:180'],
            'detail' => ['nullable', 'string'],
            'application' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['nullable', 'boolean'],
            'finishes_text' => [Rule::requiredIf(str_contains($request->input('detail').$request->input('application'), '{finishes}')), 'nullable', 'string', 'max:1000'],
            'applications_text' => ['nullable', 'string', 'max:1000'],
            'specs' => ['array'],
            'specs.*.label' => ['nullable', 'string', 'max:120', $this->notAnOwnField(...)],
            'specs.*.value' => ['nullable', 'string', 'max:1000'],
            'existing_images' => ['array'],
            'existing_images.*.alt' => ['nullable', 'string', 'max:255'],
            'existing_images.*.position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'remove_images' => ['array'],
            'remove_images.*' => ['integer'],
            'photos' => ['array'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photo_alts' => ['array'],
            'photo_alts.*' => ['nullable', 'string', 'max:255'],
            'thickness' => ['nullable', 'string', 'max:255'],
            ...array_fill_keys(array_keys(Product::TEST_RESULTS), ['nullable', 'string', 'max:255']),
            'test_standard' => ['nullable', 'string', 'max:255'],
            'test_date' => ['nullable', 'date', 'before_or_equal:today'],
            'data_sheet_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_data_sheet' => ['nullable', 'boolean'],
        ], [
            'data_sheet_file.mimes' => 'The data sheet must be a PDF file.',
            'data_sheet_file.max' => 'The data sheet must be 10 MB or smaller.',
            'finishes_text.required' => 'The page text shows this list where it says {finishes}. Add at least one finish.',
        ]);

        $category = Category::query()->findOrFail($data['category_id']);
        $filesToDelete = [];
        $previousDataSheet = $product->data_sheet;

        $saved = DB::transaction(function () use ($request, $product, $data, $category, &$filesToDelete): Product {
            $product->fill([
                'category_id' => $category->id,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'color' => $data['color'] ?? '',
                'summary' => $data['summary'] ?? '',
                'detail' => $data['detail'] ?? null,
                'application' => $data['application'] ?? null,
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'is_published' => $request->boolean('is_published'),
                'finishes' => $this->listFromText($data['finishes_text'] ?? ''),
                'applications' => $this->listFromText($data['applications_text'] ?? ''),
                ...Arr::only($data, ['thickness', ...array_keys(Product::TEST_RESULTS), 'test_standard', 'test_date']),
            ]);
            $dataSheet = $request->file('data_sheet_file');
            if ($dataSheet instanceof UploadedFile) {
                $product->data_sheet = $this->uploads->store($dataSheet, 'products/'.$category->slug.'/'.$product->slug, $product->slug.'-data-sheet-'.Str::lower(Str::random(8)).'.pdf');
            } elseif ($request->boolean('remove_data_sheet')) {
                $product->data_sheet = null;
            }
            $product->save();

            $this->syncSpecs($product, $data['specs'] ?? []);
            $filesToDelete = $this->syncImages($product, $category, $data, $request);

            CatalogueIndex::write();

            return $product;
        });

        foreach ($filesToDelete as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        if (is_string($previousDataSheet) && $previousDataSheet !== $saved->data_sheet) {
            $this->uploads->delete($previousDataSheet);
        }

        return $saved;
    }

    private function notAnOwnField(string $attribute, mixed $value, Closure $fail): void
    {
        if (in_array(mb_strtolower(trim((string) $value)), Product::OWN_FIELD_LABELS, true)) {
            $fail('“'.trim((string) $value).'” has a field of its own. Fill in that field and remove this row.');
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $specs
     */
    private function syncSpecs(Product $product, array $specs): void
    {
        $product->specs()->delete();
        $position = 0;

        foreach ($specs as $spec) {
            $label = trim((string) ($spec['label'] ?? ''));
            $value = trim((string) ($spec['value'] ?? ''));
            if ($label === '' || $value === '') {
                continue;
            }

            ProductSpec::query()->create([
                'product_id' => $product->id,
                'label' => $label,
                'value' => $value,
                'position' => $position++,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function syncImages(Product $product, Category $category, array $data, Request $request): array
    {
        $removeIds = collect($data['remove_images'] ?? [])->map(fn ($id) => (int) $id)->all();
        $filesToDelete = [];

        $product->images()->whereIn('id', $removeIds)->get()->each(function (ProductImage $image) use (&$filesToDelete): void {
            $path = $image->path;
            $image->delete();

            if (ProductImage::query()->where('path', $path)->exists() || Category::query()->where('image', $path)->exists()) {
                return;
            }

            $fullPath = $this->publicProductImagePath($path);
            if ($fullPath !== null) {
                $filesToDelete[] = $fullPath;
            }
        });

        foreach ($data['existing_images'] ?? [] as $id => $fields) {
            if (in_array((int) $id, $removeIds, true)) {
                continue;
            }

            $image = $product->images()->whereKey($id)->first();
            if (! $image instanceof ProductImage) {
                continue;
            }

            $alt = trim((string) ($fields['alt'] ?? ''));
            $image->update([
                'alt' => $alt !== '' ? $alt : $product->name,
                'position' => (int) ($fields['position'] ?? $image->position),
            ]);
        }

        $position = ((int) $product->images()->max('position')) + 1;
        $alts = $data['photo_alts'] ?? [];

        foreach ($request->file('photos', []) as $index => $photo) {
            if (! $photo instanceof UploadedFile) {
                continue;
            }

            $alt = trim((string) ($alts[$index] ?? ''));
            $this->storePhoto($product, $category, $photo, $alt !== '' ? $alt : $product->name, $position);
            $position++;
        }

        return $filesToDelete;
    }

    private function storePhoto(Product $product, Category $category, UploadedFile $photo, string $alt, int $position): void
    {
        $extension = strtolower((string) ($photo->guessExtension() ?: $photo->getClientOriginalExtension()));
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (! in_array($extension, ['jpg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'photos' => 'Each photo must be a JPG, PNG, or WebP file.',
            ]);
        }

        $base = Str::slug(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = ($base !== '' ? $base : 'stone').'-'.Str::lower(Str::random(8)).'.'.$extension;
        $relativePath = $this->uploads->store($photo, 'products/'.$category->slug.'/'.$product->slug, $filename);
        $this->pictures->ensure($relativePath);
        $absolute = $this->uploads->absolute($relativePath);
        $size = is_string($absolute) ? @getimagesize($absolute) : false;

        $product->images()->create([
            'path' => $relativePath,
            'alt' => $alt,
            'width' => is_array($size) ? $size[0] : null,
            'height' => is_array($size) ? $size[1] : null,
            'position' => $position,
        ]);
    }

    private function publicProductImagePath(string $path): ?string
    {
        $path = str_replace('\\', '/', $path);
        if (! str_starts_with($path, 'assets/img/products/') && ! str_starts_with($path, 'storage/products/')) {
            return null;
        }

        return $this->uploads->absolute($path);
    }

    /**
     * @return list<string>
     */
    private function listFromText(string $value): array
    {
        $parts = preg_split('/\s*,\s*/', trim($value)) ?: [];

        return array_values(array_unique(array_filter(
            array_map(trim(...), $parts),
            fn (string $part): bool => $part !== '',
        )));
    }
}
