<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OutreachProfileKind;
use App\Http\Controllers\Controller;
use App\Models\OutreachProfile;
use App\Support\AdminList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OutreachProfileController extends Controller
{
    private const SORTS = ['name', '-name', 'checked', '-checked'];

    private const FILTERS = ['kind'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $kind = OutreachProfileKind::tryFrom($request->string('kind')->toString());

        $matches = OutreachProfile::query()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['name', 'url', 'gap'], $list->search));
        $counts = (clone $matches)->toBase()->selectRaw('kind, count(*) as total')->groupBy('kind')->pluck('total', 'kind')->all();

        $profiles = $list->paginate($matches
            ->when($kind, fn (Builder $query) => $query->where('kind', $kind))
            ->orderBy($list->sortKey() === 'checked' ? 'last_checked_on' : 'name', $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($profiles) ?? view('admin.outreach.profiles', [
            'profiles' => $profiles,
            'list' => $list,
            'kind' => $kind?->value ?? '',
            'counts' => ['' => array_sum($counts), ...$counts],
            'editing' => $this->editing($request),
            'kinds' => collect(OutreachProfileKind::cases())->mapWithKeys(fn (OutreachProfileKind $case): array => [$case->value => $case->label()])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        OutreachProfile::query()->create($this->validated($request));

        return $this->backToList($request)->with('status', 'Profile saved.');
    }

    public function update(Request $request, OutreachProfile $profile): RedirectResponse
    {
        $profile->update($this->validated($request));

        return $this->backToList($request)->with('status', 'Profile updated.');
    }

    public function destroy(Request $request, OutreachProfile $profile): RedirectResponse
    {
        $profile->delete();

        return $this->backToList($request)->with('status', 'Profile deleted.');
    }

    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.outreach.profiles.index', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
    }

    private function editing(Request $request): ?OutreachProfile
    {
        if (! $request->filled('edit')) {
            return null;
        }

        return OutreachProfile::query()->find($request->integer('edit'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'url' => ['required', 'string', 'max:255', 'url:http,https'],
            'kind' => ['required', Rule::enum(OutreachProfileKind::class)],
            'last_checked_on' => ['nullable', 'date'],
            'gap' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Name the profile.',
            'url.required' => 'Add the profile address.',
            'url.url' => 'Enter a full http address for the profile.',
        ]);
    }
}
