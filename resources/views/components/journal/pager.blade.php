@props(['pager'])

<nav class="journal-pager" aria-label="Pages of stories">
  @if($pager['previous'])
    <a href="{{ $pager['previous'] }}" rel="prev"><span aria-hidden="true">←</span> Previous</a>
  @endif
  @foreach($pager['pages'] as $page)
    @if($page === null)
      <span class="journal-pager__gap" aria-hidden="true">…</span>
    @elseif($page['number'] === $pager['current'])
      <span class="journal-pager__current" aria-current="page"><span class="visually-hidden">Page </span>{{ $page['number'] }}</span>
    @else
      <a href="{{ $page['url'] }}" aria-label="Page {{ $page['number'] }}">{{ $page['number'] }}</a>
    @endif
  @endforeach
  @if($pager['next'])
    <a href="{{ $pager['next'] }}" rel="next">Next <span aria-hidden="true">→</span></a>
  @endif
</nav>
