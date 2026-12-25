<?php

namespace App\Services;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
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

        $enquiries->each(fn (Enquiry $enquiry): bool => Storage::deleteDirectory(Enquiry::attachmentDirectory($enquiry->id)));
    }
}
