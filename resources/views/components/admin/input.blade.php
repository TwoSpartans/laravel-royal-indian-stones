@props(['label', 'name', 'value' => null, 'id' => null, 'help' => null, 'type' => 'text', 'rows' => null, 'wrap' => null])
@php
  $key = str_replace(['[', ']'], ['.', ''], $name);
  $fieldId = $id ?? 'field-'.str_replace('.', '-', $key);
  $invalid = $errors->has($key);
  $describedBy = trim(($help ? $fieldId.'-help ' : '').($invalid ? $fieldId.'-error' : ''));
  $shared = $attributes->class(['ap-input'])->merge(array_filter([
      'id' => $fieldId,
      'name' => $name,
      'aria-describedby' => $describedBy,
      'aria-invalid' => $invalid ? 'true' : null,
  ]));
@endphp
<x-admin.field :class="$wrap" :label="$label" :name="$key" :id="$fieldId" :help="$help">
  @if($rows)
    <textarea {{ $shared->merge(['rows' => $rows]) }}>{{ old($key, $value) }}</textarea>
  @elseif($type === 'file')
    <input {{ $shared->merge(['type' => 'file']) }}>
  @else
    <input {{ $shared->merge(['type' => $type, 'value' => old($key, $value)]) }}>
  @endif
</x-admin.field>
