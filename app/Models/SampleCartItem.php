<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sample_cart_id',
    'product_id',
    'kind',
    'finish',
    'sample_size_grade_id',
    'sample_size_id',
    'quantity',
    'weight_kg',
    'configuration_key',
])]
class SampleCartItem extends Model
{
    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(SampleCart::class, 'sample_cart_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(SampleSizeGrade::class, 'sample_size_grade_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(SampleSize::class, 'sample_size_id');
    }
}
