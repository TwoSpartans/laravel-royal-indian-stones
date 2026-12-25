@props(['current'])
@php
  $steps = [
    1 => ['Choose', route('samples.index')],
    2 => ['Details', route('samples.details')],
    3 => ['Review and pay', route('samples.review')],
    4 => ['Done', null],
  ];
@endphp
<nav class="rs-steps" aria-label="Order progress" style="--step:{{ $current }}">
  <p class="rs-steps-short">Step {{ $current }} of 4: {{ $steps[$current][0] }}</p>
  <ol>
    @foreach($steps as $number => [$label, $url])
      <li @class(['is-done' => $number < $current || $current === 4, 'is-current' => $number === $current && $current !== 4]) @if($number === $current) aria-current="step" @endif>
        @if($number < $current && $current < 4)
          <a href="{{ $url }}" @if($number === 1) data-rs-keep-draft @endif><span class="rs-step-mark"><i class="bi bi-check-lg" aria-hidden="true"></i></span>{{ $label }}</a>
        @else
          <span class="rs-step"><span class="rs-step-mark">@if($current === 4)<i class="bi bi-check-lg" aria-hidden="true"></i>@else{{ $number }}@endif</span>{{ $label }}</span>
        @endif
      </li>
    @endforeach
  </ol>
</nav>
