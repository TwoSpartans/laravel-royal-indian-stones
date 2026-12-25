@extends('layouts.site')

@section('content')
<main id="main" class="sample-page">
  <section class="catalogue-intro">
    <div class="container">
      <p class="eyebrow">Tracking</p>
      <h1>Track a sample order</h1>
      <p>Enter the order reference and the email used at checkout.</p>
    </div>
  </section>
  <section class="sample-section">
    <div class="container sample-track-layout">
      <form method="post" action="{{ route('samples.track.show') }}" class="quote-form">
        @csrf
        @if($errors->any())
          <p class="form-status is-error">{{ $errors->first() }}</p>
        @endif
        <div class="form-grid">
          <div><label for="reference">Order reference *</label><input id="reference" name="reference" value="{{ old('reference') }}" required maxlength="40"></div>
          <div><label for="email">Email *</label><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190"></div>
        </div>
        <button type="submit" class="ris-button">Find order</button>
      </form>
      @if($order)
        <div class="sample-summary">
          <h2>{{ $order->reference }}</h2>
          <div class="sample-summary-row"><span>Status</span><strong>{{ $order->status->label() }}</strong></div>
          <div class="sample-summary-row"><span>Payment</span><strong>{{ $order->payment_status->label() }}</strong></div>
          @if($order->tracking_number)
            <p>Tracking: {{ $order->tracking_carrier }} {{ $order->tracking_number }} @if($order->tracking_url)<a href="{{ $order->tracking_url }}">Open tracking</a>@endif</p>
          @endif
        </div>
      @endif
    </div>
  </section>
</main>
@endsection
