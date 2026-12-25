@if($paginator->hasPages())
<nav class="ap-pages" aria-label="Pages">
  <p>{{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }}</p>
  <ul>
    <li>
      @if($paginator->onFirstPage())
        <span aria-disabled="true">Previous</span>
      @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
      @endif
    </li>
    @foreach($elements as $element)
      @if(is_string($element))
        <li class="ap-hide-mobile"><span aria-hidden="true">{{ $element }}</span></li>
      @else
        @foreach($element as $page => $url)
          @if($page === $paginator->currentPage())
            <li><span aria-current="page"><span class="ap-sr">Page </span>{{ $page }}</span></li>
          @else
            <li class="ap-hide-mobile"><a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a></li>
          @endif
        @endforeach
      @endif
    @endforeach
    <li>
      @if($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
      @else
        <span aria-disabled="true">Next</span>
      @endif
    </li>
  </ul>
</nav>
@endif
