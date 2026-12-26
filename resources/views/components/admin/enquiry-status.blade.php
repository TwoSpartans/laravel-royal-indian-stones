@props(['status'])
@php
  $tone = match ($status) {
    \App\Enums\EnquiryStatus::New => 'warn',
    \App\Enums\EnquiryStatus::Quoted => 'good',
    \App\Enums\EnquiryStatus::InReview, \App\Enums\EnquiryStatus::FollowUp => 'info',
    \App\Enums\EnquiryStatus::Spam => 'bad',
    default => null,
  };
@endphp
<x-admin.badge :tone="$tone">{{ $status?->label() ?? 'New' }}</x-admin.badge>
