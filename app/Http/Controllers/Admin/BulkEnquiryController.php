<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Enums\FollowUpStatus;
use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Mail\EnquiryReplySent;
use App\Models\Enquiry;
use App\Models\EnquiryAttachment;
use App\Models\User;
use App\Services\EnquiryRemover;
use App\Support\AdminList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BulkEnquiryController extends Controller
{
    private const SORTS = ['-received', 'received', 'buyer', '-buyer', 'product', '-product'];

    private const FILTERS = ['status', 'assigned'];

    public function index(Request $request): View|RedirectResponse
    {
        $list = AdminList::from($request, self::SORTS, self::FILTERS);
        $status = EnquiryStatus::tryFrom($request->string('status')->toString());
        $assigned = $request->string('assigned')->toString();

        $matches = Enquiry::query()->bulk()
            ->when($list->search !== '', fn (Builder $query) => AdminList::whereContains(
                $query,
                ['reference', 'name', 'company_name', 'email', 'phone', 'product', 'destination', 'project_requirements'],
                $list->search,
            ))
            ->when($assigned === 'none', fn (Builder $query) => $query->whereNull('assigned_to'))
            ->when(ctype_digit($assigned), fn (Builder $query) => $query->where('assigned_to', (int) $assigned));
        $statusCounts = (clone $matches)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $enquiries = $list->paginate($matches
            ->with('assignee')
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderBy(match ($list->sortKey()) {
                'buyer' => 'name',
                'product' => 'product',
                default => 'created_at',
            }, $list->direction())
            ->orderBy('id', $list->direction()));

        return $list->lastPageRedirect($enquiries) ?? view('admin.inquiries.index', [
            'enquiries' => $enquiries,
            'list' => $list,
            'status' => $status,
            'statusCounts' => $statusCounts,
            'assigned' => $assigned,
            'admins' => $this->admins(),
        ]);
    }

    public function show(Enquiry $enquiry): View
    {
        abort_unless($enquiry->isBulk(), 404);

        return view('admin.inquiries.show', [
            'enquiry' => $enquiry->load(['attachments', 'notes.user', 'replies.user', 'assignee']),
            'admins' => $this->admins(),
        ]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isBulk(), 404);

        $data = $request->validate([
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
            'quotation_status' => ['required', Rule::enum(QuotationStatus::class)],
            'follow_up_status' => ['required', Rule::enum(FollowUpStatus::class)],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('is_site_admin', true)],
        ]);
        $enquiry->fill($data)->save();

        return back()->with('status', 'Inquiry updated.');
    }

    public function bulk(Request $request, EnquiryRemover $remover): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['status', 'delete'])],
            'inquiries' => ['required', 'array', 'max:'.max(AdminList::PAGE_SIZES)],
            'inquiries.*' => ['integer'],
            'new_status' => ['nullable', 'required_if:action,status', Rule::enum(EnquiryStatus::class)],
        ], [
            'inquiries.required' => 'Select at least one inquiry first.',
            'new_status.required_if' => 'Choose the status to give the inquiries.',
        ]);

        $enquiries = Enquiry::query()->bulk()->whereKey($data['inquiries'])->get();
        $inquiries = $enquiries->count() === 1 ? '1 inquiry' : $enquiries->count().' inquiries';

        if ($data['action'] === 'delete') {
            $remover->delete($enquiries);

            return $this->backToList($request)->with('status', $inquiries.' deleted.');
        }

        $status = EnquiryStatus::from($data['new_status']);
        $enquiries->each(fn (Enquiry $enquiry) => $enquiry->update(['status' => $status]));

        return $this->backToList($request)->with('status', $inquiries.' moved to '.$status->label().'.');
    }

    public function destroy(Request $request, Enquiry $enquiry, EnquiryRemover $remover): RedirectResponse
    {
        abort_unless($enquiry->isBulk(), 404);
        $remover->delete(new Collection([$enquiry]));

        return $this->backToList($request)->with('status', 'Inquiry deleted.');
    }

    public function storeNote(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isBulk(), 404);

        $data = $request->validate(['note' => ['required', 'string', 'max:4000']]);
        $enquiry->notes()->create([
            'user_id' => $request->user()?->id,
            'note' => $data['note'],
        ]);

        return back()->with('status', 'Note saved.');
    }

    public function storeReply(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->isBulk(), 404);

        $data = $request->validate(['body' => ['required', 'string', 'max:8000']]);
        $reply = $enquiry->replies()->create([
            'user_id' => $request->user()?->id,
            'body' => $data['body'],
            'emailed' => false,
        ]);

        try {
            Mail::to($enquiry->email)->send(new EnquiryReplySent($enquiry, $reply));
            $reply->forceFill(['emailed' => true])->save();
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'The reply was saved but the email could not be sent. The buyer has not received it.');
        }

        $enquiry->forceFill(['follow_up_status' => FollowUpStatus::Replied])->save();

        return back()->with('status', 'Reply sent to '.$enquiry->email.'.');
    }

    public function download(Enquiry $enquiry, EnquiryAttachment $attachment): StreamedResponse
    {
        abort_unless($enquiry->isBulk(), 404);
        abort_unless($attachment->enquiry_id === $enquiry->id, 404);
        abort_unless(Storage::exists($attachment->path), 404);

        return Storage::download($attachment->path, $attachment->original_name);
    }

    /**
     * @return Collection<int, User>
     */
    private function admins(): Collection
    {
        return User::query()->where('is_site_admin', true)->orderBy('name')->get(['id', 'name']);
    }

    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.inquiries.index', AdminList::from($request, self::SORTS, self::FILTERS)->parameters);
    }
}
