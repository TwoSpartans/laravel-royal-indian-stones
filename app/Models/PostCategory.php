<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'is_active', 'position'])]
class PostCategory extends Model
{
    protected $attributes = [
        'is_active' => true,
        'position' => 0,
    ];

    /**
     * Stories that use this as their main topic.
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Stories that use this as an extra topic.
     */
    public function extraPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_category_post');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Topics a visitor can choose: switched on, with at least one published story.
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query->active()
            ->where(function (Builder $query): void {
                $query->whereHas('posts', fn (Builder $posts) => $posts->published())
                    ->orWhereHas('extraPosts', fn (Builder $posts) => $posts->published());
            })
            ->orderBy('position')
            ->orderBy('name');
    }

    public function url(): string
    {
        return url('/blog').'?'.http_build_query(['category' => $this->slug]);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }
}
