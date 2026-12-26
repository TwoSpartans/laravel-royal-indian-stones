@props(['trail'])

<nav class="journal-crumbs" aria-label="Breadcrumb">
  <ol>
    @foreach($trail as $step)
      <li>
        @if($loop->last)
          <span aria-current="page">{{ $step['name'] }}</span>
        @else
          <a href="{{ $step['url'] }}">{{ $step['name'] }}</a>
        @endif
      </li>
    @endforeach
  </ol>
</nav>
