<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\EnquiryAttachment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class EnquiryRemover
{
    /**
     * Delete enquiries with their notes and replies, then the files the buyers attached.
     *
     * @param  Collection<int, Enquiry>  $enquiries
     */
    public function delete(Collection $enquiries): void
    {
        DB::transaction(fn () => $enquiries->each(fn (Enquiry $enquiry) => $enquiry->delete()));

        foreach ($enquiries as $enquiry) {
            $directory = Enquiry::attachmentDirectory($enquiry->id);
            if (! Storage::disk(EnquiryAttachment::DISK)->deleteDirectory($directory)) {
                Log::warning('The files of a deleted enquiry could not be removed.', ['directory' => $directory]);
            }
        }
    }
}
