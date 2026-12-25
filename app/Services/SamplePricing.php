<?php

namespace App\Services;

use App\Models\SampleCart;
use App\Models\SampleCartItem;
use App\Models\SampleSetting;
use App\Support\SampleDefaults;

class SamplePricing
{
    public function __construct(private SampleConfiguration $configuration) {}

    /**
     * @return array<string, mixed>
     */
    public function quote(?SampleCart $cart): array
    {
        SampleDefaults::ensure();
        $settings = SampleSetting::current();

        if (! $cart instanceof SampleCart) {
            return $this->emptyQuote($settings);
        }

        $cart->loadMissing(['items.product.category', 'items.product.images', 'items.product.sampleConfig', 'items.grade']);
        $lines = [];
        $standardCount = 0;
        $standardGroups = [];
        $weightGroups = [];

        foreach ($cart->items as $item) {
            $product = $item->product;
            if ($product === null || ! $product->is_published) {
                continue;
            }

            $resolved = $this->configuration->forProduct($product);
            if (! $resolved['enabled']) {
                continue;
            }

            $line = $this->line($item, $resolved);
            if ($line === null) {
                continue;
            }

            $lines[] = $line;

            if ($line['kind'] === 'standard') {
                $standardCount += $line['quantity'];
                $groupKey = $line['pricing_group'];
                if (! isset($standardGroups[$groupKey])) {
                    $standardGroups[$groupKey] = [
                        'key' => $groupKey,
                        'label' => $line['group_label'],
                        'quantity' => 0,
                        'first' => $line['first_price'],
                        'additional' => $line['additional_price'],
                    ];
                }
                $standardGroups[$groupKey]['quantity'] += $line['quantity'];
            } else {
                $groupKey = $line['pricing_group'];
                if (! isset($weightGroups[$groupKey])) {
                    $weightGroups[$groupKey] = [
                        'key' => $groupKey,
                        'label' => $line['group_label'],
                        'weight_kg' => 0.0,
                        'included_kg' => $line['included_kg'],
                        'base_price' => $line['base_price'],
                        'additional_price_per_kg' => $line['additional_price_per_kg'],
                    ];
                }
                $weightGroups[$groupKey]['weight_kg'] += $line['weight_kg'];
            }
        }

        if ($lines === []) {
            return $this->emptyQuote($settings);
        }

        $groups = [];
        $subtotal = 0.0;

        foreach ($standardGroups as $group) {
            $amount = $this->standardTotal($group['quantity'], $group['first'], $group['additional']);
            $groups[] = [
                'key' => $group['key'],
                'label' => $group['label'],
                'quantity' => $group['quantity'],
                'amount' => $amount,
                'formula' => $group['quantity'] === 1
                    ? 'First sample'
                    : 'First sample + '.($group['quantity'] - 1).' additional',
            ];
            $subtotal += $amount;
        }

        foreach ($weightGroups as $group) {
            $amount = $this->weightTotal(
                $group['weight_kg'],
                $group['included_kg'],
                $group['base_price'],
                $group['additional_price_per_kg'],
            );
            $groups[] = [
                'key' => $group['key'],
                'label' => $group['label'],
                'weight_kg' => $group['weight_kg'],
                'amount' => $amount,
                'formula' => $this->weightFormula($group),
            ];
            $subtotal += $amount;
        }

        $shipping = $settings->shipping_is_free ? 0.0 : (float) $settings->shipping_amount;

        return [
            'currency' => $settings->currency,
            'lines' => $lines,
            'groups' => $groups,
            'standard_count' => $standardCount,
            'subtotal' => round($subtotal, 2),
            'shipping' => round($shipping, 2),
            'shipping_is_free' => (bool) $settings->shipping_is_free,
            'total' => round($subtotal + $shipping, 2),
            'item_count' => array_sum(array_map(
                fn (array $line): int => $line['kind'] === 'standard' ? $line['quantity'] : 1,
                $lines,
            )),
        ];
    }

    public function standardTotal(int $count, float $first, float $additional): float
    {
        if ($count <= 0) {
            return 0.0;
        }

        return round($first + (($count - 1) * $additional), 2);
    }

