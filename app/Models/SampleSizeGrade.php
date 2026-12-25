<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['key', 'name', 'position'])]
class SampleSizeGrade extends Model
{
    public function categoryGrades(): HasMany
    {
        return $this->hasMany(CategorySizeGrade::class);
    }

    public function productGrades(): HasMany
    {
        return $this->hasMany(ProductSizeGrade::class);
    }
}
