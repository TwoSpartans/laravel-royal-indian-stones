<?php

namespace App\Services;

use App\Models\JournalSetting;
use App\Models\Post;
use App\Models\PostAuthor;
use App\Models\PostCategory;
use App\Services\BlogStudio\StudioDocumentService;
use App\Support\JournalSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\UrlWindow;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The pages that list stories: the blog page, topics, search results and authors.
 */
final class JournalIndex
{
    public const PER_PAGE = 12;

    /** Words a reader may try when a search finds nothing. */
    private const SEARCH_IDEAS = ['sandstone', 'marble', 'granite', 'limestone', 'slate', 'paving'];

    public function __construct(
        private JournalLanding $landing,
        private StudioDocumentService $studio,
    ) {}

    public function respond(Request $request): View|RedirectResponse
    {
        $search = $this->search($request);
        $topic = $this->topic($request);
        $this->studio->publishDue();

        if ($topic !== null || $search !== '') {
            return $this->results($request, $topic, $search);
        }

        $settings = JournalSetting::current();
        $parts = $this->landing->build($settings);
        $stories = $this->paginate(Post::query()->forCards()->whereKeyNot($parts['shown']), $request);
        if ($stories->currentPage() > $stories->lastPage()) {
            return redirect()->to($this->address('/blog', [], $stories->lastPage()));
        }
        if ($stories->currentPage() > 1) {
            return $this->laterPage($settings, $stories);
        }

        return $this->front($settings, $parts, $stories);
    }

    /**
     * The blog page as it would look with settings that are not saved yet.
     */
    public function preview(JournalSetting $settings): View
    {
        $parts = $this->landing->build($settings);
        $stories = $this->paginate(Post::query()->forCards()->whereKeyNot($parts['shown']), new Request);

        return $this->front($settings, $parts, $stories)->with(['preview' => true, 'robots' => 'noindex, nofollow']);
    }

