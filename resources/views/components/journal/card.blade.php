@props(['post', 'layout' => 'card', 'heading' => 'h3', 'loading' => 'lazy'])

@php
    $image = $post->coverPath();
    $topic = $post->visibleTopic();
    $summary = $post->cardExcerpt();
    $sizes = match ($layout) {
        'lead' => '(max-width: 1023px) calc(100vw - 24px), 52vw',
        'full' => '(max-width: 767px) calc(100vw - 24px), 58vw',
        'half' => '(max-width: 639px) calc(100vw - 24px), 48vw',
        'row' => '(max-width: 639px) 180px, (max-width: 1023px) 42vw, 24vw',
        default => '(max-width: 639px) calc(100vw - 24px), (max-width: 1023px) 48vw, (max-width: 1535px) 32vw, 24vw',
    };
@endphp

<article class="journal-card journal-card--{{ $layout }}">
  <div class="journal-card__media">
    @if($image)
      <x-picture src="{{ $image }}" alt="{{ $post->coverAlt() }}" loading="{{ $loading }}" sizes="{{ $sizes }}" />
    @else
      <span class="journal-card__mark" aria-hidden="true"><i class="bi bi-layers"></i></span>
    @endif
  </div>
  <div class="journal-card__body">
    @if($topic)
      <p class="journal-card__topic">{{ $topic->name }}</p>
    @endif
    <{{ $heading }} class="journal-card__title"><a href="{{ $post->url() }}">{{ $post->title }}</a></{{ $heading }}>
    @if($summary !== '')
      <p class="journal-card__summary">{{ $summary }}</p>
    @endif
    <p class="journal-card__meta">
      @if($post->published_on)
        <time datetime="{{ $post->published_on->toDateString() }}">{{ $post->published_on->format('j M Y') }}</time>
      @endif
      <span>{{ $post->readingMinutes() }} min read</span>
      <span class="journal-card__arrow" aria-hidden="true">→</span>
    </p>
  </div>
</article>
