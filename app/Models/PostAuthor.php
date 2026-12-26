<?php

namespace App\Models;

use Database\Factories\PostAuthorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'role', 'bio', 'photo', 'photo_alt'])]
class PostAuthor extends Model
{
    /** @use HasFactory<PostAuthorFactory> */
    use HasFactory;

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * The company signs every story that has no other author.
     */
    public static function company(): ?self
    {
        return static::query()->where('is_company', true)->orderBy('id')->first();
    }

    public function url(): string
    {
        return route('journal.author', $this->slug);
    }

    protected function casts(): array
    {
        return [
            'is_company' => 'boolean',
        ];
    }
}
