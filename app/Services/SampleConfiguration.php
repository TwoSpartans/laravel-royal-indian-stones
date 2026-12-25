<?php

namespace App\Services;

use App\Enums\SampleMode;
use App\Models\CategorySampleProfile;
use App\Models\CategorySizeGrade;
use App\Models\Product;
use App\Models\ProductSampleConfig;
use App\Models\ProductSizeGrade;
use App\Models\SampleSetting;
use App\Models\SampleSize;
use App\Models\SampleSizeGrade;
use App\Support\SampleDefaults;
use Illuminate\Support\Collection;

class SampleConfiguration
{
    /**
     * Relations needed to resolve a product without further queries.
     *
     * @var list<string>
     */
    public const RELATIONS = ['category.sampleProfile', 'category.sizeGrades', 'sampleConfig', 'sizeGrades'];

    private ?SampleSetting $settings = null;

    /** @var Collection<int, SampleSize>|null */
    private ?Collection $offeredSizes = null;

    /** @var Collection<int, SampleSizeGrade>|null */
    private ?Collection $gradeNames = null;

    public function settings(): SampleSetting
    {
        return $this->settings ??= SampleSetting::current();
    }

    /**
     * @return array<string, mixed>
     */
    public function forProduct(Product $product): array
    {
        $product->loadMissing([...self::RELATIONS, 'images']);

        $settings = $this->settings();
        $profile = $product->category?->sampleProfile;
        $config = $product->sampleConfig;

        $mode = $this->mode($product, $profile, $config);
        $enabled = $this->enabled($product, $profile, $config, $mode);
        $image = $config?->sample_image_path ?: $product->catalogueImage()?->path;

        $payload = [
            'product_id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->category?->name ?? '',
            'category_slug' => $product->category?->slug ?? '',
            'image' => $image,
            'mode' => $mode->value,
            'enabled' => $enabled,
            'representative_material' => (bool) ($config?->representative_material),
            'sample_dimensions' => $this->firstFilled($config?->sample_dimensions, $profile?->sample_dimensions, $settings->standard_sample_dimensions),
            'finishes' => $this->finishes($product),
            'disclaimer' => $settings->variation_disclaimer,
            'weight_disclaimer' => $settings->weight_piece_disclaimer,
            'shipping_is_free' => (bool) $settings->shipping_is_free,
            'currency' => $settings->currency,
            'grades' => [],
            'pricing' => $this->standardPricing($settings, $profile, $config),
            'sizes' => [],
        ];
        if ($mode === SampleMode::Standard) {
            $payload['sizes'] = $this->sizes($payload['sample_dimensions'], $payload['pricing'], $config);
        }

        if ($mode === SampleMode::Weight) {
            $payload['grades'] = $this->grades($product, $settings, $profile, $config);
            $payload['enabled'] = $enabled && $payload['grades'] !== [];
        }

        if ($mode === SampleMode::Standard && $payload['finishes'] === []) {
            $payload['finishes'] = ['Natural'];
        }

        return $payload;
    }

    public function isOffered(Product $product): bool
    {
        $product->loadMissing(self::RELATIONS);
        $config = $product->sampleConfig;
        $profile = $product->category?->sampleProfile;
        $mode = $this->mode($product, $profile, $config);

        return $this->enabled($product, $profile, $config, $mode)
            && ($mode !== SampleMode::Weight || $this->grades($product, $this->settings(), $profile, $config) !== []);
    }

    /**
     * The default size first, then the extra sizes that have a price. A stone with its own dimensions offers only those.
     *
     * @param  array{first: float, additional: float}  $pricing
     * @return list<array{id: int|null, dimensions: string, first: float, additional: float}>
     */
    private function sizes(string $dimensions, array $pricing, ?ProductSampleConfig $config): array
    {
        $sizes = [['id' => null, 'dimensions' => $dimensions, ...$pricing]];
        if (filled($config?->sample_dimensions) || $config?->representative_material) {
            return $sizes;
        }

        $this->offeredSizes ??= SampleSize::query()->offered()->get();
        foreach ($this->offeredSizes as $size) {
            $sizes[] = [
                'id' => $size->id,
                'dimensions' => $size->dimensions,
                'first' => (float) $size->first_price,
                'additional' => (float) $size->additional_price,
            ];
        }

        return $sizes;
    }

