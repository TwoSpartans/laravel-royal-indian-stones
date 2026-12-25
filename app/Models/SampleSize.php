<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An extra slab or tile sample size. The default size and its price are kept in the sample settings.
 */
#[Fillable(['dimensions', 'first_price', 'additional_price', 'position', 'is_available'])]
class SampleSize extends Model
{
    protected function casts(): array
    {
        return [
            'first_price' => 'decimal:2',
            'additional_price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function scopeOffered(Builder $query): Builder
    {
        return $query
            ->where('is_available', true)
            ->whereNotNull('first_price')
            ->whereNotNull('additional_price')
            ->orderBy('position')
            ->orderBy('id');
    }
}
