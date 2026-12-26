@extends('layouts.site')

@section('content')
<main id="main" class="catalogue-page">
  <section class="catalogue-intro">
    <div class="container">
      <h1>{{ $category->heading ?: $category->name }}</h1>
      @forelse($introduction as $paragraph)
        <p>{{ $paragraph }}</p>
      @empty
        @if($category->description)
          <p>{{ $category->description }}</p>
        @endif
      @endforelse
      <p class="category-quote"><a class="ris-button" href="{{ route('contact', ['category' => $category->slug]) }}" data-track="quote_click">{{ $category->quoteLabel() }}</a></p>
      <x-minimum-order />
      <p><a class="text-link" href="{{ url('/products') }}?material={{ urlencode($category->name) }}">Filter this material in search →</a></p>
    </div>
  </section>
  <section class="catalogue-section">
    <div class="container">
      @if($listing['options'] !== [])
        <nav class="category-filter" aria-label="{{ $listing['label'] }}">
          @foreach($listing['options'] as $option)
            <a href="{{ $option['url'] }}" @class(['is-active' => $option['active']]) @if($option['active']) aria-current="page" @endif>{{ $option['label'] }}</a>
          @endforeach
        </nav>
      @endif
      <p id="product_count">{{ $listing['count'] }} {{ $listing['count'] === 1 ? 'product' : 'products' }}</p>
      @if($listing['count'] === 0)
        <div class="empty-state"><h2>No products in this category yet</h2><p><a href="{{ route('contact', ['category' => $category->slug]) }}">Ask our team</a> about {{ $category->name }}.</p></div>
      @else
        @foreach($listing['groups'] as $group)
          @if(!$loop->first)
            <hr class="category-group-rule">
          @endif
          <div class="category-group">
            @if($group['showHeading'])
              <h2 class="category-group-title">{{ $group['label'] }}</h2>
            @endif
            <div class="product-grid">
              @foreach($group['products'] as $product)
                <a class="catalogue-card" href="{{ url('/'.$product->slug) }}" data-track="product_view" data-product="{{ $product->slug }}">
                  @if($image = $product->images->first())
                    <x-picture src="{{ $image->path }}" alt="{{ $product->name }}" :width="$image->width ? (string) $image->width : null" :height="$image->height ? (string) $image->height : null" loading="lazy" sizes="(max-width: 450px) calc(100vw - 32px), (max-width: 991px) calc(50vw - 20px), 32vw" />
                  @endif
                  <div class="catalogue-card-body">
                    <p class="eyebrow">{{ $category->name }}</p>
                    <div class="catalogue-card-title">
                      <h2>{{ $product->name }}</h2>
                      <span class="text-link">View stone →</span>
                    </div>
                    <p class="catalogue-card-detail">{{ $product->cardDetail() }}</p>
                  </div>
                </a>
              @endforeach
            </div>
          </div>
        @endforeach
        @if($comparison)
          <section class="stone-comparison" aria-labelledby="comparison-title">
            <h2 id="comparison-title">Compare the stones</h2>
            @if($comparison['shared'] !== [])
              <dl class="stone-comparison-shared">
                @foreach($comparison['shared'] as $label => $value)
                  <div><dt>{{ $label }}, all stones</dt><dd>{{ $value }}</dd></div>
                @endforeach
              </dl>
            @endif
            <div class="stone-comparison-scroll" role="region" aria-labelledby="comparison-title" tabindex="0">
              <table>
                <thead>
                  <tr>
                    <th scope="col">Stone</th>
                    @foreach($comparison['columns'] as $column)<th scope="col">{{ $column }}</th>@endforeach
                  </tr>
                </thead>
                <tbody>
                  @foreach($comparison['rows'] as $row)
                    <tr>
                      <th scope="row"><a href="{{ url('/'.$row['slug']) }}">{{ $row['name'] }}</a></th>
                      @foreach($comparison['columns'] as $column)<td>{{ $row['values'][$column] ?? 'Ask us' }}</td>@endforeach
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </section>
        @endif
        @if($category->questions)
          <section class="category-questions" aria-labelledby="category-questions-title">
            <h2 id="category-questions-title">Questions from buyers</h2>
            @foreach($category->answeredQuestions() as $entry)
              <h3>{{ $entry['question'] }}</h3>
              <p>{{ $entry['answer'] }}</p>
            @endforeach
          </section>
        @endif
        <section class="category-close" aria-labelledby="category-close-title">
          <h2 id="category-close-title">Found the right stone?</h2>
          <p>Send us the size, finish, quantity and destination. We will reply with a price.</p>
          <a class="ris-button" href="{{ route('contact', ['category' => $category->slug]) }}" data-track="quote_click">{{ $category->quoteLabel() }}</a>
          <x-minimum-order />
        </section>
      @endif
    </div>
  </section>
</main>
@endsection
