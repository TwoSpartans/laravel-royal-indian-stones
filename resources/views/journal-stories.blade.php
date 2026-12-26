@extends('layouts.site')

@section('content')
<main id="main" class="journal">
  <section class="journal-band" aria-labelledby="journal-title">
    <div class="container">
      <x-journal.crumbs :trail="$trail" />
      <div class="journal-band__inner">
        @if($header['photo'] ?? null)
          <div class="journal-band__photo">
            <x-picture src="{{ $header['photo']['path'] }}" alt="{{ $header['photo']['alt'] }}" loading="eager" sizes="120px" />
          </div>
        @endif
        <div>
          <p class="eyebrow">{{ $header['kicker'] }}</p>
          <h1 id="journal-title">{{ $header['heading'] }}</h1>
          @if($header['text'] !== '')
            <p class="journal-band__text">{!! nl2br(e($header['text'])) !!}</p>
          @endif
          <p class="journal-band__count">{{ $header['count'] }}</p>
        </div>
      </div>
    </div>
  </section>

  @if($topics !== null)
    <x-journal.browse :topics="$topics" :topic="$topic" :search="$search" />
  @endif

  <section class="journal-part" aria-labelledby="journal-list-title">
    <div class="container">
      @if($stories->isEmpty())
        <div class="journal-empty">
          <i class="bi bi-layers" aria-hidden="true"></i>
          <h2 id="journal-list-title">{{ $header['emptyHeading'] }}</h2>
          @if($search !== '')
            @if($header['ideas'] !== [])
              <p>Try another word, for example
                @foreach($header['ideas'] as $idea)<a href="{{ url('/blog').'?'.http_build_query(['q' => $idea]) }}">{{ $idea }}</a>{{ $loop->last ? '.' : ($loop->remaining === 1 ? ' or ' : ', ') }}@endforeach
              </p>
            @else
              <p>Try another word, or a shorter one.</p>
            @endif
          @else
            <p>New stories will appear here.</p>
          @endif
          <div class="button-row">
            <a class="ris-button" href="{{ url('/blog') }}">All stories</a>
            @if($search !== '' && $topic)
              <a class="ris-button ris-button-outline" href="{{ url('/blog').'?'.http_build_query(['q' => $search]) }}">Search all topics</a>
            @endif
          </div>
        </div>
      @else
        <h2 id="journal-list-title" class="visually-hidden">Stories</h2>
        <div class="journal-cards">
          @foreach($stories as $post)
            <x-journal.card :post="$post" :loading="$loop->index < 2 ? 'eager' : 'lazy'" />
          @endforeach
        </div>
        @if($pager)
          <x-journal.pager :pager="$pager" />
        @endif
      @endif
    </div>
  </section>
</main>
@endsection

@push('head')
@include('partials.journal-head')
@endpush
