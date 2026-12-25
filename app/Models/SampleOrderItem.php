<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sample_order_id',
    'product_id',
    'kind',
    'product_name',
    'product_slug',
    'category_name',
    'image_path',
    'finish',
    'sample_dimensions',
    'size_grade_name',
    'size_range_label',
    'quantity',
    'weight_kg',
    'pricing_group',
    'specification_snapshot',
])]
class SampleOrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'specification_snapshot' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SampleOrder::class, 'sample_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