    private function mode(Product $product, ?CategorySampleProfile $profile, ?ProductSampleConfig $config): SampleMode
    {
        if ($this->isStoneArticle($product)) {
            if ($this->offersRepresentativeArticle($product, $config)) {
                if ($config?->sample_mode instanceof SampleMode && $config->sample_mode !== SampleMode::Disabled) {
                    return $config->sample_mode;
                }

                return SampleMode::Standard;
            }

            return SampleMode::Disabled;
        }

        if ($config?->sample_mode instanceof SampleMode) {
            return $config->sample_mode;
        }

        if ($profile?->sample_mode instanceof SampleMode) {
            return $profile->sample_mode;
        }

        return SampleDefaults::modeFor($product->category?->slug);
    }

    private function enabled(Product $product, ?CategorySampleProfile $profile, ?ProductSampleConfig $config, SampleMode $mode): bool
    {
        if ($this->isStoneArticle($product)) {
            return $this->offersRepresentativeArticle($product, $config);
        }

        if ($mode === SampleMode::Disabled) {
            return false;
        }

        if ($config !== null && $config->samples_enabled !== null) {
            return (bool) $config->samples_enabled;
        }

        if ($profile !== null) {
            return (bool) $profile->samples_enabled;
        }

        return true;
    }

    private function isStoneArticle(Product $product): bool
    {
        return in_array($product->category?->slug, SampleDefaults::DISABLED_CATEGORY_SLUGS, true);
    }

    private function offersRepresentativeArticle(Product $product, ?ProductSampleConfig $config): bool
    {
        return $this->isStoneArticle($product)
            && $config?->samples_enabled === true
            && (bool) $config->representative_material;
    }

    /**
     * @return list<string>
     */
    private function finishes(Product $product): array
    {
        return array_values(array_filter(
            array_map(fn (mixed $finish): string => trim((string) $finish), $product->finishes ?? []),
            fn (string $finish): bool => $finish !== '',
        ));
    }

