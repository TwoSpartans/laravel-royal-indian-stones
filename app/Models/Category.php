<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'introduction', 'image', 'position'])]
class Category extends Model
{
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function sampleProfile(): HasOne
    {
        return $this->hasOne(CategorySampleProfile::class);
    }

    public function sizeGrades(): HasMany
    {
        return $this->hasMany(CategorySizeGrade::class);
    }

    /**
     * The words on a quote button, for example "Get a sandstone quote" or "Get a quote for stone chips".
     */
    public function quoteLabel(): string
    {
        $name = Str::lower($this->name);
        if (Str::endsWith($name, 's')) {
            return 'Get a quote for '.$name;
        }

        return 'Get '.(Str::startsWith($name, ['a', 'e', 'i', 'o', 'u']) ? 'an ' : 'a ').$name.' quote';
    }

    public function catalogueSummary(): string
    {
        $introduction = trim((string) $this->introduction);
        if ($introduction !== '') {
            return $introduction;
        }

        return trim((string) $this->description);
    }

    public function searchDescription(): string
    {
        $summary = trim((string) $this->description);
        if ($summary !== '') {
            return $summary;
        }

        return 'Browse the '.$this->name.' collection from Royal Indian Stones.';
    }
}
