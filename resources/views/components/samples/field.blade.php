@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'required' => true, 'options' => null, 'multiline' => false])
@php
  $messages = \App\Support\SampleDetails::messages();
  $emptyMessage = $messages[$name.'.required'] ?? $messages[$name] ?? null;
  $formatMessage = $messages[$name.'.email'] ?? $messages[$name.'.regex'] ?? $messages[$name] ?? null;
  $error = $errors->first($name);
  $control = $attributes->except('class')->merge([
    'id' => $name,
    'name' => $name,
    'required' => $required,
    'aria-invalid' => $error ? 'true' : null,
    'aria-describedby' => trim(($hint ? $name.'-hint ' : '').$name.'-error'),
    'data-empty-message' => $emptyMessage,
    'data-format-message' => $formatMessage,
  ]);
@endphp
<div {{ $attributes->only('class')->class(['rs-field', 'is-invalid' => $error]) }} data-rs-field>
  <label for="{{ $name }}">{{ $label }} <span class="rs-optional" data-rs-optional @if($required) hidden @endif>(optional)</span></label>
  @if($hint)<p class="rs-hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
  @if($options !== null)
    <select {{ $control }}>
      <option value="">Choose a country</option>
      @foreach($options as $key => $text)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>@endforeach
    </select>
  @elseif($multiline)
    <textarea {{ $control }}>{{ $value }}</textarea>
  @else
    <input type="{{ $type }}" value="{{ $value }}" {{ $control }}>
  @endif
  <p class="rs-error" id="{{ $name }}-error" data-rs-error @if(! $error) hidden @endif>{{ $error }}</p>
</div>
