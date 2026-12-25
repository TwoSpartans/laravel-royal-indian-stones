@extends('layouts.site')

@push('head')
<link href="{{ asset('assets/css/samples.css') }}?v=10" rel="stylesheet">
@endpush

@section('content')
@php
  $paid = $order->payment_status === \App\Enums\SamplePaymentStatus::Paid && $order->status !== \App\Enums\SampleOrderStatus::Cancelled;
  $payable = $order->acceptsPayment();
@endphp
<main id="main" class="rs">
  <div class="container">
    <x-samples.header :title="$paid ? 'Thank you. Your samples are ordered' : ($payable ? 'Your order is not paid yet' : 'This order is closed')" :step="$paid ? 4 : 3">
      <p class="rs-lead">{{ $paid ? 'Your payment is confirmed. We have your order and will email '.$order->email.'.' : ($payable ? 'Your samples are saved. We start preparing them once your payment is confirmed.' : 'Contact us with your reference if you still need these samples.') }}</p>
    </x-samples.header>
    <div class="rs-layout">
      <div class="rs-main">
        <section class="rs-card-section rs-reference" aria-labelledby="rs-reference-title">
          <div><h2 id="rs-reference-title">Order reference</h2><p data-rs-reference>{{ $order->reference }}</p></div>
          <button type="button" class="ris-button ris-button-outline" data-rs-copy="{{ $order->reference }}">Copy reference</button>
          <p class="visually-hidden" role="status" data-rs-copy-status></p>
        </section>
        @if($paid)
          <section class="rs-card-section" aria-labelledby="rs-next">
            <h2 id="rs-next">What happens next</h2>
            <ol class="rs-next">
              <li><strong>We prepare your samples.</strong> {{ $offer->dispatch() ? $offer->dispatch().'.' : '' }}</li>
              <li><strong>We email you when they ship,</strong> with tracking details when the carrier provides them.</li>
              <li><strong>You compare the stone in your own light.</strong> When you are ready to buy, reply to our email or <a href="{{ route('contact') }}">ask for a quote</a>.</li>
            </ol>
          </section>
        @endif
        <section class="rs-card-section" aria-labelledby="rs-done-samples">
          <h2 id="rs-done-samples">Samples</h2>
          <ul class="rs-lines">@foreach($order->pricing_snapshot['lines'] ?? [] as $line)<x-samples.line :line="$line" />@endforeach</ul>
        </section>
        <section class="rs-card-section" aria-labelledby="rs-done-address">
          <h2 id="rs-done-address">Delivery address</h2>
          <x-samples.address :lines="$order->deliveryLines()" />
        </section>
      </div>
      <aside class="rs-aside" aria-labelledby="rs-summary-title">
        <h2 id="rs-summary-title">{{ $paid ? 'Paid' : 'Charges' }}</h2>
        <x-samples.summary :quote="[...$order->pricing_snapshot, 'total' => $order->total, 'currency' => $order->currency]" />
        <x-samples.terms :offer="$offer" />
        @if($payable)
          <a class="ris-button" href="{{ route('samples.pay', $order) }}">Go to payment</a>
        @else
          <a class="ris-button" href="{{ route('samples.track', ['reference' => $order->reference]) }}">Track this order</a>
        @endif
        <a class="ris-button ris-button-outline" href="{{ route('samples.index') }}">Order more samples</a>
      </aside>
    </div>
    <x-samples.help />
  </div>
</main>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/samples.js') }}?v=10" defer></script>
@endpush
