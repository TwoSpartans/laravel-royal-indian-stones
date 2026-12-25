@extends('layouts.site')

@section('content')
<main id="main" class="sample-page">
  <section class="catalogue-intro">
    <div class="container">
      <p class="eyebrow">Confirmation</p>
      <h1>Sample order {{ $order->reference }}</h1>
      <p>
        @if($order->payment_status->value === 'paid')
          Payment has been verified. Keep this reference for tracking.
        @else
          This order is saved and still awaiting verified payment.
        @endif
      </p>
    </div>
  </section>
  <section class="sample-section">
    <div class="container">
      <div class="sample-summary sample-confirm">
        <div class="sample-summary-row"><span>Status</span><strong>{{ $order->status->label() }}</strong></div>
        <div class="sample-summary-row"><span>Payment</span><strong>{{ $order->payment_status->label() }}</strong></div>
        <div class="sample-summary-row sample-total"><span>Total</span><strong>${{ number_format((float) $order->total, 2) }} USD</strong></div>
        @foreach($order->items as $item)
          <div class="sample-review-line">
            @if($item->image_path)
              <img src="{{ asset($item->image_path) }}" alt="" width="64" height="48">
            @endif
            <div>
              <strong>{{ $item->product_name }}</strong>
              <p>{{ $item->finish }}@if($item->kind === 'weight') · {{ $item->weight_kg }} kg @else · Qty {{ $item->quantity }} @endif</p>
            </div>
          </div>
        @endforeach
        @if($order->tracking_number)
          <p>Tracking: {{ $order->tracking_carrier }} {{ $order->tracking_number }}</p>
        @endif
        <a class="ris-button sample-summary-cta" href="{{ route('samples.track') }}">Track sample order</a>
      </div>
    </div>
  </section>
</main>
@endsection
