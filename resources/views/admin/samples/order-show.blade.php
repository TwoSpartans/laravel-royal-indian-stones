@extends('admin.layout')
@section('pageTitle', $order->reference)
@section('content')
<div class="card card-body mb-3">
  <p><strong>{{ $order->customer_name }}</strong> · {{ $order->company_name }} · {{ $order->email }} · {{ $order->phone_country_code }} {{ $order->phone }}</p>
  <p>{{ $order->shipping_address_line_1 }}, {{ $order->city }}, {{ $order->state }} {{ $order->postal_code }}, {{ $order->country }}</p>
  <p>Total ${{ number_format((float) $order->total, 2) }} USD · {{ $order->payment_status->label() }}</p>
  @foreach($order->items as $item)
    <p>{{ $item->product_name }} · {{ $item->finish }} @if($item->kind === 'weight') · {{ $item->weight_kg }} kg @else · Qty {{ $item->quantity }} @endif</p>
  @endforeach
</div>
<form method="post" action="{{ route('admin.sample-orders.update', $order) }}" class="card card-body">
  @csrf
  @method('PUT')
  <div class="row g-3">
    <div class="col-md-4">
      <label class="form-label">Order status</label>
      <select class="form-select" name="status">
        @foreach(\App\Enums\SampleOrderStatus::cases() as $status)
          <option value="{{ $status->value }}" @selected($order->status === $status)>{{ $status->label() }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Payment status</label>
      <select class="form-select" name="payment_status">
        @foreach(\App\Enums\SamplePaymentStatus::cases() as $status)
          @if($status->value !== 'paid' || $order->payment_status->value === 'paid')
            <option value="{{ $status->value }}" @selected($order->payment_status === $status)>{{ $status->label() }}</option>
          @endif
        @endforeach
      </select>
    </div>
    <div class="col-md-4"><label class="form-label">Carrier</label><input class="form-control" name="tracking_carrier" value="{{ $order->tracking_carrier }}"></div>
    <div class="col-md-4"><label class="form-label">Tracking number</label><input class="form-control" name="tracking_number" value="{{ $order->tracking_number }}"></div>
    <div class="col-md-8"><label class="form-label">Tracking URL</label><input class="form-control" name="tracking_url" value="{{ $order->tracking_url }}"></div>
  </div>
  <button class="btn btn-dark mt-3" type="submit">Update order</button>
</form>
@if($order->events->isNotEmpty())
  <div class="card card-body mt-3">
    <h2 class="h5">Order history</h2>
    @foreach($order->events as $event)
      <p class="mb-2"><strong>{{ $event->created_at?->timezone('Asia/Kolkata')->format('d-m-Y H:i') }}</strong> · {{ $event->status }}@if($event->note) — {{ $event->note }}@endif</p>
    @endforeach
  </div>
@endif
@if($order->paymentAttempts->isNotEmpty())
  <div class="card card-body mt-3">
    <h2 class="h5">Payment attempts</h2>
    @foreach($order->paymentAttempts as $attempt)
      <p class="mb-2">{{ $attempt->status }} · ${{ number_format((float) $attempt->amount, 2) }} {{ $attempt->currency }}@if($attempt->razorpay_payment_id) · {{ $attempt->razorpay_payment_id }}@endif</p>
    @endforeach
  </div>
@endif
@endsection
