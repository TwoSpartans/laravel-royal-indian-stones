<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\EnquiryAttachment;
use App\Services\EnquiryRemover;
use App\Support\AdminList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryController extends Controller
{
    private const SORTS = ['-received', 'received', 'name', '-name'];

    private const FILTERS = ['state'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $state = in_array($request->query('state'), ['new', 'handled', 'spam'], true) ? $request->query('state') : '';

        $matches = Enquiry::query()->messages()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains($query, ['reference', 'name', 'company_name', 'email', 'phone', 'subject', 'message', 'product'], $list->search));
        $newCount = (clone $matches)->where('status', EnquiryStatus::New)->count();
        $spamCount = (clone $matches)->where('status', EnquiryStatus::Spam)->count();
        $total = (clone $matches)->count();

        $enquiries = $list->paginate($matches
            ->when($state === 'new', fn (Builder $query) => $query->where('status', EnquiryStatus::New))
            ->when($state === 'handled', fn (Builder $query) => $query->whereNotIn('status', [EnquiryStatus::New, EnquiryStatus::Spam]))
            ->when($state === 'spam', fn (Builder $query) => $query->where('status', EnquiryStatus::Spam))
            ->orderBy($list->sortKey() === 'name' ? 'name' : 'created_at', $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($enquiries) ?? view('admin.enquiries.index', [
            'enquiries' => $enquiries,
            'list' => $list,
            'state' => $state,
            'stateCounts' => ['' => $total, 'new' => $newCount, 'handled' => $total - $newCount - $spamCount, 'spam' => $spamCount],
        ]);
    }

    public function show(Enquiry $enquiry): View
    {
        abort_if($enquiry->isBulk(), 404);

        return view('admin.enquiries.show', ['enquiry' => $enquiry->load('attachments')]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_if($enquiry->isBulk(), 404);

        $data = $request->validate(['state' => ['required', Rule::in(['new', 'handled'])]]);
        $this->mark(new Collection([$enquiry]), $data['state']);

        return redirect()->route('admin.enquiries.show', $enquiry)
            ->with('status', $data['state'] === 'handled' ? 'Message marked as handled.' : 'Message marked as new.');
    }

    public function bulk(Request $request, EnquiryRemover $remover): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['new', 'handled', 'delete'])],
            'messages' => ['required', 'array', 'max:'.max(AdminList::PAGE_SIZES)],
            'messages.*' => ['integer'],
        ], ['messages.required' => 'Select at least one message first.']);

        $enquiries = Enquiry::query()->messages()->whereKey($data['messages'])->get();
        if ($data['action'] === 'delete') {
            $remover->delete($enquiries);
        } else {
            $this->mark($enquiries, $data['action']);
        }

        $messages = $enquiries->count() === 1 ? '1 message' : $enquiries->count().' messages';

        return $this->backToList($request)->with('status', match ($data['action']) {
            'new' => $messages.' marked as new.',
            'handled' => $messages.' marked as handled.',
            'delete' => $messages.' deleted.',
        });
    }

    public function destroy(Request $request, Enquiry $enquiry, EnquiryRemover $remover): RedirectResponse
    {
        abort_if($enquiry->isBulk(), 404);
        $remover->delete(new Collection([$enquiry]));

        return $this->backToList($request)->with('status', 'Message deleted.');
    }

    public function download(Enquiry $enquiry, EnquiryAttachment $attachment): StreamedResponse
    {
        abort_if($enquiry->isBulk(), 404);
        abort_unless($attachment->enquiry_id === $enquiry->id, 404);

        return $attachment->download();
    }

    /**
     * @param  Collection<int, Enquiry>  $enquiries
     */
    private function mark(Collection $enquiries, string $state): void
    {
        $status = $state === 'new' ? EnquiryStatus::New : EnquiryStatus::Closed;
        $enquiries->each(fn (Enquiry $enquiry) => $enquiry->update(['status' => $status]));
    }

    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.enquiries', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
    }
}
