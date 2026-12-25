<?php

namespace App\Models;

use App\Enums\SampleMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'category_id',
    'sample_mode',
    'samples_enabled',
    'sample_dimensions',
    'standard_first_price',
    'standard_additional_price',
    'weight_base_kg',
    'weight_base_price',
    'weight_additional_price_per_kg',
    'weight_increment_kg',
    'weight_max_kg',
])]
class CategorySampleProfile extends Model
{
    protected function casts(): array
    {
        return [
            'sample_mode' => SampleMode::class,
            'samples_enabled' => 'boolean',
            'standard_first_price' => 'decimal:2',
            'standard_additional_price' => 'decimal:2',
            'weight_base_kg' => 'decimal:2',
            'weight_base_price' => 'decimal:2',
            'weight_additional_price_per_kg' => 'decimal:2',
            'weight_increment_kg' => 'decimal:2',
            'weight_max_kg' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
