<?php

namespace App\Models;

use App\Enums\SampleMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'samples_enabled',
    'sample_mode',
    'sample_dimensions',
    'sample_image_path',
    'representative_material',
    'standard_first_price',
    'standard_additional_price',
    'weight_base_kg',
    'weight_base_price',
    'weight_additional_price_per_kg',
    'weight_increment_kg',
    'weight_max_kg',
])]
class ProductSampleConfig extends Model
{
    protected function casts(): array
    {
        return [
            'samples_enabled' => 'boolean',
            'sample_mode' => SampleMode::class,
            'representative_material' => 'boolean',
            'standard_first_price' => 'decimal:2',
            'standard_additional_price' => 'decimal:2',
            'weight_base_kg' => 'decimal:2',
            'weight_base_price' => 'decimal:2',
            'weight_additional_price_per_kg' => 'decimal:2',
            'weight_increment_kg' => 'decimal:2',
            'weight_max_kg' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
