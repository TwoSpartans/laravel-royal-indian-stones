<nav class="ap-switch" aria-label="Inbox">
  @foreach(['messages' => ['Messages', 'admin.enquiries', ['admin.enquiries', 'admin.enquiries.*']], 'inquiries' => ['Bulk inquiries', 'admin.inquiries.index', ['admin.inquiries.*']]] as $key => [$name, $route, $active])
    <a href="{{ route($route) }}" @if(request()->routeIs(...$active)) aria-current="page" @endif>
      {{ $name }}
      @if($navCounts[$key] > 0)<span class="ap-nav-count">{{ $navCounts[$key] }}<span class="ap-sr"> new</span></span>@endif
    </a>
  @endforeach
</nav>
