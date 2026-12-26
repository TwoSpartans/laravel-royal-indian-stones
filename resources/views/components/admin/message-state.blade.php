@props(['status'])
@switch($status)
  @case(\App\Enums\EnquiryStatus::New)
    <x-admin.badge tone="warn">New</x-admin.badge>
    @break
  @case(\App\Enums\EnquiryStatus::Spam)
    <x-admin.badge tone="bad">Spam</x-admin.badge>
    @break
  @default
    <x-admin.badge>Handled</x-admin.badge>
@endswitch
