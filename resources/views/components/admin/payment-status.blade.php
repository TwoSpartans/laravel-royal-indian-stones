@props(['status', 'prefix' => ''])
@php
  $tone = match ($status) {
    \App\Enums\SamplePaymentStatus::Paid => 'good',
    \App\Enums\SamplePaymentStatus::Failed => 'bad',
    default => null,
  };
@endphp
<x-admin.badge :tone="$tone">{{ $prefix.$status->label() }}</x-admin.badge>
