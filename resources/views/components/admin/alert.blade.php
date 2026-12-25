@props(['tone' => 'info'])
@php
  $icon = ['good' => 'check-circle', 'bad' => 'exclamation-octagon', 'warn' => 'exclamation-triangle', 'info' => 'info-circle'][$tone];
@endphp
<div {{ $attributes->class(['ap-alert', 'is-'.$tone]) }} role="{{ $tone === 'bad' ? 'alert' : 'status' }}">
  <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
  <div>{{ $slot }}</div>
</div>
