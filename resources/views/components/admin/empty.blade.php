@props(['title', 'icon' => 'inbox', 'text' => null])
<div class="ap-empty">
  <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
  <h2>{{ $title }}</h2>
  @if($text)<p>{{ $text }}</p>@endif
  {{ $slot }}
</div>
