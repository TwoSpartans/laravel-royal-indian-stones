<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ArticleReadingLists
{
    private const RELATED = 3;

    private const RECENT = 3;

    /**
     * "Keep reading" below a story and the latest stories beside it. No story is in both.
     *
     * @return array{recent: Collection<int, Post>, related: Collection<int, Post>}
     */
    public static function forArticle(Post $post): array
    {
        $related = self::related($post);

        return [
            'related' => $related,
            'recent' => Post::query()->forCards()
                ->whereKeyNot([$post->id, ...$related->pluck('id')])
                ->limit(self::RECENT)
                ->get(),
        ];
    }

    /**
     * Stories from the same topic first, then stories sharing a tag, then the most read.
     *
     * @return Collection<int, Post>
     */
    private static function related(Post $post): Collection
    {
        $topic = $post->postCategory;
        $tags = array_slice(array_values(array_filter((array) $post->tags, fn (mixed $tag): bool => is_string($tag) && $tag !== '')), 0, 5);
        $sources = [];
        if ($topic !== null) {
            $sources[] = fn (Builder $query): Builder => $query->inTopic($topic);
        }
        if ($tags !== []) {
            $sources[] = fn (Builder $query): Builder => $query->where(function (Builder $query) use ($tags): void {
                foreach ($tags as $tag) {
                    $query->orWhereJsonContains('tags', $tag);
                }
            });
        }
        $sources[] = fn (Builder $query): Builder => $query->reorder()->orderByDesc('view_count')->newest();

        $related = collect();
        foreach ($sources as $narrow) {
            $missing = self::RELATED - $related->count();
            if ($missing > 0) {
                $related = $related->concat(
                    $narrow(Post::query()->forCards()->whereKeyNot([$post->id, ...$related->pluck('id')]))->limit($missing)->get(),
                );
            }
        }

        return $related;
    }
}
