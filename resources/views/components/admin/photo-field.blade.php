@props(['label', 'name', 'current' => null, 'help' => null, 'remove' => null, 'removeLabel' => 'Remove the current photo', 'shape' => null])
@php
  $fieldId = 'field-'.$name;
  $removing = $remove !== null && (bool) old($remove);
@endphp
<div class="ap-photo" data-photo>
  <div @class(['ap-photo-frame', 'is-'.$shape => $shape])>
    <img src="{{ $current ? asset($current) : '' }}" alt="" data-photo-image @if(! $current) hidden @endif>
    <span data-photo-empty @if($current) hidden @endif><i class="bi bi-image" aria-hidden="true"></i> No photo yet</span>
  </div>
  <div class="ap-form">
    <x-admin.input type="file" :label="$label" :name="$name" :id="$fieldId" :help="$help" accept="image/jpeg,image/png,image/webp" data-photo-input />
    <p class="ap-help" role="status" data-photo-note></p>
    @if($current && $remove)
      <label class="ap-check"><input type="checkbox" name="{{ $remove }}" value="1" @checked($removing)> {{ $removeLabel }}</label>
    @endif
  </div>
</div>
