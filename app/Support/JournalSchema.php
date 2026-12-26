<?php

namespace App\Support;

use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostAuthor;
use Illuminate\Support\Collection;

/**
 * Structured data for the blog pages.
 */
final class JournalSchema
{
    /**
     * A page that lists stories.
     *
     * @param  list<array{name: string, url: string}>  $trail
     * @param  Collection<int, Post>  $stories
     * @return array<string, mixed>
     */
    public static function listing(string $name, string $description, string $url, array $trail, Collection $stories): array
    {
        $page = [
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => $description,
            'url' => $url,
        ];
        if ($stories->isNotEmpty()) {
            $page['mainEntity'] = [
                '@type' => 'ItemList',
                'numberOfItems' => $stories->count(),
                'itemListElement' => $stories->values()->map(fn (Post $post, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $post->title,
                    'url' => $post->url(),
                ])->all(),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => [self::breadcrumbs($trail), $page]];
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(Post $post): array
    {
        $topic = $post->visibleTopic();
        $trail = [['name' => 'Home', 'url' => url('/')], ['name' => JournalSetting::NAME, 'url' => url('/blog')]];
        if ($topic !== null) {
            $trail[] = ['name' => $topic->name, 'url' => $topic->url()];
        }
        $trail[] = ['name' => $post->title, 'url' => $post->url()];
        $tags = array_values(array_filter((array) $post->tags, 'is_string'));

        $posting = array_filter([
            '@type' => 'BlogPosting',
            'headline' => $post->meta_title ?: $post->title,
            'datePublished' => $post->published_on?->toDateString(),
            'dateModified' => $post->updated_at?->toDateString(),
            'description' => $post->meta_description ?: $post->summary,
            'image' => $post->coverPath() !== null ? asset($post->coverPath()) : null,
            'mainEntityOfPage' => $post->url(),
            'timeRequired' => 'PT'.$post->readingMinutes().'M',
            'articleSection' => $topic?->name,
            'keywords' => $tags === [] ? null : implode(', ', $tags),
            'author' => self::author($post->author),
            'publisher' => ['@type' => 'Organization', 'name' => 'Royal Indian Stones', 'url' => url('/')],
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return ['@context' => 'https://schema.org', '@graph' => [self::breadcrumbs($trail), $posting]];
    }

    /**
     * @return array<string, string>
     */
    private static function author(?PostAuthor $author): array
    {
        if ($author === null) {
            return ['@type' => 'Organization', 'name' => 'Royal Indian Stones'];
        }

        return ['@type' => $author->is_company ? 'Organization' : 'Person', 'name' => $author->name, 'url' => $author->url()];
    }

    /**
     * @param  list<array{name: string, url: string}>  $trail
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $trail): array
    {
        $items = [];
        foreach ($trail as $index => $step) {
            $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $step['name'], 'item' => $step['url']];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
}
