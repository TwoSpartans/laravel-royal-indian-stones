@extends('layouts.site')

@section('content')
<main id="main" class="journal">
  <section class="journal-cover" data-part="cover" aria-labelledby="journal-title">
    <div class="container journal-cover__inner">
      <div class="journal-cover__copy">
        <x-journal.crumbs :trail="$trail" />
        <p class="eyebrow">{{ $cover['eyebrow'] }}</p>
        <h1 id="journal-title">{{ $cover['lead'] }}@if($cover['emphasis'] !== '') <em>{{ $cover['emphasis'] }}</em>@endif</h1>
        <p class="journal-cover__text">{{ $cover['introduction'] }}</p>
        @unless($isEmpty)
          <a class="ris-button" href="#stories">{{ $cover['button'] }} <span aria-hidden="true">↓</span></a>
        @endunless
      </div>
      <figure class="journal-cover__photo">
        <x-picture src="{{ $cover['image'] }}" alt="{{ $cover['alt'] }}" loading="eager" fetchpriority="high" sizes="(max-width: 899px) calc(100vw - 24px), 52vw" />
        @if($cover['caption'] !== '')
          <figcaption>{{ $cover['caption'] }}</figcaption>
        @endif
      </figure>
    </div>
  </section>

  @if($isEmpty)
    <section class="journal-part" aria-labelledby="journal-empty-title">
      <div class="container">
        <div class="journal-empty">
          <i class="bi bi-layers" aria-hidden="true"></i>
          <h2 id="journal-empty-title">Stories are on the way</h2>
          <p>We have not published a story yet. Until then, see the stones we supply or read about the company.</p>
          <div class="button-row">
            <a class="ris-button" href="{{ url('/products') }}">Browse the stones</a>
            <a class="ris-button ris-button-outline" href="{{ url('/aboutus') }}">About us</a>
            <a class="ris-button ris-button-outline" href="{{ route('contact') }}">Contact us</a>
          </div>
        </div>
      </div>
    </section>
  @else
    <x-journal.browse :topics="$topics" />

    @if($edit->isNotEmpty())
      <section class="journal-part" data-part="edit" aria-labelledby="journal-edit-title">
        <div class="container">
          <x-journal.heading id="journal-edit-title" :kicker="$editCopy['kicker']" :title="$editCopy['heading']" />
          <x-journal.edit :posts="$edit" />
        </div>
      </section>
    @endif

    @if($shop)
      <x-journal.shop-row :shop="$shop" />
    @endif

    @if($people)
      <section class="journal-part" data-part="people" aria-labelledby="journal-people-title">
        <div class="container">
          <div class="journal-people">
            <div class="journal-people__photo">
              <x-picture src="{{ $people['image'] }}" alt="{{ $people['alt'] }}" loading="lazy" sizes="(max-width: 767px) calc(100vw - 24px), 50vw" />
            </div>
            <div class="journal-people__copy">
              <p class="eyebrow">{{ $people['eyebrow'] }}</p>
              <h2 id="journal-people-title">{{ $people['heading'] }}</h2>
              @if($people['body'] !== '')
                <p>{{ $people['body'] }}</p>
              @endif
              <a class="ris-button ris-button-light" href="{{ $people['url'] }}">{{ $people['label'] }} <span aria-hidden="true">→</span></a>
            </div>
          </div>
        </div>
      </section>
    @endif

    @if($closer)
      <section class="journal-part" data-part="closer" aria-labelledby="journal-closer-title">
        <div class="container">
          <x-journal.heading id="journal-closer-title" :kicker="$closer['kicker']" :title="$closer['heading']">
            <a class="journal-more" href="{{ $closer['topic']->url() }}">All in {{ $closer['topic']->name }} <span aria-hidden="true">→</span></a>
          </x-journal.heading>
          <x-journal.edit :posts="$closer['stories']" />
        </div>
      </section>
    @endif

    @if($stories->isNotEmpty())
      <section class="journal-part" data-part="list" aria-labelledby="journal-list-title">
        <div class="container">
          <x-journal.heading id="journal-list-title" :title="$listHeading" />
          <div class="journal-cards">
            @foreach($stories as $post)
              <x-journal.card :post="$post" />
            @endforeach
          </div>
          @if($pager)
            <x-journal.pager :pager="$pager" />
          @endif
        </div>
      </section>
    @endif
  @endif
</main>
@endsection

@push('head')
@include('partials.journal-head')
@endpush
