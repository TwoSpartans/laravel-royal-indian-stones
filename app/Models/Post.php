<?php

namespace App\Models;

use App\Support\ReadingTime;
use App\Support\ServedUpload;
use App\Support\StoryText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['slug', 'title', 'meta_title', 'meta_description', 'published_on', 'image', 'summary', 'body', 'classic_body_backup', 'post_category_id', 'is_published', 'body_document', 'content_source', 'lock_version', 'status', 'scheduled_for', 'schedule_failure_reason', 'tags', 'featured_image_alt', 'view_count', 'post_author_id'])]
class Post extends Model
{
    public function postCategory(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class);
    }

    /**
     * Topics a story belongs to besides its main topic.
     */
    public function extraCategories(): BelongsToMany
    {
        return $this->belongsToMany(PostCategory::class, 'post_category_post');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(PostAuthor::class, 'post_author_id');
    }

    /**
     * Addresses this story used to have.
     */
    public function redirects(): HasMany
    {
        return $this->hasMany(PostRedirect::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function draft(): HasOne
    {
        return $this->hasOne(PostDraft::class);
    }

    public function references(): HasMany
    {
        return $this->hasMany(PostReference::class);
    }

    public function isStudio(): bool
    {
        return $this->content_source === 'studio';
    }

    public function isLive(): bool
    {
        return $this->is_published && $this->status === 'published';
    }

    public function url(): string
    {
        return url('/'.$this->slug);
    }

    /**
     * The main photo, if its file is really there.
     */
    public function coverPath(): ?string
    {
        return app(ServedUpload::class)->existing($this->image);
    }

    /**
     * The photo description beside a printed title. Repeating the title there tells nobody anything.
     */
    public function coverAlt(): string
    {
        $alt = trim((string) $this->featured_image_alt);

        return strcasecmp($alt, trim((string) $this->title)) === 0 ? '' : $alt;
    }

    /**
     * The main topic, unless staff switched that topic off.
     */
    public function visibleTopic(): ?PostCategory
    {
        return $this->postCategory?->is_active ? $this->postCategory : null;
    }

    public function authorName(): string
    {
        return $this->author?->name ?? 'Royal Indian Stones';
    }

    public function readingMinutes(): int
    {
        if ($this->reading_minutes !== null) {
            return max(1, (int) $this->reading_minutes);
        }

        return ReadingTime::minutesFor($this);
    }

    /**
     * A card description made of complete sentences, never a clipped fragment.
     */
    public function cardExcerpt(int $limit = 280): string
    {
        $summary = trim(preg_replace('/\s+/u', ' ', (string) $this->summary) ?? '');
        if ($summary === '') {
            $summary = trim(preg_replace('/\s+/u', ' ', (string) $this->meta_description) ?? '');
        }
        if ($summary === '') {
            return '';
        }

        preg_match_all('/.*?[.!?](?:\s|$)/u', $summary, $matches);
        $sentences = $matches[0] ?? [];
        if ($sentences === []) {
            return $summary;
        }

        $excerpt = '';
        foreach ($sentences as $sentence) {
            $next = trim($excerpt.' '.$sentence);
            if ($excerpt !== '' && mb_strlen($next) > $limit) {
                break;
            }
            $excerpt = $next;
        }

        return trim($excerpt);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $query): void {
                $query->where('status', 'published')->orWhereNull('status');
            })
            ->where(function (Builder $query): void {
                $query->whereNull('scheduled_for')->orWhere('scheduled_for', '<=', now());
            })
            ->where(function (Builder $query): void {
                $query->whereNull('published_on')->orWhere('published_on', '<=', now()->endOfDay());
            });
    }

    /**
     * Stories filed under a topic, as their main topic or as an extra one.
     */
    public function scopeInTopic(Builder $query, PostCategory $topic): Builder
    {
        return $query->where(function (Builder $query) use ($topic): void {
            $query->where('post_category_id', $topic->id)
                ->orWhereHas('extraCategories', fn (Builder $topics) => $topics->whereKey($topic->id));
        });
    }

    /**
     * Published stories with only what a story card shows.
     */
    public function scopeForCards(Builder $query): Builder
    {
        return $query->published()
            ->newest()
            ->with('postCategory:id,name,slug,is_active')
            ->select([
                'id', 'slug', 'title', 'summary', 'meta_description', 'image', 'featured_image_alt',
                'published_on', 'post_category_id', 'reading_minutes',
            ]);
    }

    /**
     * Newest first. Two stories from the same day keep a fixed order.
     */
    public function scopeNewest(Builder $query): Builder
    {
        return $query->orderByDesc('published_on')->orderByDesc('id');
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            $affectsReading = $post->reading_minutes === null
                || $post->isDirty(['body', 'summary', 'body_document', 'content_source']);
            if ($affectsReading) {
                $post->reading_minutes = ReadingTime::minutesFor($post);
            }
            if ($post->search_text === null || $post->isDirty(['body', 'body_document', 'content_source'])) {
                $post->search_text = StoryText::from($post->content_source, $post->body, $post->body_document);
            }
        });

        static::created(function (Post $post): void {
            PostRedirect::query()->where('slug', $post->slug)->delete();
        });

        static::updated(function (Post $post): void {
            if ($post->wasChanged('slug')) {
                $post->keepOldAddress((string) $post->getOriginal('slug'));
            }
        });
    }

    /**
     * Send readers of the old address to the new one. A story that was never
     * public has no readers to send, so its old address is not kept.
     */
    private function keepOldAddress(string $slug): void
    {
        PostRedirect::query()->where('slug', $this->slug)->delete();
        if ($slug === '' || ($this->getOriginal('published_on') === null && ! $this->getOriginal('is_published'))) {
            return;
        }

        PostRedirect::query()->updateOrCreate(['slug' => $slug], ['post_id' => $this->id]);
    }

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'is_published' => 'boolean',
            'body_document' => 'array',
            'tags' => 'array',
            'scheduled_for' => 'datetime',
            'reading_minutes' => 'integer',
            'view_count' => 'integer',
        ];
    }
}
