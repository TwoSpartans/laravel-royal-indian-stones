@extends('layouts.site')

@push('head')
<link href="{{ asset('assets/css/samples.css') }}?v=10" rel="stylesheet">
@endpush

@section('content')
<main id="main" class="rs rs-browse">
  <div class="container">
    <x-samples.header title="Order stone samples" :step="1">
      <p class="rs-lead">See the colour and feel the finish before you buy. Choose your stones, tell us where to send them, and pay online.</p>
    </x-samples.header>

    <dl class="rs-facts">
      <div><dt>Slabs and tiles</dt><dd>{{ $offer->size() }}. {{ $offer->slabPrice() }}.</dd></div>
      <div><dt>Pebbles, cobbles and chips</dt><dd>Sold by weight. {{ $offer->weightPrice() }}.</dd></div>
      <div><dt>Delivery</dt><dd>{{ $offer->shipping() }}. {{ $offer->dispatch() ? $offer->dispatch().'.' : '' }} {{ $offer->refunds() }}</dd></div>
    </dl>

    @if(session('error'))<x-samples.alert tone="error">{{ session('error') }}</x-samples.alert>@endif
    @if(session('status'))<x-samples.alert tone="success">{{ session('status') }}</x-samples.alert>@endif

    <div class="rs-layout">
      <div class="rs-main">
        <form class="rs-filters" method="get" action="{{ route('samples.index') }}" role="search" aria-label="Find a stone" data-rs-filters>
          <div class="rs-search">
            <label for="rs-q">Search stones</label>
            <div>
              <input id="rs-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="120" placeholder="Name, colour or finish" autocomplete="off" enterkeyhint="search">
              <button type="submit" class="ris-button" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
            </div>
          </div>
          @php $active = count(array_filter([$filters['type'], $filters['colour'], $filters['finish']])); @endphp
          <details class="rs-more-filters" @if($active) open @endif>
            <summary>Filters<span data-rs-filter-count @if(! $active) hidden @endif>{{ $active }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
            <div>
              @foreach(['type' => ['Stone', 'All stones', $types], 'colour' => ['Colour', 'All colours', $colours], 'finish' => ['Finish', 'All finishes', $finishes->mapWithKeys(fn ($finish) => [$finish => ucfirst($finish)])]] as $name => [$label, $all, $options])
                <div class="rs-field">
                  <label for="rs-{{ $name }}">{{ $label }}</label>
                  <select id="rs-{{ $name }}" name="{{ $name }}">
                    <option value="">{{ $all }}</option>
                    @foreach($options as $key => $text)<option value="{{ $key }}" @selected($filters[$name] === (string) $key)>{{ $text }}</option>@endforeach
                  </select>
                </div>
              @endforeach
            </div>
          </details>
        </form>
        <div data-rs-results>@include('samples.partials.results')</div>
      </div>
      <aside class="rs-aside" aria-labelledby="rs-selection-title">
        <h2 id="rs-selection-title" tabindex="-1">Your samples</h2>
        <div data-rs-selection-home>@include('samples.partials.selection')</div>
        <a class="ris-button" href="{{ route('samples.details') }}" data-rs-continue @if($quote['lines'] === [] || $quote['unavailable'] !== []) hidden @endif>Continue to details</a>
      </aside>
    </div>
    <x-samples.help />
  </div>
</main>
<x-samples.bar :hidden="$quote['lines'] === [] && $quote['unavailable'] === []">
  <button type="button" class="rs-bar-info" data-rs-show-selection aria-haspopup="dialog"><strong data-rs-bar-count>{{ $quote['item_count'] === 1 ? '1 sample' : $quote['item_count'].' samples' }}</strong><span>View list</span></button>
  <a class="ris-button" href="{{ route('samples.details') }}" data-rs-continue><span>Continue, <span data-rs-bar-total>{{ \App\Support\SampleOffer::money($quote['total']) }}</span></span></a>
</x-samples.bar>
<dialog class="rs-dialog is-list" id="rs-selection-dialog" tabindex="-1" aria-labelledby="rs-selection-dialog-title">
  <form method="dialog"><button class="rs-icon-button rs-dialog-close" aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button></form>
  <div class="rs-dialog-message">
    <h2 id="rs-selection-dialog-title" tabindex="-1">Your samples</h2>
    <div data-rs-selection-sheet></div>
    <a class="ris-button" href="{{ route('samples.details') }}" data-rs-continue>Continue to details</a>
  </div>
</dialog>
@include('samples.partials.dialog')
@endsection

@push('scripts')
<script src="{{ asset('assets/js/samples.js') }}?v=10" defer></script>
@endpush
