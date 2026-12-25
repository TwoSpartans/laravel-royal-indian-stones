@props(['desktop', 'mobile'])
<div {{ $attributes->class(['ap-device']) }} role="group" aria-label="Preview size">
  <button type="button" {!! $desktop !!} aria-pressed="true"><i class="bi bi-display" aria-hidden="true"></i> Desktop</button>
  <button type="button" {!! $mobile !!} aria-pressed="false"><i class="bi bi-phone" aria-hidden="true"></i> Phone</button>
</div>
