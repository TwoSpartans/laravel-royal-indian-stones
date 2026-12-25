<nav class="ap-switch" aria-label="Sitemap">
  @foreach(['admin.sitemap.index' => 'Overview', 'admin.sitemap.exclusions' => 'Left out', 'admin.sitemap.history' => 'History'] as $route => $name)
    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $name }}</a>
  @endforeach
</nav>
