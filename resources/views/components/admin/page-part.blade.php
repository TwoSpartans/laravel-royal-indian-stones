@props(['part', 'title', 'number', 'text' => null, 'switch' => null, 'on' => true, 'open' => false])
<details {{ $attributes->class(['ap-card', 'journal-editor-part']) }} data-editor-part="{{ $part }}" @if($open) open @endif>
  <summary>
    <span class="journal-editor-number" aria-hidden="true">{{ $number }}</span>
    <h2>{{ $title }}</h2>
    <span class="ap-badge is-bad" data-part-errors hidden></span>
    @if($switch)
      <span @class(['ap-badge', 'is-good' => $on]) data-part-state="{{ $switch }}">{{ $on ? 'On' : 'Off' }}</span>
    @endif
    <i class="bi bi-chevron-down" aria-hidden="true"></i>
  </summary>
  <div class="ap-card-body ap-form">
    @if($text)<p class="ap-help">{{ $text }}</p>@endif
    {{ $slot }}
  </div>
</details>
