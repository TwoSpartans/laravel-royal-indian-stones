@props(['status'])
@php
  $tone = match ($status) {
    \App\Enums\SampleOrderStatus::Paid => 'warn',
    \App\Enums\SampleOrderStatus::Processing, \App\Enums\SampleOrderStatus::Shipped => 'info',
    \App\Enums\SampleOrderStatus::Delivered => 'good',
    \App\Enums\SampleOrderStatus::PaymentFailed => 'bad',
    default => null,
  };
@endphp
<x-admin.badge :tone="$tone">{{ $status->label() }}</x-admin.badge>
