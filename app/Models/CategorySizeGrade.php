<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'category_id',
    'sample_size_grade_id',
    'min_dimension',
    'max_dimension',
    'measurement_unit',
    'exact_dimensions',
    'finishes',
    'sample_image_path',
    'min_weight_kg',
    'max_weight_kg',
    'weight_increment_kg',
    'base_price',
    'additional_price_per_kg',
    'is_available',
])]
class CategorySizeGrade extends Model
{
    protected function casts(): array
    {
        return [
            'min_dimension' => 'decimal:2',
            'max_dimension' => 'decimal:2',
            'finishes' => 'array',
            'min_weight_kg' => 'decimal:2',
            'max_weight_kg' => 'decimal:2',
            'weight_increment_kg' => 'decimal:2',
            'base_price' => 'decimal:2',
            'additional_price_per_kg' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(SampleSizeGrade::class, 'sample_size_grade_id');
    }
}
