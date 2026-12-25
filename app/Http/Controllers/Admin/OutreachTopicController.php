<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OutreachTopicIntent;
use App\Http\Controllers\Controller;
use App\Models\OutreachTopic;
use App\Support\AdminList;
use App\Support\OutreachPageAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OutreachTopicController extends Controller
{
    private const SORTS = ['phrase', '-phrase', '-changed', 'changed'];

    private const FILTERS = ['intent'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $intent = OutreachTopicIntent::tryFrom($request->string('intent')->toString());

        $matches = OutreachTopic::query()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['phrase', 'country', 'target_url', 'note'], $list->search));
        $counts = (clone $matches)->toBase()->selectRaw('intent, count(*) as total')->groupBy('intent')->pluck('total', 'intent')->all();

        $topics = $list->paginate($matches
            ->when($intent, fn (Builder $query) => $query->where('intent', $intent))
            ->orderBy($list->sortKey() === 'changed' ? 'updated_at' : 'phrase', $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($topics) ?? view('admin.outreach.topics', [
            'topics' => $topics,
            'list' => $list,
            'intent' => $intent?->value ?? '',
            'counts' => ['' => array_sum($counts), ...$counts],
            'editing' => $this->editing($request),
            'intents' => collect(OutreachTopicIntent::cases())->mapWithKeys(fn (OutreachTopicIntent $case): array => [$case->value => $case->label()])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        OutreachTopic::query()->create($this->validated($request));

        return $this->backToList($request)->with('status', 'Topic saved.');
    }

    public function update(Request $request, OutreachTopic $topic): RedirectResponse
    {
        $topic->update($this->validated($request));

        return $this->backToList($request)->with('status', 'Topic updated.');
    }

    public function destroy(Request $request, OutreachTopic $topic): RedirectResponse
    {
        $topic->delete();

        return $this->backToList($request)->with('status', 'Topic deleted.');
    }

    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.outreach.topics.index', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
    }

    private function editing(Request $request): ?OutreachTopic
    {
        if (! $request->filled('edit')) {
            return null;
        }

        return OutreachTopic::query()->find($request->integer('edit'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'phrase' => ['required', 'string', 'max:160'],
            'intent' => ['required', Rule::enum(OutreachTopicIntent::class)],
            'target_url' => OutreachPageAddress::rules(),
            'country' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'phrase.required' => 'Write the phrase a buyer types.',
            'target_url.regex' => OutreachPageAddress::message(),
        ]);
    }
}
