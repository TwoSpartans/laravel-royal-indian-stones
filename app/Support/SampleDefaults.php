<?php

namespace App\Support;

use App\Enums\SampleMode;
use App\Models\Category;
use App\Models\CategorySampleProfile;
use App\Models\SampleCountry;
use App\Models\SampleSetting;
use App\Models\SampleSizeGrade;

class SampleDefaults
{
    /**
     * @var list<array{key: string, name: string}>
     */
    public const GRADES = [
        ['key' => 'super_fine', 'name' => 'Super Fine'],
        ['key' => 'fine', 'name' => 'Fine'],
        ['key' => 'small', 'name' => 'Small'],
        ['key' => 'medium', 'name' => 'Medium'],
        ['key' => 'large', 'name' => 'Large'],
        ['key' => 'extra_large', 'name' => 'Extra Large'],
    ];

    /**
     * @var list<string>
     */
    public const WEIGHT_CATEGORY_SLUGS = [
        'stone-pebbles',
        'stone-cobbles',
        'stone-chips',
    ];

    /**
     * @var list<string>
     */
    public const DISABLED_CATEGORY_SLUGS = [
        'stone-articles',
    ];

    /**
     * @var list<array{iso2: string, name: string}>
     */
    public const COUNTRIES = [
        ['iso2' => 'US', 'name' => 'United States'],
        ['iso2' => 'GB', 'name' => 'United Kingdom'],
        ['iso2' => 'CA', 'name' => 'Canada'],
        ['iso2' => 'AU', 'name' => 'Australia'],
        ['iso2' => 'AE', 'name' => 'United Arab Emirates'],
        ['iso2' => 'SA', 'name' => 'Saudi Arabia'],
        ['iso2' => 'DE', 'name' => 'Germany'],
        ['iso2' => 'FR', 'name' => 'France'],
        ['iso2' => 'NL', 'name' => 'Netherlands'],
        ['iso2' => 'IT', 'name' => 'Italy'],
        ['iso2' => 'ES', 'name' => 'Spain'],
        ['iso2' => 'BE', 'name' => 'Belgium'],
        ['iso2' => 'CH', 'name' => 'Switzerland'],
        ['iso2' => 'SE', 'name' => 'Sweden'],
        ['iso2' => 'NO', 'name' => 'Norway'],
        ['iso2' => 'DK', 'name' => 'Denmark'],
        ['iso2' => 'IE', 'name' => 'Ireland'],
        ['iso2' => 'NZ', 'name' => 'New Zealand'],
        ['iso2' => 'SG', 'name' => 'Singapore'],
        ['iso2' => 'MY', 'name' => 'Malaysia'],
        ['iso2' => 'JP', 'name' => 'Japan'],
        ['iso2' => 'KR', 'name' => 'South Korea'],
        ['iso2' => 'QA', 'name' => 'Qatar'],
        ['iso2' => 'KW', 'name' => 'Kuwait'],
        ['iso2' => 'OM', 'name' => 'Oman'],
        ['iso2' => 'BH', 'name' => 'Bahrain'],
        ['iso2' => 'ZA', 'name' => 'South Africa'],
        ['iso2' => 'IN', 'name' => 'India'],
    ];

    public static function ensure(): void
    {
        SampleSetting::current();

        foreach (self::GRADES as $index => $grade) {
            SampleSizeGrade::query()->firstOrCreate(
                ['key' => $grade['key']],
                ['name' => $grade['name'], 'position' => $index + 1],
            );
        }

        foreach (self::COUNTRIES as $index => $country) {
            SampleCountry::query()->firstOrCreate(
                ['iso2' => $country['iso2']],
                ['name' => $country['name'], 'is_supported' => true, 'position' => $index + 1],
            );
        }

        Category::query()->each(function (Category $category): void {
            if ($category->sampleProfile()->exists()) {
                return;
            }

            $mode = SampleMode::Standard;
            $enabled = true;
            if (in_array($category->slug, self::WEIGHT_CATEGORY_SLUGS, true)) {
                $mode = SampleMode::Weight;
            }
            if (in_array($category->slug, self::DISABLED_CATEGORY_SLUGS, true)) {
                $mode = SampleMode::Disabled;
                $enabled = false;
            }

            CategorySampleProfile::query()->create([
                'category_id' => $category->id,
                'sample_mode' => $mode,
                'samples_enabled' => $enabled,
            ]);
        });
    }
}
