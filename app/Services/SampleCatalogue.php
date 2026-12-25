<?php

namespace App\Services;

use App\Enums\SampleMode;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The stones a customer can order a sample of, with search and filters.
 */
class SampleCatalogue
{
    public const PER_PAGE = 24;

    /**
     * Product colours are free text, so they are grouped by the words they contain.
     *
     * @var array<string, array{label: string, words: list<string>}>
     */
    private const COLOURS = [
        'white' => ['label' => 'White and ivory', 'words' => ['white', 'ivory']],
        'beige' => ['label' => 'Beige', 'words' => ['beige', 'buff', 'camel']],
        'yellow' => ['label' => 'Yellow and gold', 'words' => ['yellow', 'gold', 'honey', 'lemon']],
        'brown' => ['label' => 'Brown', 'words' => ['brown', 'teak', 'chocolate', 'autumn', 'automn']],
        'red' => ['label' => 'Red', 'words' => ['red']],
        'pink' => ['label' => 'Pink and purple', 'words' => ['pink', 'purple']],
        'green' => ['label' => 'Green and mint', 'words' => ['green', 'mint']],
        'blue' => ['label' => 'Blue', 'words' => ['blue', 'aqua']],
        'grey' => ['label' => 'Grey and silver', 'words' => ['grey', 'gray', 'silver']],
        'black' => ['label' => 'Black', 'words' => ['black']],
        'multi' => ['label' => 'Multicolour', 'words' => ['multi', 'rainbow', 'blend']],
    ];

    public function __construct(private SampleConfiguration $configuration) {}

    /**
     * @param  array{q: string, type: string, colour: string, finish: string}  $filters
     * @return array{stones: Paginator, types: Collection<string, string>, colours: Collection<string, string>, finishes: Collection<int, string>}
     */
    public function browse(array $filters, int $page, string $path): array
    {
        $offered = Product::query()
            ->published()
            ->select(['id', 'category_id', 'name', 'slug', 'color', 'finishes'])
            ->with(SampleConfiguration::RELATIONS)
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $product): bool => $this->configuration->isOffered($product));

        $matches = $offered->filter(fn (Product $product): bool => $this->matches($product, $filters))->values();
        $lastPage = max(1, (int) ceil($matches->count() / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $shown = $matches->forPage($page, self::PER_PAGE)->values();
        $shown->load('images');

        return [
            'stones' => (new LengthAwarePaginator($shown->map($this->card(...)), $matches->count(), self::PER_PAGE, $page, ['path' => $path]))
                ->appends(array_filter($filters, filled(...))),
            'types' => $offered->pluck('category.name', 'category.slug')->sort(),
            'colours' => collect(self::COLOURS)
                ->filter(fn (array $colour, string $key): bool => $offered->contains(fn (Product $product): bool => $this->hasColour($product, $key)))
                ->map(fn (array $colour): string => $colour['label']),
            'finishes' => $offered->flatMap(fn (Product $product): array => $product->finishes ?? [])->countBy()->sortDesc()->keys(),
        ];
    }

    /**
     * @return array{id: int, slug: string, name: string, type: string, image: string|null, finishes: list<string>, sizes: int}
     */
    private function card(Product $product): array
    {
        $resolved = $this->configuration->forProduct($product);
        $byWeight = $resolved['mode'] === SampleMode::Weight->value;

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'type' => $resolved['category'],
            'image' => $resolved['image'],
            'finishes' => $byWeight
                ? collect($resolved['grades'])->pluck('finishes')->flatten()->unique()->values()->all()
                : $resolved['finishes'],
            'sizes' => count($byWeight ? $resolved['grades'] : $resolved['sizes']),
        ];
    }

    /**
     * @param  array{q: string, type: string, colour: string, finish: string}  $filters
     */
    private function matches(Product $product, array $filters): bool
    {
        if ($filters['type'] !== '' && $product->category?->slug !== $filters['type']) {
            return false;
        }
        if ($filters['colour'] !== '' && ! $this->hasColour($product, $filters['colour'])) {
            return false;
        }
        if ($filters['finish'] !== '' && ! in_array($filters['finish'], $product->finishes ?? [], true)) {
            return false;
        }

        $text = Str::lower(implode(' ', [$product->name, $product->category?->name, $product->color, ...($product->finishes ?? [])]));

        return Str::of($filters['q'])->lower()->split('/\s+/', flags: PREG_SPLIT_NO_EMPTY)
            ->every(fn (string $word): bool => str_contains($text, $word));
    }

    private function hasColour(Product $product, string $key): bool
    {
        return Str::contains(Str::lower((string) $product->color), self::COLOURS[$key]['words'] ?? []);
    }
}
