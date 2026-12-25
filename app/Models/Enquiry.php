<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use App\Enums\FollowUpStatus;
use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'email',
    'subject',
    'message',
    'product',
    'product_slug',
    'quantity',
    'dimensions',
    'finish',
    'destination',
    'reference',
    'inquiry_type',
    'status',
    'quotation_status',
    'follow_up_status',
    'assigned_to',
    'company_name',
    'phone_country_code',
    'phone',
    'product_form',
    'thickness',
    'size_grade',
    'quantity_unit',
    'destination_port',
    'project_requirements',
    'target_date',
])]
class Enquiry extends Model
{
    public const BULK = 'bulk_export';

    protected function casts(): array
    {
        return [
            'status' => EnquiryStatus::class,
            'quotation_status' => QuotationStatus::class,
            'follow_up_status' => FollowUpStatus::class,
            'target_date' => 'date',
        ];
    }

    /**
     * Messages from the contact form.
     */
    public function scopeMessages(Builder $query): Builder
    {
        return $query->whereNot('inquiry_type', self::BULK);
    }

    /**
     * Bulk and export inquiries.
     */
    public function scopeBulk(Builder $query): Builder
    {
        return $query->where('inquiry_type', self::BULK);
    }

    public function isBulk(): bool
    {
        return $this->inquiry_type === self::BULK;
    }

    /**
     * What the buyer is told on screen after sending the form.
     */
    public function confirmation(): string
    {
        return 'Thank you. We have received your enquiry. Your reference is '.$this->reference.'. We will reply to '.$this->email.'.'
            .self::replyTimeSentence();
    }

    /**
     * The usual reply time, or nothing while it is not set in the admin panel.
     */
    public static function replyTimeSentence(): string
    {
        $replyTime = rtrim((string) CompanySetting::current()->reply_time, '. ');

        return $replyTime === '' ? '' : ' We usually reply '.$replyTime.'.';
    }

    /**
     * Everything the buyer wrote, without repeating the same text.
     */
    public function requirements(): string
    {
        return collect([$this->project_requirements, $this->message])->filter()->unique()->implode("\n\n");
    }

    /**
     * The filled-in details of the request, as listed in emails.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        return array_filter([
            'Company' => (string) $this->company_name,
            'Phone or WhatsApp' => trim($this->phone_country_code.' '.$this->phone),
            'Stone' => (string) $this->product,
            'Form' => (string) $this->product_form,
            'Dimensions' => (string) $this->dimensions,
            'Thickness' => (string) $this->thickness,
            'Finish' => (string) $this->finish,
            'Size grade' => (string) $this->size_grade,
            'Quantity' => trim($this->quantity.' '.$this->quantity_unit),
            'Destination' => (string) $this->destination,
            'Port or delivery location' => (string) $this->destination_port,
            'Date needed' => (string) $this->target_date?->format('j F Y'),
            'Files' => $this->attachments->pluck('original_name')->implode(', '),
        ], filled(...));
    }

    public static function attachmentDirectory(int $id): string
    {
        return 'enquiry-attachments/'.$id;
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(EnquiryAttachment::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(EnquiryNote::class)->latest();
    }

    public function replies(): HasMany
    {
        return $this->hasMany(EnquiryReply::class)->latest();
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
