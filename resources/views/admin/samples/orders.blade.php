@extends('admin.layout')
@section('pageTitle', 'Sample orders')
@section('content')
<form method="get" class="mb-3">
  <select class="form-select" name="status" onchange="this.form.submit()">
    <option value="">All statuses</option>
    @foreach(\App\Enums\SampleOrderStatus::cases() as $item)
      <option value="{{ $item->value }}" @selected($status === $item->value)>{{ $item->label() }}</option>
    @endforeach
  </select>
</form>
<div class="admin-table-wrap">
<table class="table admin-table">
  <thead><tr><th>Reference</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th></tr></thead>
  <tbody>
  @forelse($orders as $order)
    <tr>
      <td><a href="{{ route('admin.sample-orders.show', $order) }}">{{ $order->reference }}</a></td>
      <td>{{ $order->customer_name }}<br>{{ $order->email }}</td>
      <td>${{ number_format((float) $order->total, 2) }}</td>
      <td>{{ $order->status->label() }}</td>
      <td>{{ $order->payment_status->label() }}</td>
    </tr>
  @empty
    <tr><td colspan="5">No sample orders yet.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
{{ $orders->links() }}
@endsection
