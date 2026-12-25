@props(['tone' => 'info', 'title' => null])
@php
  $icon = ['info' => 'info-circle', 'success' => 'check-circle', 'error' => 'exclamation-circle'][$tone];
@endphp
<div {{ $attributes->class(['rs-alert', 'is-'.$tone])->merge(['role' => $tone === 'error' ? 'alert' : 'status']) }}>
  <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
  <div>
    @if($title)<strong>{{ $title }}</strong>@endif
    {{ $slot }}
  </div>
</div>
