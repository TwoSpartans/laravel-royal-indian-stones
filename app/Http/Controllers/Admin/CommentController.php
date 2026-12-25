<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Support\AdminList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommentController extends Controller
{
    private const SORTS = ['-received', 'received', 'name', '-name'];

    private const FILTERS = ['status'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $status = in_array($request->query('status'), ['pending', 'approved'], true) ? $request->query('status') : '';

        $matches = Comment::query()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['name', 'email', 'body'], $list->search));
        $pendingCount = (clone $matches)->where('approved', false)->count();
        $total = (clone $matches)->count();

        $comments = $list->paginate($matches
            ->with('post')
            ->when($status !== '', fn (Builder $query) => $query->where('approved', $status === 'approved'))
            ->orderBy($list->sortKey() === 'name' ? 'name' : 'created_at', $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($comments) ?? view('admin.comments.index', [
            'comments' => $comments,
            'list' => $list,
            'status' => $status,
            'statusCounts' => ['' => $total, 'pending' => $pendingCount, 'approved' => $total - $pendingCount],
        ]);
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'delete'])],
            'comments' => ['required', 'array', 'max:'.max(AdminList::PAGE_SIZES)],
            'comments.*' => ['integer'],
        ], ['comments.required' => 'Select at least one comment first.']);

        $comments = Comment::query()->whereKey($data['comments'])->get();
        $comments->each(fn (Comment $comment) => $data['action'] === 'approve' ? $comment->update(['approved' => true]) : $comment->delete());

        $changed = $comments->count() === 1 ? '1 comment' : $comments->count().' comments';

        return $this->backToList($request)->with('status', $changed.($data['action'] === 'approve' ? ' approved.' : ' deleted.'));
    }

    public function approve(Request $request, Comment $comment): RedirectResponse
    {
        $comment->update(['approved' => true]);

        return $this->backToList($request)->with('status', 'Comment approved.');
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $comment->delete();

        return $this->backToList($request)->with('status', 'Comment deleted.');
    }

    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.comments.index', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
    }
}
