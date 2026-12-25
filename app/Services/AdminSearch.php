<?php

namespace App\Services;

use App\Models\Catalogue;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Post;
use App\Models\Product;
use App\Models\SampleOrder;
use App\Support\AdminNavigation;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AdminSearch
{
    private const PER_GROUP = 8;

    /**
     * Matching records in every section, grouped, leaving out groups with no match.
     *
     * @return list<array{title: string, total: int, all: string|null, items: list<array{title: string, note: string, url: string}>}>
     */
    public function find(string $term): array
    {
        $groups = [
            $this->pages($term),
            $this->group('Products', Product::query()->with('category')->orderBy('name'), ['name', 'slug', 'color'], $term, fn (Product $product): array => [
                'title' => $product->name,
                'note' => trim(($product->category?->name ?? '').($product->is_published ? '' : ', hidden'), ', '),
                'url' => route('admin.products.edit', $product),
            ], route('admin.products.index', ['q' => $term])),
            $this->group('Categories', Category::query()->orderBy('name'), ['name', 'slug'], $term, fn (Category $category): array => [
                'title' => $category->name,
                'note' => '/'.$category->slug,
                'url' => route('admin.categories.edit', $category),
            ]),
            $this->group('Sample orders', SampleOrder::query()->latest(), ['reference', 'customer_name', 'company_name', 'email', 'phone'], $term, fn (SampleOrder $order): array => [
                'title' => $order->reference,
                'note' => $order->customer_name.', '.$order->status->label(),
                'url' => route('admin.sample-orders.show', $order),
            ]),
            $this->group('Bulk inquiries', Enquiry::query()->where('inquiry_type', 'bulk_export')->latest(), ['reference', 'name', 'company_name', 'email', 'product'], $term, fn (Enquiry $enquiry): array => [
                'title' => $enquiry->reference ?: 'Inquiry '.$enquiry->id,
                'note' => $enquiry->name.', '.$enquiry->email,
                'url' => route('admin.inquiries.show', $enquiry),
            ]),
            $this->group('Messages', $this->messages(), ['name', 'email', 'subject', 'message', 'product'], $term, fn (Enquiry $enquiry): array => [
                'title' => $enquiry->subject ?: 'Message from '.$enquiry->name,
                'note' => $enquiry->name.', '.$enquiry->email,
                'url' => route('admin.enquiries').'#message-'.$enquiry->id,
            ]),
            $this->group('Articles', Post::query()->orderBy('title'), ['title', 'slug'], $term, fn (Post $post): array => [
                'title' => $post->title,
                'note' => '/'.$post->slug,
                'url' => route('admin.posts.studio', $post),
            ]),
            $this->group('PDF catalogues', Catalogue::query()->orderBy('title'), ['title', 'slug'], $term, fn (Catalogue $catalogue): array => [
                'title' => $catalogue->title,
                'note' => '/'.$catalogue->slug,
                'url' => route('admin.catalogues.edit', $catalogue),
            ]),
        ];

        return array_values(array_filter($groups, fn (array $group): bool => $group['total'] > 0));
    }

    /**
     * @return Builder<Enquiry>
     */
    private function messages(): Builder
    {
        return Enquiry::query()
            ->where(fn (Builder $query) => $query->where('inquiry_type', 'contact')->orWhereNull('inquiry_type'))
            ->latest();
    }

    /**
     * @return array{title: string, total: int, all: null, items: list<array{title: string, note: string, url: string}>}
     */
    private function pages(string $term): array
    {
        $items = [];
        foreach (AdminNavigation::groups() as $group) {
            foreach ($group['items'] as $item) {
                if (mb_stripos($item['label'], $term) !== false) {
                    $items[] = ['title' => $item['label'], 'note' => 'Open this section', 'url' => route($item['route'])];
                }
            }
        }

        return ['title' => 'Sections', 'total' => count($items), 'all' => null, 'items' => $items];
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  list<string>  $columns
     * @param  Closure(mixed): array{title: string, note: string, url: string}  $present
     * @return array{title: string, total: int, all: string|null, items: list<array{title: string, note: string, url: string}>}
     */
    private function group(string $title, Builder $query, array $columns, string $term, Closure $present, ?string $all = null): array
    {
        $query->whereAny($columns, 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%');
        $total = (clone $query)->count();

        return [
            'title' => $title,
            'total' => $total,
            'all' => $total > self::PER_GROUP ? $all : null,
            'items' => $total === 0 ? [] : array_values($query->limit(self::PER_GROUP)->get()->map($present)->all()),
        ];
    }
}
