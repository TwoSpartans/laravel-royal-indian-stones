<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An address a published story used to have.
 */
#[Fillable(['post_id', 'slug'])]
class PostRedirect extends Model
{
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * The published story that used to live at this address.
     */
    public static function storyFor(string $slug): ?Post
    {
        $redirect = static::query()->where('slug', $slug)->first()
            ?? static::query()->whereRaw('lower(slug) = ?', [mb_strtolower($slug)])->first();
        if (! $redirect instanceof self) {
            return null;
        }

        return Post::query()->published()->find($redirect->post_id);
    }
}
