@extends('layouts.site')

@push('head')
<link href="{{ asset('assets/css/samples.css') }}?v=10" rel="stylesheet">
@endpush

@section('content')
@php
  $sameBilling = filter_var($details['billing_same_as_shipping'] ?? true, FILTER_VALIDATE_BOOL);
@endphp
<main id="main" class="rs">
  <div class="container">
    <x-samples.header title="Review your order" :step="3" />
    @if($errors->any())<x-samples.alert tone="error">{{ $errors->first() }}</x-samples.alert>@endif
    @if($openOrder)<x-samples.alert tone="info">You are updating order {{ $openOrder }}. It keeps the same reference.</x-samples.alert>@endif
    <div class="rs-layout">
      <div class="rs-main">
        <section class="rs-card-section" aria-labelledby="rs-review-samples">
          <div class="rs-section-head"><h2 id="rs-review-samples">Samples</h2><a class="rs-text-button" href="{{ route('samples.index') }}">Edit<span class="visually-hidden"> samples</span></a></div>
          <ul class="rs-lines">@foreach($quote['lines'] as $line)<x-samples.line :line="$line" />@endforeach</ul>
        </section>
        <section class="rs-card-section" aria-labelledby="rs-review-contact">
          <div class="rs-section-head"><h2 id="rs-review-contact">Contact</h2><a class="rs-text-button" href="{{ route('samples.details') }}#customer_name">Edit<span class="visually-hidden"> contact</span></a></div>
          <x-samples.address :lines="[$details['customer_name'], $details['company_name'] ?? null, $details['email'], $details['phone_country_code'].' '.$details['phone']]" />
        </section>
        <section class="rs-card-section" aria-labelledby="rs-review-delivery">
          <div class="rs-section-head"><h2 id="rs-review-delivery">Delivery address</h2><a class="rs-text-button" href="{{ route('samples.details') }}#country">Edit<span class="visually-hidden"> delivery address</span></a></div>
          <x-samples.address :lines="[$details['shipping_address_line_1'], $details['shipping_address_line_2'] ?? null, trim($details['city'].' '.($details['postal_code'] ?? '')), $details['state'] ?? null, $countryNames[$details['country']] ?? $details['country']]" />
          @if(filled($details['instructions'] ?? null))<p class="rs-note"><strong>Your note:</strong> {{ $details['instructions'] }}</p>@endif
        </section>
        <section class="rs-card-section" aria-labelledby="rs-review-billing">
          <div class="rs-section-head"><h2 id="rs-review-billing">Billing address</h2><a class="rs-text-button" href="{{ route('samples.details') }}#rs-same-billing">Edit<span class="visually-hidden"> billing address</span></a></div>
          @if($sameBilling)
            <p>Same as the delivery address</p>
          @else
            <x-samples.address :lines="[$details['billing_name'], $details['billing_address_line_1'], $details['billing_address_line_2'] ?? null, trim($details['billing_city'].' '.($details['billing_postal_code'] ?? '')), $details['billing_state'] ?? null, $countryNames[$details['billing_country']] ?? $details['billing_country']]" />
          @endif
        </section>
      </div>
      <aside class="rs-aside" aria-labelledby="rs-summary-title">
        <h2 id="rs-summary-title">Charges</h2>
        <x-samples.summary :quote="$quote" />
        <x-samples.terms :offer="$offer" />
        <form id="rs-place" class="is-desktop" method="post" action="{{ route('samples.place') }}" data-rs-once>
          @csrf
          <button type="submit" class="ris-button" data-busy="Saving your order">Place order and pay</button>
        </form>
        <p class="rs-muted">You pay in US dollars through Razorpay.</p>
      </aside>
    </div>
    <x-samples.help />
  </div>
</main>
<x-samples.bar>
  <p class="rs-bar-info"><strong>{{ \App\Support\SampleOffer::money($quote['total']) }} {{ $quote['currency'] }}</strong><span>Total</span></p>
  <button type="submit" class="ris-button" form="rs-place" data-busy="Saving">Place order and pay</button>
</x-samples.bar>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/samples.js') }}?v=10" defer></script>
@endpush
