@props(['label', 'name', 'items' => [], 'limit' => 1, 'source', 'choose', 'empty', 'multiple' => true, 'ordered' => true])
@php
  $input = $multiple ? $name.'[]' : $name;
  $messages = collect($errors->get($name))->merge(collect($errors->get($name.'.*'))->flatten())->unique();
@endphp
{{-- Chosen stories or products in order. journal-editor.js opens the list to choose from. --}}
<div class="ap-field journal-picker" role="group" aria-labelledby="picker-{{ $name }}-label" data-picker="{{ $name }}" data-input="{{ $input }}" data-limit="{{ $limit }}" data-source="{{ $source }}" data-choose="{{ $choose }}">
  <p class="ap-label" id="picker-{{ $name }}-label">{{ $label }}</p>
  <ol class="journal-picked" data-picked>
    @foreach($items as $item)
      <li data-id="{{ $item['id'] }}">
        <input type="hidden" name="{{ $input }}" value="{{ $item['id'] }}">
        <span class="journal-picked-photo">@if($item['image'])<img src="{{ $item['image'] }}" alt="" loading="lazy">@else<i class="bi bi-image" aria-hidden="true"></i>@endif</span>
        <span class="journal-picked-text"><strong>{{ $item['title'] }}</strong><small>{{ $item['detail'] }}</small></span>
        <span class="journal-picked-tools">
          @if($ordered)
            <button type="button" class="ap-icon-btn" data-move="-1" aria-label="Move {{ $item['title'] }} up"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
            <button type="button" class="ap-icon-btn" data-move="1" aria-label="Move {{ $item['title'] }} down"><i class="bi bi-arrow-down" aria-hidden="true"></i></button>
          @endif
          <button type="button" class="ap-icon-btn is-danger" data-drop aria-label="Remove {{ $item['title'] }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </span>
      </li>
    @endforeach
  </ol>
  <p class="ap-help" data-picker-note data-empty="{{ $empty }}">{{ $items === [] ? $empty : '' }}</p>
  <button type="button" class="ap-btn journal-picker-open" data-picker-open><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ $choose }}</button>
  @foreach($messages as $message)
    <p class="ap-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>
  @endforeach
</div>
