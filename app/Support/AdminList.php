<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The search, sort and page size chosen on an admin list, with anything unknown replaced by the default.
 */
final readonly class AdminList
{
    public const PAGE_SIZES = [20, 50, 100];

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function __construct(
        public string $search,
        public string $sort,
        public int $perPage,
        public array $parameters,
    ) {}

    /**
     * @param  non-empty-list<string>  $sorts  Allowed sort values, default first. A leading "-" means descending.
     * @param  list<string>  $filters  Query parameters this list adds to the shared ones.
     */
    public static function from(Request $request, array $sorts, array $filters = []): self
    {
        $search = $request->query('q');
        $sort = $request->query('sort');
        $perPage = $request->integer('per_page');

        return new self(
            is_string($search) ? trim(mb_substr($search, 0, 100)) : '',
            in_array($sort, $sorts, true) ? $sort : $sorts[0],
            in_array($perPage, self::PAGE_SIZES, true) ? $perPage : self::PAGE_SIZES[0],
            array_filter(
                array_intersect_key($request->query(), array_flip(['q', 'sort', 'per_page', 'page', ...$filters])),
                is_scalar(...),
            ),
        );
    }

    /**
     * Keep the rows where one of the columns contains the text exactly as typed, on MySQL and SQLite alike.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  non-empty-list<string>  $columns  Fixed column names, never user input.
     * @return Builder<TModel>
     */
    public static function whereContains(Builder $query, array $columns, string $text): Builder
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%';

        return $query->where(function (Builder $query) use ($columns, $like): void {
            foreach ($columns as $column) {
                $query->orWhereRaw($query->getGrammar()->wrap($column)." like ? escape '!'", [$like]);
            }
        });
    }

    public function sortKey(): string
    {
        return ltrim($this->sort, '-');
    }

    /**
     * @return 'asc'|'desc'
     */
    public function direction(): string
    {
        return str_starts_with($this->sort, '-') ? 'desc' : 'asc';
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(Builder $query): LengthAwarePaginator
    {
        return $query->paginate($this->perPage)->withQueryString();
    }

    /**
     * Where to go when the requested page no longer exists, for example after deleting its last row.
     * The result message of that action is kept for the page that is shown in the end.
     *
     * @param  LengthAwarePaginator<int, covariant Model>  $page
     */
    public function lastPageRedirect(LengthAwarePaginator $page): ?RedirectResponse
    {
        if ($page->isNotEmpty() || $page->currentPage() <= 1) {
            return null;
        }
        session()->reflash();

        return redirect()->to($page->url($page->lastPage()));
    }
}