    /**
     * @return array{first: float, additional: float}
     */
    private function standardPricing(SampleSetting $settings, ?CategorySampleProfile $profile, ?ProductSampleConfig $config): array
    {
        return [
            'first' => (float) $this->firstFilled($config?->standard_first_price, $profile?->standard_first_price, $settings->standard_first_price),
            'additional' => (float) $this->firstFilled($config?->standard_additional_price, $profile?->standard_additional_price, $settings->standard_additional_price),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function grades(Product $product, SampleSetting $settings, ?CategorySampleProfile $profile, ?ProductSampleConfig $config): array
    {
        $this->gradeNames ??= SampleSizeGrade::query()->orderBy('position')->get();
        $categoryGrades = $product->category?->sizeGrades?->keyBy('sample_size_grade_id') ?? collect();
        $productGrades = $product->sizeGrades->keyBy('sample_size_grade_id');
        $available = [];

        foreach ($this->gradeNames as $grade) {
            $resolved = $this->resolveGrade(
                $grade,
                $productGrades->get($grade->id),
                $categoryGrades->get($grade->id),
                $settings,
                $profile,
                $config,
                $product,
            );
            if ($resolved !== null) {
                $available[] = $resolved;
            }
        }

        return $available;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveGrade(
        SampleSizeGrade $grade,
        ?ProductSizeGrade $productGrade,
        ?CategorySizeGrade $categoryGrade,
        SampleSetting $settings,
        ?CategorySampleProfile $profile,
        ?ProductSampleConfig $config,
        Product $product,
    ): ?array {
        $available = $productGrade?->is_available;
        if ($available === null) {
            $available = $categoryGrade?->is_available;
        }
        if ($available !== true) {
            return null;
        }

        $minDimension = $this->firstFilled($productGrade?->min_dimension, $categoryGrade?->min_dimension);
        $maxDimension = $this->firstFilled($productGrade?->max_dimension, $categoryGrade?->max_dimension);
        $exact = $this->firstFilled($productGrade?->exact_dimensions, $categoryGrade?->exact_dimensions);
        if ($exact === null && $minDimension === null && $maxDimension === null) {
            return null;
        }

        $unit = (string) $this->firstFilled($productGrade?->measurement_unit, $categoryGrade?->measurement_unit, 'mm');
        $finishes = $productGrade?->finishes ?: $categoryGrade?->finishes ?: $this->finishes($product);
        $finishes = array_values(array_filter(array_map(fn (mixed $finish): string => trim((string) $finish), $finishes ?? [])));
        if ($finishes === []) {
            $finishes = ['Natural'];
        }

        $minWeight = (float) $this->firstFilled(
            $productGrade?->min_weight_kg,
            $categoryGrade?->min_weight_kg,
            $config?->weight_base_kg,
            $profile?->weight_base_kg,
            $settings->weight_base_kg,
        );
        $maxWeight = (float) $this->firstFilled(
            $productGrade?->max_weight_kg,
            $categoryGrade?->max_weight_kg,
            $config?->weight_max_kg,
            $profile?->weight_max_kg,
            $settings->weight_max_kg,
        );
        $increment = (float) $this->firstFilled(
            $productGrade?->weight_increment_kg,
            $categoryGrade?->weight_increment_kg,
            $config?->weight_increment_kg,
            $profile?->weight_increment_kg,
            $settings->weight_increment_kg,
        );
        $basePrice = (float) $this->firstFilled(
            $productGrade?->base_price,
            $categoryGrade?->base_price,
            $config?->weight_base_price,
            $profile?->weight_base_price,
            $settings->weight_base_price,
        );
        $additional = (float) $this->firstFilled(
            $productGrade?->additional_price_per_kg,
            $categoryGrade?->additional_price_per_kg,
            $config?->weight_additional_price_per_kg,
            $profile?->weight_additional_price_per_kg,
            $settings->weight_additional_price_per_kg,
        );
        $includedKg = (float) $this->firstFilled(
            $config?->weight_base_kg,
            $profile?->weight_base_kg,
            $settings->weight_base_kg,
        );

        return [
            'id' => $grade->id,
            'key' => $grade->key,
            'name' => $grade->name,
            'min_dimension' => $minDimension !== null ? (float) $minDimension : null,
            'max_dimension' => $maxDimension !== null ? (float) $maxDimension : null,
            'measurement_unit' => $unit,
            'exact_dimensions' => $exact,
            'range_label' => $this->rangeLabel($exact, $minDimension, $maxDimension, $unit),
            'finishes' => $finishes,
            'image' => $productGrade?->sample_image_path ?: $categoryGrade?->sample_image_path ?: $config?->sample_image_path,
            'min_weight_kg' => $minWeight,
            'max_weight_kg' => $maxWeight,
            'weight_increment_kg' => $increment > 0 ? $increment : 1,
            'included_kg' => $includedKg,
            'base_price' => $basePrice,
            'additional_price_per_kg' => $additional,
            'custom_pricing' => $productGrade?->base_price !== null
                || $productGrade?->additional_price_per_kg !== null
                || $config?->weight_base_price !== null
                || $config?->weight_additional_price_per_kg !== null
                || $config?->weight_base_kg !== null,
        ];
    }

    private function rangeLabel(mixed $exact, mixed $min, mixed $max, string $unit): string
    {
        if (is_string($exact) && trim($exact) !== '') {
            return trim($exact);
        }
        if ($min !== null && $max !== null) {
            return rtrim(rtrim(number_format((float) $min, 2, '.', ''), '0'), '.').'–'.rtrim(rtrim(number_format((float) $max, 2, '.', ''), '0'), '.').' '.$unit;
        }
        if ($min !== null) {
            return 'From '.rtrim(rtrim(number_format((float) $min, 2, '.', ''), '0'), '.').' '.$unit;
        }
        if ($max !== null) {
            return 'Up to '.rtrim(rtrim(number_format((float) $max, 2, '.', ''), '0'), '.').' '.$unit;
        }

        return '';
    }

    private function firstFilled(mixed ...$values): mixed
    {
        foreach ($values as $value) {
            if ($value === null) {
                continue;
            }
            if (is_string($value) && trim($value) === '') {
                continue;
            }

            return $value;
        }

        return null;
    }
}
