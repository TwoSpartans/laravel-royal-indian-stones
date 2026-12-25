@php
  $tabs = ['' => 'All'];
  $counts = ['' => $statusCounts->sum()];
  foreach (['paid', 'processing', 'shipped', 'delivered', 'pending_payment', 'payment_failed', 'cancelled'] as $value) {
    $tabs[$value] = \App\Enums\SampleOrderStatus::from($value)->label();
    $counts[$value] = $statusCounts[$value] ?? 0;
  }
  $filtered = $list->search !== '' || $status !== null || $payment !== null;
@endphp
<x-admin.layout title="Sample orders" description="Samples ordered on your website. Orders can be cancelled but not deleted, so you keep a full record.">
  <div class="ap-card">
    <x-admin.filter-tabs label="Order status" route="admin.sample-orders.index" parameter="status" :list="$list" :current="$status?->value" :tabs="$tabs" :counts="$counts" />

    <form class="ap-filters" method="get" action="{{ route('admin.sample-orders.index') }}" role="search" aria-label="Sample orders">
      @if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
      <x-admin.field class="is-wide" label="Reference, customer, email or tracking number" name="q" id="order-search">
        <input class="ap-input" id="order-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.field label="Payment" name="payment" id="order-payment">
        <select class="ap-select" id="order-payment" name="payment">
          <option value="">Any payment</option>
          @foreach(\App\Enums\SamplePaymentStatus::cases() as $item)
            <option value="{{ $item->value }}" @selected($payment === $item)>{{ $item->label() }}</option>
          @endforeach
        </select>
      </x-admin.field>
      <x-admin.list-options :list="$list" :sorts="['-placed' => 'Newest first', 'placed' => 'Oldest first', 'customer' => 'Customer, A to Z', '-customer' => 'Customer, Z to A', '-total' => 'Highest total first', 'total' => 'Lowest total first']" />
      @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.sample-orders.index') }}">Reset filters</a>@endif
    </form>

    <x-admin.list-summary :total="$orders->total()" one="order" many="orders" />

    @if($orders->isEmpty())
      @if($filtered)
        <x-admin.empty icon="search" title="No order matched." text="Try the customer's email or part of the reference, or reset the filters." />
      @else
        <x-admin.empty icon="bag-check" title="No sample orders yet" text="Orders from the sample shop will appear here." />
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Sample orders</caption>
          <thead>
            <tr>
              <th scope="col" class="is-check"><input type="checkbox" data-bulk-all aria-label="Select all orders on this page"></th>
              <x-admin.sort key="placed" :sort="$list->sort" newest-first>Order</x-admin.sort>
              <x-admin.sort key="customer" :sort="$list->sort">Customer</x-admin.sort>
              <th scope="col">Status</th>
              <th scope="col">Payment</th>
              <th scope="col" class="is-number ap-hide-tablet">Samples</th>
              <x-admin.sort key="total" :sort="$list->sort" newest-first class="is-number">Total</x-admin.sort>
              <th scope="col" class="ap-hide-tablet"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($orders as $order)
              <tr>
                <td class="is-check"><input type="checkbox" name="orders[]" value="{{ $order->id }}" form="order-bulk" data-bulk-item aria-label="Select {{ $order->reference }}"></td>
                <td class="is-lead">
                  <a class="ap-item-name" href="{{ route('admin.sample-orders.show', $order) }}">{{ $order->reference }}</a>
                  <span class="ap-item-note"><x-admin.time :at="$order->created_at" clock /></span>
                </td>
                <td class="is-text">
                  <span class="ap-item-subject">{{ $order->customer_name }}</span>
                  <span class="ap-item-note">{{ $order->email }}</span>
                </td>
                <td data-label="Status"><x-admin.order-status :status="$order->status" /></td>
                <td data-label="Payment"><x-admin.payment-status :status="$order->payment_status" /></td>
                <td data-label="Samples" class="is-number ap-hide-tablet">{{ $order->items_count }}</td>
                <td data-label="Total" class="is-number is-date">{{ $order->money($order->total) }}</td>
                <td class="ap-hide-tablet">
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.sample-orders.show', $order) }}" aria-label="Open {{ $order->reference }}" title="Open"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form class="ap-bulk" id="order-bulk" method="post" action="{{ route('admin.sample-orders.bulk', $list->parameters) }}" data-bulk hidden>
        @csrf
        <strong aria-live="polite" data-bulk-count>0 selected</strong>
        <button class="ap-btn" type="submit" name="action" value="processing">Paid orders: start processing</button>
        <button class="ap-btn" type="submit" name="action" value="delivered">Shipped orders: mark delivered</button>
        <button class="ap-btn" type="button" data-bulk-clear>Clear</button>
      </form>

      {{ $orders->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
