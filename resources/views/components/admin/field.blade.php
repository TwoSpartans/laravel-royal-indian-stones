@props(['label', 'name', 'id' => null, 'help' => null])
@php
  $fieldId = $id ?? 'field-'.str_replace(['.', '[', ']'], '-', $name);
@endphp
<div {{ $attributes->class(['ap-field']) }}>
  <label class="ap-label" for="{{ $fieldId }}">{{ $label }}</label>
  {{ $slot }}
  @if($help)<p class="ap-help" id="{{ $fieldId }}-help">{{ $help }}</p>@endif
  @error($name)<p class="ap-error" id="{{ $fieldId }}-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>@enderror
</div>
