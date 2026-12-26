@props(['topics', 'topic' => null, 'search' => ''])

<div class="journal-browse" id="stories" data-part="browse">
  <div class="container journal-browse__inner">
    <nav class="journal-pills" aria-label="Topics">
      <a href="{{ url('/blog') }}" @if($topic === null && $search === '') aria-current="page" @endif>All stories</a>
      @foreach($topics as $item)
        <a href="{{ $item->url() }}" @if($topic?->is($item)) aria-current="page" @endif>{{ $item->name }}</a>
      @endforeach
    </nav>
    <form class="journal-search" method="get" action="{{ url('/blog') }}" role="search">
      @if($topic)
        <input type="hidden" name="category" value="{{ $topic->slug }}">
      @endif
      <label class="visually-hidden" for="journal-search">{{ $topic ? 'Search stories in '.$topic->name : 'Search stories' }}</label>
      <input id="journal-search" type="search" name="q" value="{{ $search }}" placeholder="{{ $topic ? 'Search in '.$topic->name : 'Search stories' }}" maxlength="100" enterkeyhint="search">
      <button type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
    </form>
  </div>
</div>
