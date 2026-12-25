@props(['label', 'cancel' => null])
<div class="ap-actions">
  <button class="ap-btn ap-btn-primary" type="submit">{{ $label }}</button>
  @if($cancel)<a class="ap-btn" href="{{ $cancel }}">Cancel</a>@endif
</div>
