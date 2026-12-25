@extends('layouts.site')

@section('content')
<main id="main" class="sample-page">
  <section class="catalogue-intro">
    <div class="container">
      <p class="eyebrow">Payment</p>
      <h1>Pay for sample order {{ $order->reference }}</h1>
      <p>Complete payment in USD. The order is confirmed only after Razorpay verifies the payment.</p>
    </div>
  </section>
  <section class="sample-section">
    <div class="container sample-checkout-layout">
      <div class="quote-form">
        <h2>Payment</h2>
        @if($paymentError)
          <p class="form-status is-error">{{ $paymentError }}</p>
        @elseif(!$paymentsConfigured)
          <p class="sample-note">Payment is unavailable because Razorpay test keys are not configured. No charge has been made.</p>
        @else
          <p class="sample-pay-amount">Amount due <strong>${{ number_format((float) $order->total, 2) }} USD</strong></p>
          <button type="button" class="ris-button sample-summary-cta" id="razorpay_pay" data-payment='@json($payment)'>Pay with Razorpay</button>
          <p class="form-status" id="payment_status" role="status" aria-live="polite"></p>
        @endif
        <a class="sample-secondary-link" href="{{ route('samples.track') }}">Track this order later</a>
      </div>
      <aside class="sample-summary">
        <h2>Order {{ $order->reference }}</h2>
        @foreach($order->items as $item)
          <div class="sample-review-line">
            @if($item->image_path)
              <img src="{{ asset($item->image_path) }}" alt="" width="64" height="48">
            @endif
            <div>
              <strong>{{ $item->product_name }}</strong>
              <p>{{ $item->finish }}</p>
            </div>
          </div>
        @endforeach
        <div class="sample-summary-row sample-total"><span>Total payable</span><strong>${{ number_format((float) $order->total, 2) }} USD</strong></div>
      </aside>
    </div>
  </section>
</main>
@endsection

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
@endpush
