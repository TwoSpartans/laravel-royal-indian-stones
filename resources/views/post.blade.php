@extends('layouts.site')

@php
    $cover = $post->coverPath();
    $summary = $post->cardExcerpt(400);
    $showStudio = $post->isStudio()
        && is_array($post->body_document)
        && app(\App\Services\RichContent\QualityChecker::class)->hasVisibleContent($post->body_document);
@endphp

@section('content')
<main id="main" class="journal">
  <header @class(['journal-story-head', 'has-photo' => $cover !== null])>
    <div class="container journal-story-head__inner">
      <div class="journal-story-head__copy">
        <x-journal.crumbs :trail="[...$trail, ['name' => $post->title, 'url' => $post->url()]]" />
        @if($preview)
          <p class="journal-story-head__preview">Preview. Visitors do not see this page.</p>
        @endif
        @if($topic)
          <p class="journal-card__topic"><a href="{{ $topic->url() }}">{{ $topic->name }}</a></p>
        @endif
        <h1>{{ $post->title }}</h1>
        @if($summary !== '')
          <p class="journal-story-head__summary">{{ $summary }}</p>
        @endif
        <p class="journal-story-head__meta">
          <span>By @if($post->author)<a href="{{ $post->author->url() }}" rel="author">{{ $post->author->name }}</a>@else{{ $post->authorName() }}@endif</span>
          @if($post->published_on)
            <time datetime="{{ $post->published_on->toDateString() }}">{{ $post->published_on->format('j F Y') }}</time>
          @endif
          <span>{{ $post->readingMinutes() }} min read</span>
        </p>
      </div>
      @if($cover)
        <div class="journal-story-head__photo">
          <x-picture src="{{ $cover }}" alt="{{ $post->coverAlt() }}" loading="eager" fetchpriority="high" sizes="(max-width: 899px) calc(100vw - 24px), 48vw" />
        </div>
      @endif
    </div>
  </header>

  <div class="page-body">
    <div id="blog" class="blog">
      <div class="container journal-read">
        <article class="entry entry-single" aria-label="{{ $post->title }}">
          <div @class(['entry-content', 'rich-content' => $showStudio])>
            @if($showStudio)
              {!! app(\App\Services\RichContent\RichContentRenderer::class)->render($post) !!}
            @else
              {!! $post->body !!}
            @endif
          </div>
          @if(is_array($post->tags) && $post->tags !== [])
            <ul class="journal-tags" aria-label="Tags">
              @foreach($post->tags as $tag)
                <li>#{{ $tag }}</li>
              @endforeach
            </ul>
          @endif
          @unless($preview)
            <section class="journal-comments" aria-labelledby="journal-comments-title">
              @if($post->comments->isNotEmpty())
                <h2>Comments</h2>
                @foreach($post->comments as $comment)
                  <p><strong>{{ $comment->name }}</strong><br>{{ $comment->body }}</p>
                @endforeach
              @endif
              <form method="post" action="{{ route('comments.store', $post->slug) }}" class="quote-form">
                @csrf
                <h2 id="journal-comments-title">Leave a comment</h2>
                <div class="form-grid">
                  <div><label for="comment_name">Name</label><input id="comment_name" name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></div>
                  <div><label for="comment_email">Email</label><input id="comment_email" name="email" type="email" required maxlength="254" autocomplete="email" value="{{ old('email') }}"></div>
                  <div class="full-width"><label for="comment_body">Comment</label><textarea id="comment_body" name="body" rows="4" required minlength="5" maxlength="2000">{{ old('body') }}</textarea></div>
                </div>
                @if($errors->any())<p class="form-status is-error" role="alert">{{ $errors->first() }}</p>@endif
                @if(session('comment_status'))<p class="form-status is-success" role="status">{{ session('comment_status') }}</p>@endif
                <button class="ris-button" type="submit">Submit comment</button>
              </form>
            </section>
          @endunless
        </article>

        <aside class="journal-side" aria-label="More from {{ \App\Models\JournalSetting::NAME }}">
          @if($recent->isNotEmpty())
            <section aria-labelledby="journal-latest-title">
              <h2 id="journal-latest-title">Latest stories</h2>
              <ul class="journal-side__stories">
                @foreach($recent as $story)
                  <li>
                    <a href="{{ $story->url() }}">
                      @if($story->coverPath())
                        <x-picture src="{{ $story->coverPath() }}" alt="" loading="lazy" sizes="120px" />
                      @else
                        <span class="journal-card__mark" aria-hidden="true"><i class="bi bi-layers"></i></span>
                      @endif
                      <span>
                        <strong>{{ $story->title }}</strong>
                        @if($story->published_on)
                          <time datetime="{{ $story->published_on->toDateString() }}">{{ $story->published_on->format('j M Y') }}</time>
                        @endif
                      </span>
                    </a>
                  </li>
                @endforeach
              </ul>
            </section>
          @endif
          @if($topics->isNotEmpty())
            <section aria-labelledby="journal-topics-title">
              <h2 id="journal-topics-title">Topics</h2>
              <div class="journal-pills">
                @foreach($topics as $item)
                  <a href="{{ $item->url() }}">{{ $item->name }}</a>
                @endforeach
              </div>
            </section>
          @endif
          <section class="journal-side__contact" aria-labelledby="journal-contact-title">
            <h2 id="journal-contact-title">Need stone for a project?</h2>
            <p>Send us the stone, size and finish you need, and we will reply with a quotation.</p>
            <a class="ris-button" href="{{ route('contact') }}">Request a quote</a>
          </section>
        </aside>
      </div>
    </div>
  </div>

  @if($related->isNotEmpty())
    <section class="journal-part" aria-labelledby="journal-related-title">
      <div class="container">
        <x-journal.heading id="journal-related-title" title="Keep reading">
          <a class="journal-more" href="{{ url('/blog') }}">All stories <span aria-hidden="true">→</span></a>
        </x-journal.heading>
        <div class="journal-cards journal-cards--three">
          @foreach($related as $story)
            <x-journal.card :post="$story" />
          @endforeach
        </div>
      </div>
    </section>
  @endif

  @if($shop)
    <x-journal.shop-row :shop="$shop" />
  @endif
</main>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/article-gallery.js') }}?v=1" defer></script>
@endpush

@push('head')
@include('partials.journal-head')
@endpush
