@props(['label' => 'Save changes', 'cancel' => null])
<div {{ $attributes->class(['ap-save']) }}>
  <p class="ap-save-note" role="status" data-save-note></p>
  {{ $slot }}
  @if($cancel)<a class="ap-btn" href="{{ $cancel }}">Cancel</a>@endif
  <button class="ap-btn ap-btn-primary" type="submit">{{ $label }}</button>
</div>
