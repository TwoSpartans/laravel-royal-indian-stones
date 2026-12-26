<?php

namespace App\Services;

use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\ArticleReadingLists;
use App\Support\JournalSchema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The page of one story.
 */
final class JournalStory
{
    public function __construct(private JournalLanding $landing) {}

    public function page(Post $post, bool $isPreview = false): View
    {
        $lists = ArticleReadingLists::forArticle($post);
        $topic = $post->visibleTopic();
        $trail = [['name' => 'Home', 'url' => url('/')], ['name' => JournalSetting::NAME, 'url' => url('/blog')]];
        if ($topic !== null) {
            $trail[] = ['name' => $topic->name, 'url' => $topic->url()];
        }

        return view('post', [
            'post' => $post,
            'topic' => $topic,
            'trail' => $trail,
            'related' => $lists['related'],
            'recent' => $lists['recent'],
            'topics' => PostCategory::query()->listed()->get(),
            'shop' => $this->landing->shop(JournalSetting::current()),
            'preview' => $isPreview,
            'active' => 'blog',
            'ogType' => 'article',
            'title' => ($isPreview ? '[Preview] ' : '').($post->meta_title ?: $post->title).' | Royal Indian Stones',
            'description' => $post->meta_description ?: $post->summary ?: Str::limit((string) $post->search_text, 155),
            'robots' => $isPreview ? 'noindex, nofollow' : null,
            'canonical' => $post->url(),
            'shareImage' => asset($post->coverPath() ?? JournalSetting::COVER_IMAGE),
            'schema' => $isPreview ? null : JournalSchema::article($post),
        ]);
    }
}
