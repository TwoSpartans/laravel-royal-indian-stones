@props(['title', 'text' => null, 'plain' => false])
@php $titleId = 'section-'.\Illuminate\Support\Str::slug($title); @endphp
<section {{ $attributes->class(['ap-card']) }} aria-labelledby="{{ $titleId }}">
  <div class="ap-card-head">
    <div>
      <h2 id="{{ $titleId }}">{{ $title }}</h2>
      @if($text)<p class="ap-help">{{ $text }}</p>@endif
    </div>
    {{ $aside ?? '' }}
  </div>
  @if($plain)
    {{ $slot }}
  @else
    <div class="ap-card-body ap-form">{{ $slot }}</div>
  @endif
</section>
