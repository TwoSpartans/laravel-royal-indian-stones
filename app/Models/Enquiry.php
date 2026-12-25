<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use App\Enums\FollowUpStatus;
use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
])]
class Enquiry extends Model
{
    protected function casts(): array
    {
        return [
            'status' => EnquiryStatus::class,
            'quotation_status' => QuotationStatus::class,
            'follow_up_status' => FollowUpStatus::class,
        ];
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
