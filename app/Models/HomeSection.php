<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'eyebrow', 'heading', 'body', 'button_label', 'is_enabled'])]
class HomeSection extends Model
{
    protected $attributes = ['is_enabled' => true];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }
}
