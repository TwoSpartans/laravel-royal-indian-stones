<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Fillable(['enquiry_id', 'path', 'original_name', 'mime', 'size'])]
class EnquiryAttachment extends Model
{
    /**
     * Private storage, which has no public address.
     */
    public const DISK = 'local';

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];

    public const MAX_FILES = 5;

    public const MAX_KILOBYTES = 8192;

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    /**
     * Upload rules shared by the quote forms.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        $extensions = implode(',', self::EXTENSIONS);

        return [
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => ['file', 'max:'.self::MAX_KILOBYTES, 'mimes:'.$extensions, 'extensions:'.$extensions],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $types = 'Please attach JPG, PNG, WebP, PDF, Word or Excel files only.';

        return [
            'attachments.max' => 'You can attach up to '.self::MAX_FILES.' files.',
            'attachments.*.max' => 'Each file must be '.self::MAX_KILOBYTES / 1024 .' MB or smaller.',
            'attachments.*.uploaded' => 'A file could not be uploaded. Each file must be '.self::MAX_KILOBYTES / 1024 .' MB or smaller.',
            'attachments.*.mimes' => $types,
            'attachments.*.extensions' => $types,
        ];
    }

    public function download(): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($this->path), 404);

        return Storage::disk(self::DISK)->download($this->path, $this->original_name);
    }
}
