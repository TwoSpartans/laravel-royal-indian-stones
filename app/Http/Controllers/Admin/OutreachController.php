<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutreachIgnoredWarning;
use App\Models\Post;
use App\Models\Product;
use App\Services\Outreach\PageQueue;
use App\Support\AdminList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OutreachController extends Controller
{
    private const SORTS = ['name'];

    public function index(Request $request, PageQueue $pages): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, ['gap', 'show']);
        $gap = $request->string('gap')->toString();
        if (! array_key_exists($gap, PageQueue::GAPS)) {
            $gap = '';
        }
        $show = $request->string('show')->toString() === 'ignored' ? 'ignored' : 'open';

        $ignoredKeys = $this->ignoredKeys();
        [$ignored, $open] = collect($pages->warnings())
            ->filter(fn (array $warning): bool => $list->search === '' || mb_stripos($warning['name'], $list->search) !== false)
            ->partition(fn (array $warning): bool => isset($ignoredKeys[$this->key($warning)]));

        $pool = $show === 'ignored' ? $ignored : $open;
        $visible = $pool->when($gap !== '', fn (Collection $warnings) => $warnings->where('gap', $gap))->values();
        $page = min(max(1, $request->integer('page', 1)), max(1, (int) ceil($visible->count() / $list->perPage)));

        return view('admin.outreach.pages', [
            'warnings' => (new LengthAwarePaginator($visible->forPage($page, $list->perPage), $visible->count(), $list->perPage, $page, ['path' => $request->url()]))->withQueryString(),
            'list' => $list,
            'showCounts' => ['' => $open->count(), 'ignored' => $ignored->count()],
            'counts' => $pool->countBy('gap')->all(),
            'gap' => $gap,
            'show' => $show,
            'gaps' => PageQueue::GAPS,
            'rule' => PageQueue::RULES[$gap] ?? null,
        ]);
    }

    /**
     * Ignore or restore several warnings at once. Each value is "type:id:problem".
     */
    public function bulk(Request $request, PageQueue $pages): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['ignore', 'restore'])],
            'warnings' => ['required', 'array', 'max:'.max(AdminList::PAGE_SIZES)],
            'warnings.*' => ['string'],
        ], ['warnings.required' => 'Select at least one warning first.']);

        $chosen = collect($pages->warnings())->filter(fn (array $warning): bool => in_array($this->key($warning), $data['warnings'], true));
        foreach ($chosen as $warning) {
            $row = ['subject_type' => $warning['subject_type'], 'subject_id' => $warning['subject_id'], 'gap' => $warning['gap']];
            if ($data['action'] === 'ignore') {
                OutreachIgnoredWarning::query()->firstOrCreate($row);
            } else {
                OutreachIgnoredWarning::query()->where($row)->delete();
            }
        }

        return $this->redirectToList($request)->with('status', ($chosen->count() === 1 ? '1 warning' : $chosen->count().' warnings').($data['action'] === 'ignore' ? ' ignored.' : ' restored.'));
    }

    public function ignore(Request $request, PageQueue $pages): RedirectResponse
    {
        $data = $this->validatedWarning($request);
        abort_unless($this->warningExists($pages, $data['subject_type'], $data['subject_id'], $data['gap']), 404);

        OutreachIgnoredWarning::query()->firstOrCreate([
            'subject_type' => $data['subject_type'],
            'subject_id' => $data['subject_id'],
            'gap' => $data['gap'],
        ]);

        return $this->redirectToList($request)->with('status', 'Warning ignored.');
    }

    public function restore(Request $request): RedirectResponse
    {
        $data = $this->validatedWarning($request);
        $warning = OutreachIgnoredWarning::query()
            ->where('subject_type', $data['subject_type'])
            ->where('subject_id', $data['subject_id'])
            ->where('gap', $data['gap'])
            ->first();
        abort_if($warning === null, 404);
        $warning->delete();

        return $this->redirectToList($request)->with('status', 'Warning restored.');
    }

    /**
     * @return array{subject_type: string, subject_id: int, gap: string}
     */
    private function validatedWarning(Request $request): array
    {
        $data = $request->validate([
            'subject_type' => ['required', 'in:product,post'],
            'subject_id' => ['required', 'integer'],
            'gap' => ['required', 'string', Rule::in(array_keys(PageQueue::GAPS))],
        ], [
            'gap.in' => 'Choose a warning from the list.',
        ]);

        $exists = $data['subject_type'] === 'product'
            ? Product::query()->whereKey($data['subject_id'])->exists()
            : Post::query()->whereKey($data['subject_id'])->exists();
        abort_unless($exists, 404);

        return [
            'subject_type' => $data['subject_type'],
            'subject_id' => (int) $data['subject_id'],
            'gap' => $data['gap'],
        ];
    }

    private function warningExists(PageQueue $pages, string $type, int $id, string $gap): bool
    {
        foreach ($pages->warnings() as $warning) {
            if ($warning['subject_type'] === $type && $warning['subject_id'] === $id && $warning['gap'] === $gap) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{subject_type: string, subject_id: int, gap: string}  $warning
     */
    private function key(array $warning): string
    {
        return $warning['subject_type'].':'.$warning['subject_id'].':'.$warning['gap'];
    }

    /**
     * @return array<string, true>
     */
    private function ignoredKeys(): array
    {
        $keys = [];
        $rows = OutreachIgnoredWarning::query()->get(['subject_type', 'subject_id', 'gap']);
        foreach ($rows as $row) {
            $keys[$row->subject_type.':'.$row->subject_id.':'.$row->gap] = true;
        }

        return $keys;
    }

    private function redirectToList(Request $request): RedirectResponse
    {
        $show = $request->string('show')->toString();
        $gap = $request->string('return_gap')->toString();

        return redirect()->route('admin.outreach.index', array_filter([
            ...array_diff_key(AdminList::from($request, self::SORTS)->parameters, ['sort' => true]),
            'show' => $show === 'ignored' ? 'ignored' : null,
            'gap' => array_key_exists($gap, PageQueue::GAPS) ? $gap : null,
        ]));
    }
}
