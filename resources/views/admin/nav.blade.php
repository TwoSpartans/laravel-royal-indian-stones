<nav class="admin-nav" aria-label="Admin navigation">
  @foreach($navGroups as $group)
    @if($group['title'])
      <details class="admin-nav-group" open>
        <summary>
          <span>{{ $group['title'] }}</span>
          <i class="bi bi-chevron-down"></i>
        </summary>
        <div>
    @endif
    @foreach($group['items'] as $item)
      @php
        $active = request()->routeIs(...$item['active']);
        $waiting = $navCounts[$item['count'] ?? ''] ?? 0;
      @endphp
      <a href="{{ route($item['route']) }}" class="admin-nav-link {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>
        <i class="bi bi-{{ $item['icon'] }}"></i>
        <span>{{ $item['label'] }}</span>
        @if($waiting > 0)
          <span class="admin-count">{{ $waiting > 99 ? '99+' : $waiting }}</span>
        @endif
      </a>
    @endforeach
    @if($group['title'])
        </div>
      </details>
    @endif
  @endforeach
</nav>
