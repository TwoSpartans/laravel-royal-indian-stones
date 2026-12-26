<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Compares the stones of one category from the details saved on each stone.
 */
final class StoneComparison
{
    /**
     * A detail that is the same for every stone is listed once in "shared" instead of filling a column.
     *
     * @param  Collection<int, Product>  $stones
     * @return array{shared: array<string, string>, columns: list<string>, rows: list<array{name: string, slug: string, values: array<string, string>}>}
     */
    public function present(Collection $stones): array
    {
        $rows = $stones->map(fn (Product $stone): array => [
            'name' => $stone->name,
            'slug' => $stone->slug,
            'values' => $this->details($stone),
        ])->values();

        $shared = [];
        $columns = [];
        foreach ($rows->flatMap(fn (array $row): array => array_keys($row['values']))->unique() as $label) {
            $values = $rows->map(fn (array $row): string => $row['values'][$label] ?? '')->unique();
            if ($rows->count() > 1 && $values->count() === 1) {
                $shared[$label] = $values->first();
            } else {
                $columns[] = $label;
            }
        }

        return ['shared' => $shared, 'columns' => $columns, 'rows' => $rows->all()];
    }

    /**
     * The test standard and date belong to one result, so they are shown only on the stone page.
     *
     * @return array<string, string>
     */
    private function details(Product $stone): array
    {
        $details = array_column($stone->specificationRows(), 'value', 'label');
        $finishes = $details['Finishes'] ?? $details['Finish'] ?? '';
        unset($details['Finishes'], $details['Finish'], $details['Colour'], $details['Test standard'], $details['Test date']);

        return array_filter([
            'Colour' => (string) $stone->color,
            'Finishes' => $finishes,
            'Used for' => implode(', ', $stone->applications ?? []),
            ...$details,
        ], filled(...));
    }
}
