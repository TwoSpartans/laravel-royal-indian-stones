@props(['label', 'name', 'options', 'value' => null, 'id' => null, 'help' => null, 'wrap' => null])
@php
  $key = str_replace(['[', ']'], ['.', ''], $name);
  $fieldId = $id ?? 'field-'.str_replace('.', '-', $key);
  $invalid = $errors->has($key);
  $describedBy = trim(($help ? $fieldId.'-help ' : '').($invalid ? $fieldId.'-error' : ''));
  $current = (string) old($key, $value);
@endphp
<x-admin.field :class="$wrap" :label="$label" :name="$key" :id="$fieldId" :help="$help">
  <select {{ $attributes->class(['ap-select'])->merge(array_filter(['id' => $fieldId, 'name' => $name, 'aria-describedby' => $describedBy, 'aria-invalid' => $invalid ? 'true' : null])) }}>
    @foreach($options as $option => $text)
      <option value="{{ $option }}" @selected($current === (string) $option)>{{ $text }}</option>
    @endforeach
  </select>
</x-admin.field>
