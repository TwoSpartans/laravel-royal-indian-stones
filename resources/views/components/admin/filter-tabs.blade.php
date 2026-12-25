@props(['label', 'route', 'parameter', 'list', 'current', 'tabs', 'counts'])
<nav class="ap-tabs" aria-label="{{ $label }}">
  @foreach($tabs as $value => $name)
    <a href="{{ route($route, [...$list->parameters, $parameter => $value ?: null, 'page' => null]) }}" @if((string) $current === (string) $value) aria-current="page" @endif>
      {{ $name }} <span>{{ $counts[$value] ?? 0 }}</span>
    </a>
  @endforeach
</nav>
