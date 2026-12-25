<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['iso2', 'name', 'is_supported', 'position'])]
class SampleCountry extends Model
{
    protected function casts(): array
    {
        return [
            'is_supported' => 'boolean',
        ];
    }

    public function scopeSupported(Builder $query): Builder
    {
        return $query->where('is_supported', true)->orderBy('position')->orderBy('name');
    }
}
