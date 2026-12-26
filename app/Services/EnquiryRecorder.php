<?php

namespace App\Services;

use App\Enums\EnquiryStatus;
use App\Mail\EnquiryBuyerReceived;
use App\Models\Enquiry;
use App\Models\EnquiryAttachment;
use App\Support\OutboundMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class EnquiryRecorder
{
    public function __construct(private ReferenceGenerator $references) {}

    /**
     * Save an enquiry with its files in private storage. Nothing is kept if a file cannot be stored.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<UploadedFile>  $files
     */
    public function record(array $attributes, array $files = []): Enquiry
    {
        $directory = null;

        try {
            return DB::transaction(function () use ($attributes, $files, &$directory): Enquiry {
                $enquiry = Enquiry::query()->create([
                    'reference' => $this->references->next('INQ'),
                    'status' => EnquiryStatus::New,
                    ...$attributes,
                ]);

                foreach ($files as $file) {
                    $directory = Enquiry::attachmentDirectory($enquiry->id);
                    $path = $file->store($directory, EnquiryAttachment::DISK);
                    throw_if($path === false, RuntimeException::class, 'An enquiry file could not be stored.');
                    $enquiry->attachments()->create([
                        'path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), -200),
                        'mime' => mb_substr((string) $file->getMimeType(), 0, 80),
                        'size' => $file->getSize() ?: 0,
                    ]);
                }

                return $enquiry;
            });
        } catch (Throwable $exception) {
            if ($directory !== null) {
                Storage::disk(EnquiryAttachment::DISK)->deleteDirectory($directory);
            }

            throw $exception;
        }
    }

    /**
     * Email the office and the buyer after the response is sent. One failed email does not stop the other.
     * A message that looks like spam is only saved.
     */
    public function notify(Enquiry $enquiry, Mailable $officeMessage): void
    {
        defer(function () use ($enquiry, $officeMessage): void {
            if ($enquiry->status === EnquiryStatus::Spam || ! OutboundMail::canSend()) {
                return;
            }

            foreach ([
                [(string) config('mail.enquiry_address'), $officeMessage],
                [$enquiry->email, new EnquiryBuyerReceived($enquiry)],
            ] as [$address, $message]) {
                try {
                    Mail::to($address)->send($message);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        });
    }
}
