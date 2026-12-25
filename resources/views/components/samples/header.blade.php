@props(['title', 'step' => null])
<header class="rs-header">
  @if($step)<x-samples.steps :current="$step" />@endif
  <h1>{{ $title }}</h1>
  {{ $slot }}
</header>