    public function weightTotal(float $weight, float $includedKg, float $base, float $additional): float
    {
        if ($weight <= 0) {
            return 0.0;
        }

        $extra = max(0, $weight - $includedKg);

        return round($base + ($extra * $additional), 2);
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @return array<string, mixed>|null
     */
    private function line(SampleCartItem $item, array $resolved): ?array
    {
        $product = $item->product;
        $image = $product->catalogueImage()?->path;

        if ($item->kind === 'standard') {
            $finish = trim((string) $item->finish);
            if ($finish === '' || ! in_array($finish, $resolved['finishes'], true)) {
                return null;
            }
            $quantity = max(1, (int) $item->quantity);
            $first = (float) $resolved['pricing']['first'];
            $additional = (float) $resolved['pricing']['additional'];
            $settings = SampleSetting::current();
            $custom = abs($first - (float) $settings->standard_first_price) > 0.001
                || abs($additional - (float) $settings->standard_additional_price) > 0.001;
            $groupKey = $custom
                ? 'standard:'.$product->id.':'.number_format($first, 2, '.', '').':'.number_format($additional, 2, '.', '')
                : 'standard';

            return [
                'id' => $item->id,
                'kind' => 'standard',
                'product_id' => $product->id,
                'slug' => $product->slug,
                'name' => $product->name,
                'category' => $product->category?->name ?? '',
                'image' => $image,
                'finish' => $finish,
                'sample_dimensions' => $resolved['sample_dimensions'],
                'quantity' => $quantity,
                'weight_kg' => null,
                'grade_id' => null,
                'grade_name' => null,
                'range_label' => null,
                'first_price' => $first,
                'additional_price' => $additional,
                'pricing_group' => $groupKey,
                'group_label' => $custom ? $product->name.' samples' : 'Standard samples',
            ];
        }

        $grade = collect($resolved['grades'])->firstWhere('id', $item->sample_size_grade_id);
        if (! is_array($grade)) {
            return null;
        }

        $finish = trim((string) $item->finish);
        if ($finish === '' || ! in_array($finish, $grade['finishes'], true)) {
            return null;
        }

        $weight = (float) $item->weight_kg;
        if (! $this->validWeight($weight, $grade)) {
            return null;
        }

        $settings = SampleSetting::current();
        $combine = (bool) $settings->combine_matching_weight_rules && ! $grade['custom_pricing'];
        $groupKey = $combine
            ? 'weight:'.implode(':', [
                number_format((float) $grade['included_kg'], 2, '.', ''),
                number_format((float) $grade['base_price'], 2, '.', ''),
                number_format((float) $grade['additional_price_per_kg'], 2, '.', ''),
            ])
            : 'weight-item:'.$item->id;

        return [
            'id' => $item->id,
            'kind' => 'weight',
            'product_id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->category?->name ?? '',
            'image' => $grade['image'] ?: $image,
            'finish' => $finish,
            'sample_dimensions' => $grade['range_label'],
            'quantity' => 1,
            'weight_kg' => $weight,
            'grade_id' => $grade['id'],
            'grade_name' => $grade['name'],
            'range_label' => $grade['range_label'],
            'min_weight_kg' => $grade['min_weight_kg'],
            'max_weight_kg' => $grade['max_weight_kg'],
            'weight_increment_kg' => $grade['weight_increment_kg'],
            'included_kg' => $grade['included_kg'],
            'base_price' => $grade['base_price'],
            'additional_price_per_kg' => $grade['additional_price_per_kg'],
            'pricing_group' => $groupKey,
            'group_label' => $combine ? 'Weight-based samples' : $product->name.' · '.$grade['name'],
        ];
    }

    /**
     * @param  array<string, mixed>  $grade
     */
    public function validWeight(float $weight, array $grade): bool
    {
        $min = (float) $grade['min_weight_kg'];
        $max = (float) $grade['max_weight_kg'];
        $increment = (float) $grade['weight_increment_kg'];
        if ($weight < $min || $weight > $max || $increment <= 0) {
            return false;
        }

        $steps = ($weight - $min) / $increment;

        return abs($steps - round($steps)) < 0.001;
    }

    /**
     * @param  array<string, mixed>  $group
     */
    private function weightFormula(array $group): string
    {
        $extra = max(0, $group['weight_kg'] - $group['included_kg']);
        if ($extra <= 0) {
            return 'First '.$this->kg($group['included_kg']).' kg';
        }

        return 'First '.$this->kg($group['included_kg']).' kg + '.$this->kg($extra).' kg additional';
    }

    private function kg(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyQuote(SampleSetting $settings): array
    {
        return [
            'currency' => $settings->currency,
            'lines' => [],
            'groups' => [],
            'standard_count' => 0,
            'subtotal' => 0.0,
            'shipping' => 0.0,
            'shipping_is_free' => (bool) $settings->shipping_is_free,
            'total' => 0.0,
            'item_count' => 0,
        ];
    }
}
