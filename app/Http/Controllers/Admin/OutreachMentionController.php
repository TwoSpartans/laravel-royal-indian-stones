<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OutreachMentionStatus;
use App\Http\Controllers\Controller;
use App\Models\OutreachMention;
use App\Support\AdminList;
use App\Support\OutreachPageAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OutreachMentionController extends Controller
{
    private const SORTS = ['-changed', 'changed', 'name', '-name'];

    private const FILTERS = ['status'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $status = OutreachMentionStatus::tryFrom($request->string('status')->toString());

        $matches = OutreachMention::query()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['publication', 'contact_name', 'offered_url', 'published_url', 'note'], $list->search));
        $counts = (clone $matches)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();

        $mentions = $list->paginate($matches
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->orderBy($list->sortKey() === 'name' ? 'publication' : 'updated_at', $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($mentions) ?? view('admin.outreach.mentions', [
            'mentions' => $mentions,
            'list' => $list,
            'status' => $status?->value ?? '',
            'counts' => ['' => array_sum($counts), ...$counts],
            'editing' => $this->editing($request),
            'statuses' => collect(OutreachMentionStatus::cases())->mapWithKeys(fn (OutreachMentionStatus $case): array => [$case->value => $case->label()])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        OutreachMention::query()->create($this->validated($request));

        return $this->backToList($request)->with('status', 'Mention saved.');
    }

    public function update(Request $request, OutreachMention $mention): RedirectResponse
    {
        $mention->update($this->validated($request));

        return $this->backToList($request)->with('status', 'Mention updated.');
    }

    public function destroy(Request $request, OutreachMention $mention): RedirectResponse
    {
        $mention->delete();

        return $this->backToList($request)->with('status', 'Mention deleted.');
    }

    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.outreach.mentions.index', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
    }

    private function editing(Request $request): ?OutreachMention
    {
        if (! $request->filled('edit')) {
            return null;
        }

        return OutreachMention::query()->find($request->integer('edit'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'publication' => ['required', 'string', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'offered_url' => OutreachPageAddress::rules(),
            'status' => ['required', Rule::enum(OutreachMentionStatus::class)],
            'published_url' => ['nullable', 'string', 'max:255', 'url:http,https', 'required_if:status,published'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'publication.required' => 'Name the person or publication.',
            'offered_url.regex' => OutreachPageAddress::message(),
            'published_url.required_if' => 'Add the address where the piece was published.',
            'published_url.url' => 'Enter a full http address for the published piece.',
        ]);
    }
}
