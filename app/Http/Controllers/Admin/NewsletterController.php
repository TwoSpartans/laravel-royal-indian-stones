<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Support\AdminList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    private const SORTS = ['-joined', 'joined', 'email', '-email'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS);

        $subscribers = $list->paginate(NewsletterSubscriber::query()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['email'], $list->search))
            ->orderBy($list->sortKey() === 'email' ? 'email' : 'created_at', $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($subscribers) ?? view('admin.newsletter', [
            'subscribers' => $subscribers,
            'list' => $list,
        ]);
    }

    /**
     * Every address, one on each line, ready to paste into a mailing.
     */
    public function addresses(): Response
    {
        return response(NewsletterSubscriber::query()->orderBy('email')->pluck('email')->implode("\n"), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function destroy(Request $request, NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return redirect()->route('admin.newsletter', AdminList::from($request, self::SORTS)->parameters)->with('status', 'Subscriber deleted.');
    }
}
