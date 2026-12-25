<aside class="ap-sidebar" id="ap-sidebar">
  <div class="ap-brand">
    <a href="{{ route('admin.dashboard') }}"><img src="{{ asset('assets/img/royal-indian-stones-logo.png') }}" width="2500" height="260" alt="Royal Indian Stones admin"></a>
    <button type="button" class="ap-icon-btn" data-menu-close aria-label="Close menu"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
  </div>
  <nav class="ap-nav" aria-label="Admin">
    @foreach($navGroups as $group)
      @if($group['title'])<h2 class="ap-nav-title" id="ap-nav-{{ $loop->index }}">{{ $group['title'] }}</h2>@endif
      <ul @if($group['title']) aria-labelledby="ap-nav-{{ $loop->index }}" @endif>
        @foreach($group['items'] as $item)
          @php $waiting = $navCounts[$item['count'] ?? ''] ?? 0; @endphp
          <li>
            <a href="{{ route($item['route']) }}" @if(request()->routeIs(...$item['active'])) aria-current="page" @endif>
              <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>
              {{ $item['label'] }}
              @if($waiting > 0)
                <span class="ap-nav-count">{{ $waiting > 99 ? '99+' : $waiting }}<span class="ap-sr"> waiting</span></span>
              @endif
            </a>
          </li>
        @endforeach
      </ul>
    @endforeach
    <ul class="ap-nav-foot" aria-label="Leave the admin panel">
      <li><a href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View website<span class="ap-sr">, opens a new tab</span></a></li>
      @if(auth()->user()?->portal_role)
        <li><a href="{{ route('portal.home') }}"><i class="bi bi-people" aria-hidden="true"></i> Staff portal</a></li>
      @endif
      <li>
        <form method="post" action="{{ route('admin.logout') }}">
          @csrf
          <button type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</button>
        </form>
      </li>
    </ul>
  </nav>
</aside>
