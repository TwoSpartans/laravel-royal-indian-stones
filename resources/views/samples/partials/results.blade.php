@php
  $chosen = collect($quote['lines'])->groupBy('product_id')->map->count();
@endphp
<div class="rs-results-head">
  <p role="status">{{ number_format($stones->total()) }} {{ $stones->total() === 1 ? 'stone' : 'stones' }}@if($filtered) found @endif</p>
  @if($filtered)<a class="rs-text-button" href="{{ route('samples.index') }}" data-rs-clear>Clear search and filters</a>@endif
</div>
@if($stones->isEmpty())
  <div class="rs-empty">
    <h2>No stone matches</h2>
    <p>Try a different name, or clear the search and filters.</p>
    <a class="ris-button" href="{{ route('samples.index') }}" data-rs-clear>Show all stones</a>
  </div>
@else
  <ul class="rs-cards">
    @foreach($stones as $stone)
      <li class="rs-card @if($chosen->has($stone['id'])) is-chosen @endif" data-rs-card="{{ $stone['id'] }}">
        <x-samples.image class="rs-card-photo" :src="$stone['image']" :alt="$stone['name']" sizes="(max-width: 575px) calc(100vw - 24px), (max-width: 991px) 50vw, 360px" :loading="$loop->index < 3 ? 'eager' : 'lazy'" />
        <div class="rs-card-body">
          <h3>{{ $stone['name'] }}</h3>
          <p>{{ $stone['type'] }}</p>
          <p class="rs-card-finish">{{ implode(', ', array_slice($stone['finishes'], 0, 3)) }}@if(count($stone['finishes']) > 3) and {{ count($stone['finishes']) - 3 }} more @endif</p>
          <a class="ris-button ris-button-outline" href="{{ url('/'.$stone['slug']) }}" data-rs-open="{{ $stone['slug'] }}" data-track="sample_click" data-product="{{ $stone['slug'] }}" aria-label="Choose size and finish for {{ $stone['name'] }}"><span data-rs-card-label>{{ $chosen->has($stone['id']) ? 'Chosen. Add more' : 'Choose size and finish' }}</span></a>
        </div>
      </li>
    @endforeach
  </ul>
  @if($stones->hasPages())
    <nav class="rs-pages" aria-label="Pages of stones">
      @if($stones->onFirstPage())<span></span>@else<a class="ris-button ris-button-outline" href="{{ $stones->previousPageUrl() }}" rel="prev" data-rs-page>Previous</a>@endif
      <p>Page {{ $stones->currentPage() }} of {{ $stones->lastPage() }}</p>
      @if($stones->hasMorePages())<a class="ris-button ris-button-outline" href="{{ $stones->nextPageUrl() }}" rel="next" data-rs-page>Next</a>@else<span></span>@endif
    </nav>
  @endif
@endif
