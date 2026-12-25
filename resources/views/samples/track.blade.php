@extends('layouts.site')

@push('head')
<link href="{{ asset('assets/css/samples.css') }}?v=10" rel="stylesheet">
@endpush

@section('content')
@php
  use App\Enums\SampleOrderStatus;
  $stages = [SampleOrderStatus::Paid->value => 'Paid', SampleOrderStatus::Processing->value => 'Preparing', SampleOrderStatus::Shipped->value => 'Shipped', SampleOrderStatus::Delivered->value => 'Delivered'];
  $reached = $order ? array_search($order->status->value, array_keys($stages), true) : false;
@endphp
<main id="main" class="rs">
  <div class="container">
    <x-samples.header title="Track a sample order">
      <p class="rs-lead">Enter the order reference from your email and the email address you used.</p>
    </x-samples.header>
    <div class="rs-layout">
      <div class="rs-main">
        @if($order)
          <section class="rs-card-section" aria-labelledby="rs-track-title">
            <h2 id="rs-track-title">{{ $order->reference }}</h2>
            @if($reached !== false)
              <ol class="rs-stages">
                @foreach(array_values($stages) as $index => $label)
                  <li @class(['is-done' => $index <= $reached]) @if($index === $reached) aria-current="step" @endif><span aria-hidden="true"><i class="bi bi-check-lg"></i></span>{{ $label }}<span class="visually-hidden">{{ $index < $reached ? ' (done)' : ($index === $reached ? ' (current)' : ' (not yet)') }}</span></li>
                @endforeach
              </ol>
              @if($order->tracking_number)
                <p><strong>Tracking:</strong> {{ trim($order->tracking_carrier.' '.$order->tracking_number) }}</p>
                @if($order->tracking_url)<a class="ris-button" href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer">Follow the parcel<span class="visually-hidden"> in a new tab</span></a>@endif
              @endif
            @elseif($order->acceptsPayment())
              <x-samples.alert tone="info" title="This order is not paid yet">We start preparing it once your payment is confirmed.</x-samples.alert>
              <a class="ris-button" href="{{ route('samples.pay', $order) }}">Go to payment</a>
            @else
              <x-samples.alert tone="info" title="This order is closed">Contact us with your reference if you still need these samples.</x-samples.alert>
            @endif
          </section>
          <section class="rs-card-section" aria-labelledby="rs-track-samples">
            <h2 id="rs-track-samples">Samples</h2>
            <ul class="rs-lines">@foreach($order->pricing_snapshot['lines'] ?? [] as $line)<x-samples.line :line="$line" />@endforeach</ul>
          </section>
        @endif
        <form class="rs-card-section rs-form" method="post" action="{{ route('samples.track.show') }}" novalidate data-rs-check aria-labelledby="rs-find-title">
          @csrf
          <h2 id="rs-find-title">{{ $order ? 'Find another order' : 'Find your order' }}</h2>
          <div class="rs-grid">
            <x-samples.field name="reference" label="Order reference" :value="old('reference', $order ? '' : $reference)" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="RIS-SMP-2026-00001" />
            <x-samples.field name="email" label="Email" type="email" inputmode="email" :value="old('email')" maxlength="190" autocomplete="email" autocapitalize="off" spellcheck="false" />
          </div>
          <div class="rs-actions"><button type="submit" class="ris-button">Find order</button></div>
        </form>
      </div>
      <aside class="rs-aside" aria-labelledby="rs-help-title">
        @if($order)
          <h2 id="rs-help-title">Charges</h2>
          <x-samples.summary :quote="[...$order->pricing_snapshot, 'total' => $order->total, 'currency' => $order->currency]" />
        @else
          <h2 id="rs-help-title">Need help?</h2>
        @endif
        <p>Email <a href="mailto:info@royalindianstones.com">info@royalindianstones.com</a> or call <a href="tel:{{ \App\Models\CompanySetting::current()->phoneNumber() }}">{{ \App\Models\CompanySetting::current()->phone }}</a>, and give your order reference.</p>
      </aside>
    </div>
  </div>
</main>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/samples.js') }}?v=10" defer></script>
@endpush