    public function author(PostAuthor $author, Request $request): View|RedirectResponse
    {
        $this->studio->publishDue();
        $stories = $this->paginate(Post::query()->forCards()->whereBelongsTo($author, 'author'), $request);
        $path = '/blog/author/'.$author->slug;
        if ($stories->currentPage() > $stories->lastPage()) {
            return redirect()->to($this->address($path, [], $stories->lastPage()));
        }

        $description = $author->bio
            ? Str::limit(trim(preg_replace('/\s+/', ' ', $author->bio) ?? ''), 155)
            : 'Stories by '.$author->name.' in '.JournalSetting::NAME.', the blog of Royal Indian Stones.';

        return $this->listing([
            'kicker' => $author->role ?: 'Author',
            'heading' => $author->name,
            'text' => (string) $author->bio,
            'count' => $this->countLabel($stories->total()),
            'photo' => $author->photo ? ['path' => $author->photo, 'alt' => (string) $author->photo_alt] : null,
            'author' => $author,
            'emptyHeading' => 'No stories by '.$author->name.' yet',
        ], $stories, $path, [], [['name' => $author->name, 'url' => $author->url()]], 'Stories by '.$author->name, $description, $stories->total() > 0);
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function front(JournalSetting $settings, array $parts, LengthAwarePaginator $stories): View
    {
        $isEmpty = $parts['edit']->isEmpty() && $stories->total() === 0;
        $heading = trim($parts['cover']['lead'].' '.$parts['cover']['emphasis']);
        $title = JournalSetting::NAME.': '.rtrim($heading, '.');
        $description = Str::limit($parts['cover']['introduction'], 160);
        $listed = $parts['edit']
            ->concat($parts['closer']['stories'] ?? [])
            ->concat($stories->items());

        return view('journal', [
            ...$parts,
            'isEmpty' => $isEmpty,
            'trail' => $this->trail([]),
            'topics' => PostCategory::query()->listed()->get(),
            'listHeading' => $settings->text('list_heading'),
            'stories' => $stories,
            'pager' => $this->pager($stories, '/blog', []),
            'active' => 'blog',
            'bodyClass' => 'journal-page',
            'title' => $title.' | Royal Indian Stones',
            'description' => $description,
            'canonical' => url('/blog'),
            'shareImage' => asset($parts['cover']['image']),
            'preview' => false,
            'schema' => JournalSchema::listing(JournalSetting::NAME, $description, url('/blog'), $this->trail([]), $listed),
        ]);
    }

    private function laterPage(JournalSetting $settings, LengthAwarePaginator $stories): View
    {
        $page = 'page '.$stories->currentPage().' of '.$stories->lastPage();

        return $this->listing([
            'kicker' => $settings->text('eyebrow'),
            'heading' => $settings->text('list_heading'),
            'text' => '',
            'count' => ucfirst($page),
            'topics' => true,
        ], $stories, '/blog', [], [], JournalSetting::NAME, 'More stories from '.JournalSetting::NAME.', the blog of Royal Indian Stones.', true);
    }

    private function results(Request $request, ?PostCategory $topic, string $search): View|RedirectResponse
    {
        $query = array_filter(['category' => $topic?->slug, 'q' => $search]);
        $stories = $this->paginate($this->matching($topic, $search), $request);
        if ($stories->currentPage() > $stories->lastPage()) {
            return redirect()->to($this->address('/blog', $query, $stories->lastPage()));
        }

        $trail = $topic === null ? [] : [['name' => $topic->name, 'url' => $topic->url()]];
        if ($search === '' && $topic !== null) {
            return $this->listing([
                'kicker' => 'Topic',
                'heading' => $topic->name,
                'text' => (string) $topic->description,
                'count' => $this->countLabel($stories->total()),
                'topics' => true,
                'topic' => $topic,
                'emptyHeading' => 'No stories in '.$topic->name.' yet',
            ], $stories, '/blog', $query, $trail, $topic->name, $topic->description ?: 'Stories about '.Str::lower($topic->name).' from Royal Indian Stones in Jodhpur.', $stories->total() > 0);
        }

        $quoted = '“'.$search.'”';

        return $this->listing([
            'kicker' => $topic ? 'Search in '.$topic->name : 'Search',
            'heading' => 'Stories about '.$quoted,
            'text' => '',
            'count' => $this->countLabel($stories->total()),
            'topics' => true,
            'topic' => $topic,
            'search' => $search,
            'emptyHeading' => 'No stories match '.$quoted,
            'ideas' => $stories->total() === 0 ? $this->searchIdeas($search) : [],
        ], $stories, '/blog', $query, $trail, 'Search: '.$quoted, 'Search results in '.JournalSetting::NAME.'.', false);
    }

    /**
     * A page with the small header and the grid of story cards.
     *
     * @param  array<string, mixed>  $header
     * @param  array<string, string>  $query
     * @param  list<array{name: string, url: string}>  $trail
     */
    private function listing(array $header, LengthAwarePaginator $stories, string $path, array $query, array $trail, string $name, string $description, bool $indexable): View
    {
        $page = $stories->currentPage();
        $url = $this->address($path, $query, $page);
        $lead = $stories->first();
        $cover = $lead instanceof Post ? $lead->coverPath() : null;
        $suffix = $name === JournalSetting::NAME ? '' : ' | '.JournalSetting::NAME;
        $trail = $this->trail($trail);

        return view('journal-stories', [
            'topics' => ($header['topics'] ?? false) ? PostCategory::query()->listed()->get() : null,
            'topic' => $header['topic'] ?? null,
            'search' => $header['search'] ?? '',
            'header' => $header,
            'trail' => $trail,
            'stories' => $stories,
            'pager' => $this->pager($stories, $path, $query),
            'active' => 'blog',
            'bodyClass' => 'journal-page',
            'title' => $name.($page > 1 ? ', page '.$page : '').$suffix.' | Royal Indian Stones',
            'description' => ($page > 1 ? 'Page '.$page.'. ' : '').$description,
            'robots' => $indexable ? null : 'noindex,follow',
            'canonical' => $url,
            'shareImage' => asset($cover ?? JournalSetting::COVER_IMAGE),
            'schema' => JournalSchema::listing($name, $description, $url, $trail, $indexable ? $stories->getCollection() : new Collection),
        ]);
    }

    /**
     * Every word of the search must appear in the title, the summary or the story itself.
     *
     * @return Builder<Post>
     */
    private function matching(?PostCategory $topic, string $search): Builder
    {
        $stories = Post::query()->forCards();
        if ($topic !== null) {
            $stories->inTopic($topic);
        }
        foreach (array_slice(preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 8) as $word) {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
            $stories->where(function (Builder $query) use ($like): void {
                $query->whereRaw("title like ? escape '!'", [$like])
                    ->orWhereRaw("summary like ? escape '!'", [$like])
                    ->orWhereRaw("search_text like ? escape '!'", [$like]);
            });
        }

        return $stories;
    }

    /**
     * @return list<string>
     */
    private function searchIdeas(string $search): array
    {
        $ideas = [];
        foreach (self::SEARCH_IDEAS as $word) {
            if (count($ideas) < 3 && ! str_contains(Str::lower($search), $word) && $this->matching(null, $word)->exists()) {
                $ideas[] = $word;
            }
        }

        return $ideas;
    }

    private function search(Request $request): string
    {
        $search = $request->query('q');

        return is_string($search) ? Str::substr(trim(preg_replace('/\s+/u', ' ', $search) ?? ''), 0, 100) : '';
    }

    private function topic(Request $request): ?PostCategory
    {
        $slug = $request->query('category');
        if ($slug === null || $slug === '') {
            return null;
        }
        $topic = is_string($slug) ? PostCategory::query()->active()->where('slug', trim($slug))->first() : null;
        abort_if($topic === null, 404);

        return $topic;
    }

    /**
     * @param  Builder<Post>  $stories
     * @return LengthAwarePaginator<int, Post>
     */
    private function paginate(Builder $stories, Request $request): LengthAwarePaginator
    {
        $page = $request->query('page');

        return $stories->paginate(self::PER_PAGE, page: is_numeric($page) ? max(1, (int) $page) : 1);
    }

    /**
     * Page one has no page number in its address, so it exists only once.
     *
     * @param  array<string, string>  $query
     */
    private function address(string $path, array $query, int $page): string
    {
        if ($page > 1) {
            $query['page'] = (string) $page;
        }

        return url($path).($query === [] ? '' : '?'.http_build_query($query));
    }

    /**
     * The page numbers to print. A null marks the numbers left out between two groups.
     *
     * @param  array<string, string>  $query
     * @return array{current: int, previous: string|null, next: string|null, pages: list<array{number: int, url: string}|null>}|null
     */
    private function pager(LengthAwarePaginator $stories, string $path, array $query): ?array
    {
        if ($stories->lastPage() < 2) {
            return null;
        }

        $current = $stories->currentPage();
        $numbers = [];
        foreach (UrlWindow::make($stories->onEachSide(1)) as $group) {
            if (is_array($group)) {
                $numbers = [...$numbers, ...array_keys($group)];
            }
        }
        $pages = [];
        $before = 0;
        foreach ($numbers as $number) {
            if ($number > $before + 1) {
                $pages[] = null;
            }
            $pages[] = ['number' => $number, 'url' => $this->address($path, $query, $number)];
            $before = $number;
        }

        return [
            'current' => $current,
            'previous' => $current > 1 ? $this->address($path, $query, $current - 1) : null,
            'next' => $current < $stories->lastPage() ? $this->address($path, $query, $current + 1) : null,
            'pages' => $pages,
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $steps
     * @return list<array{name: string, url: string}>
     */
    private function trail(array $steps): array
    {
        return [['name' => 'Home', 'url' => url('/')], ['name' => JournalSetting::NAME, 'url' => url('/blog')], ...$steps];
    }

    private function countLabel(int $count): string
    {
        return $count.' '.($count === 1 ? 'story' : 'stories');
    }
}
