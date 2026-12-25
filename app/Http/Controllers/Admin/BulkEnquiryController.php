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
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        return view('admin.inquiries.index', [
            'enquiries' => Enquiry::query()
                ->with('assignee')
                ->where('inquiry_type', 'bulk_export')
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Enquiry $enquiry): View
    {
        abort_unless($enquiry->inquiry_type === 'bulk_export', 404);

        return view('admin.inquiries.show', [
            'enquiry' => $enquiry->load(['attachments', 'notes.user', 'replies.user', 'assignee']),
            'admins' => User::query()->where('is_site_admin', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->inquiry_type === 'bulk_export', 404);

        $data = $request->validate([
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
            'quotation_status' => ['required', Rule::enum(QuotationStatus::class)],
            'follow_up_status' => ['required', Rule::enum(FollowUpStatus::class)],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('is_site_admin', true)],
        ]);
        $enquiry->fill($data)->save();

        return back()->with('status', 'Inquiry updated.');
    }

    public function storeNote(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->inquiry_type === 'bulk_export', 404);

        $data = $request->validate(['note' => ['required', 'string', 'max:4000']]);
        $enquiry->notes()->create([
            'user_id' => $request->user()?->id,
            'note' => $data['note'],
        ]);

        return back()->with('status', 'Note saved.');
    }

    public function storeReply(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($enquiry->inquiry_type === 'bulk_export', 404);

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
        abort_unless($enquiry->inquiry_type === 'bulk_export', 404);
        abort_unless($attachment->enquiry_id === $enquiry->id, 404);

        return Storage::download($attachment->path, $attachment->original_name);
    }
}
