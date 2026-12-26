@props(['label', 'name', 'checked' => false, 'help' => null, 'value' => '1'])
@php
  $key = str_replace(['[', ']'], ['.', ''], $name);
  $fieldId = 'check-'.str_replace('.', '-', $key);
@endphp
<div class="ap-check-field">
  <label class="ap-check">
    <input {{ $attributes->merge(['type' => 'checkbox', 'name' => $name, 'value' => $value]) }} @checked(session()->hasOldInput() ? (bool) old($key) : $checked) @if($help) aria-describedby="{{ $fieldId }}-help" @endif>
    {{ $label }}
  </label>
  @if($help)<p class="ap-help" id="{{ $fieldId }}-help">{{ $help }}</p>@endif
</div>
