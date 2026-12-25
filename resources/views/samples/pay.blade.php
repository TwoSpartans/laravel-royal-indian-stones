@extends('layouts.site')

@push('head')
<link href="{{ asset('assets/css/samples.css') }}?v=10" rel="stylesheet">
@endpush

@section('content')
<main id="main" class="rs">
  <div class="container">
    <x-samples.header :title="$order->acceptsPayment() ? 'Pay for your samples' : 'This order is closed'" :step="3">
      <p class="rs-lead">Order {{ $order->reference }}@if($order->acceptsPayment()) is saved. We start preparing it once your payment is confirmed.@endif</p>
    </x-samples.header>
    <div class="rs-layout">
      <div class="rs-main">
        <section class="rs-card-section rs-pay" aria-labelledby="rs-pay-title">
          <h2 id="rs-pay-title">{{ \App\Support\SampleOffer::money($order->total) }} {{ $order->currency }}</h2>
          @if($problem)
            <x-samples.alert tone="error">{{ $problem }}</x-samples.alert>
            <p>Email <a href="mailto:info@royalindianstones.com?subject={{ rawurlencode('Sample order '.$order->reference) }}">info@royalindianstones.com</a> or call <a href="tel:{{ \App\Models\CompanySetting::current()->phoneNumber() }}">{{ \App\Models\CompanySetting::current()->phone }}</a>.</p>
          @else
            <x-samples.alert tone="error" data-rs-pay-error hidden><span data-rs-message></span></x-samples.alert>
            <p role="status" data-rs-pay-status>The payment window opens over this page. You pay securely through Razorpay.</p>
            <button type="button" class="ris-button is-desktop" data-rs-pay='@json($payment)' @if(session('open_payment')) data-rs-pay-now @endif data-busy="Opening payment">Pay {{ \App\Support\SampleOffer::money($order->total) }}</button>
            <noscript><x-samples.alert tone="error">Payment needs JavaScript. Turn it on in your browser, or contact us to pay another way.</x-samples.alert></noscript>
          @endif
          @if($editable)<p><a class="rs-text-button" href="{{ route('samples.review') }}">Change samples or address</a></p>@endif
        </section>
        <section class="rs-card-section" aria-labelledby="rs-pay-samples">
          <h2 id="rs-pay-samples">Samples</h2>
          <ul class="rs-lines">@foreach($order->pricing_snapshot['lines'] ?? [] as $line)<x-samples.line :line="$line" />@endforeach</ul>
        </section>
      </div>
      <aside class="rs-aside" aria-labelledby="rs-summary-title">
        <h2 id="rs-summary-title">Charges</h2>
        <x-samples.summary :quote="[...$order->pricing_snapshot, 'total' => $order->total, 'currency' => $order->currency]" />
        <x-samples.terms :offer="$offer" />
      </aside>
    </div>
    <x-samples.help />
  </div>
</main>
@if(! $problem)
  <x-samples.bar>
    <p class="rs-bar-info"><strong>{{ \App\Support\SampleOffer::money($order->total) }} {{ $order->currency }}</strong><span>Total</span></p>
    <button type="button" class="ris-button" data-rs-pay-proxy data-busy="Opening">Pay now</button>
  </x-samples.bar>
@endif
@endsection

@push('scripts')
@if(! $problem)<script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>@endif
<script src="{{ asset('assets/js/samples.js') }}?v=10" defer></script>
@endpush
