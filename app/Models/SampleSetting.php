<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'standard_first_price',
    'standard_additional_price',
    'standard_sample_dimensions',
    'weight_base_kg',
    'weight_base_price',
    'weight_additional_price_per_kg',
    'weight_increment_kg',
    'weight_max_kg',
    'combine_matching_weight_rules',
    'shipping_is_free',
    'shipping_amount',
    'dispatch_time',
    'refund_note',
    'currency',
    'variation_disclaimer',
    'weight_piece_disclaimer',
])]
class SampleSetting extends Model
{
    protected function casts(): array
    {
        return [
            'standard_first_price' => 'decimal:2',
            'standard_additional_price' => 'decimal:2',
            'weight_base_kg' => 'decimal:2',
            'weight_base_price' => 'decimal:2',
            'weight_additional_price_per_kg' => 'decimal:2',
            'weight_increment_kg' => 'decimal:2',
            'weight_max_kg' => 'decimal:2',
            'combine_matching_weight_rules' => 'boolean',
            'shipping_is_free' => 'boolean',
            'shipping_amount' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        $settings = self::query()->first();
        if ($settings instanceof self) {
            return $settings;
        }

        return self::query()->create([
            'standard_sample_dimensions' => '15 × 15 cm',
            'dispatch_time' => '5–7 working days',
            'refund_note' => 'Sample orders are non-refundable.',
            'variation_disclaimer' => 'Natural stone varies in shade, veining and texture. The sample represents the material, and the supplied pieces may differ slightly from the photographs.',
            'weight_piece_disclaimer' => 'Pebble, cobble and chip samples are supplied by weight. Larger stones generally result in fewer pieces for the same weight, so actual piece counts may vary.',
        ]);
    }
}
