<x-admin.layout :title="$order->reference" :breadcrumbs="['Sample orders' => route('admin.sample-orders.index')]">
  <x-slot:actions>
    <x-admin.order-status :status="$order->status" />
    <x-admin.payment-status :status="$order->payment_status" prefix="Payment: " />
  </x-slot:actions>

  <div class="ap-columns">
    <div class="ap-stack">
      <section class="ap-card" aria-labelledby="items-title">
        <div class="ap-card-head"><h2 id="items-title">Samples to send</h2></div>
        <ul class="ap-lines">
          @foreach($order->items as $item)
            <li>
              <div class="ap-item">
                <span class="ap-item-photo">
                  @if($item->image_path)
                    <x-picture :src="$item->image_path" alt="" sizes="52px" loading="lazy" />
                  @else
                    <i class="bi bi-image" aria-hidden="true"></i>
                  @endif
                </span>
                <span>
                  @if($item->product)
                    <a class="ap-item-name" href="{{ route('admin.products.edit', $item->product) }}">{{ $item->product_name }}</a>
                  @else
                    <span class="ap-item-name">{{ $item->product_name }}</span>
                  @endif
                  <span class="ap-item-note">{{ collect([$item->category_name, $item->finish, $item->size_grade_name, $item->sample_dimensions])->filter()->implode(', ') }}</span>
                </span>
              </div>
              <strong class="ap-lines-amount">{{ $item->kind === 'weight' ? (float) $item->weight_kg.' kg' : 'Qty '.$item->quantity }}</strong>
            </li>
          @endforeach
        </ul>
        <dl class="ap-totals">
          <div><dt>Samples</dt><dd>{{ $order->money($order->subtotal) }}</dd></div>
          <div><dt>Shipping</dt><dd>{{ (float) $order->shipping_amount > 0 ? $order->money($order->shipping_amount) : 'Free' }}</dd></div>
          <div class="is-total"><dt>Total</dt><dd>{{ $order->money($order->total) }}</dd></div>
        </dl>
        @if($order->instructions)
          <div class="ap-card-body ap-files"><h3>Customer instructions</h3><p class="ap-prose">{{ $order->instructions }}</p></div>
        @endif
      </section>

      <section class="ap-card" aria-labelledby="history-title">
        <div class="ap-card-head"><h2 id="history-title">Order history</h2></div>
        @if($order->events->isEmpty())
          <p class="ap-card-body ap-help">Nothing has been recorded yet.</p>
        @else
          <ol class="ap-thread">
            @foreach($order->events as $event)
              <li>
                <p class="ap-thread-meta"><strong>{{ \App\Enums\SampleOrderStatus::tryFrom($event->status)?->label() ?? $event->status }}</strong> <x-admin.time :at="$event->created_at" clock /> @if($event->user)<span>{{ $event->user->name }}</span>@endif</p>
                @if($event->note)<p class="ap-prose">{{ $event->note }}</p>@endif
              </li>
            @endforeach
          </ol>
        @endif
      </section>

      @if($order->paymentAttempts->isNotEmpty())
        <section class="ap-card" aria-labelledby="payments-title">
          <div class="ap-card-head"><h2 id="payments-title">Payment attempts</h2></div>
          <ol class="ap-thread">
            @foreach($order->paymentAttempts as $attempt)
              <li>
                <p class="ap-thread-meta"><strong>{{ ucfirst($attempt->status) }}</strong> <x-admin.time :at="$attempt->created_at" clock /> <span>{{ $attempt->currency }} {{ number_format((float) $attempt->amount, 2) }}</span></p>
                @if($attempt->razorpay_payment_id ?? $attempt->razorpay_order_id)<p class="ap-help">Razorpay {{ $attempt->razorpay_payment_id ?? $attempt->razorpay_order_id }}</p>@endif
              </li>
            @endforeach
          </ol>
        </section>
      @endif
    </div>

    <div class="ap-stack">
      <section class="ap-card" aria-labelledby="update-title">
        <div class="ap-card-head"><h2 id="update-title">Update order</h2></div>
        <form class="ap-card-body ap-form" method="post" action="{{ route('admin.sample-orders.update', $order) }}" data-unsaved>
          @csrf
          @method('PUT')
          <x-admin.field label="Order status" name="status" id="status" help="The customer sees this on the order tracking page. Choosing Shipped also emails the customer once, so add the tracking details first.">
            <select class="ap-select" id="status" name="status" aria-describedby="status-help @error('status') status-error @enderror" @error('status') aria-invalid="true" @enderror>
              @foreach($order->statusChoices() as $choice)
                <option value="{{ $choice->value }}" @selected(old('status', $order->status->value) === $choice->value)>{{ $choice->label() }}</option>
              @endforeach
            </select>
          </x-admin.field>
          <x-admin.field label="Payment status" name="payment_status" id="payment_status" :help="$order->payment_status === \App\Enums\SamplePaymentStatus::Paid ? 'Choosing Refunded only records it. Send the money back in Razorpay first.' : 'Razorpay marks an order paid by itself.'">
            <select class="ap-select" id="payment_status" name="payment_status" aria-describedby="payment_status-help @error('payment_status') payment_status-error @enderror" @error('payment_status') aria-invalid="true" @enderror>
              @foreach($order->paymentStatusChoices() as $choice)
                <option value="{{ $choice->value }}" @selected(old('payment_status', $order->payment_status->value) === $choice->value)>{{ $choice->label() }}</option>
              @endforeach
            </select>
          </x-admin.field>
          @foreach(['tracking_carrier' => ['Carrier', 'text', 120], 'tracking_number' => ['Tracking number', 'text', 120], 'tracking_url' => ['Tracking link', 'url', 255]] as $field => [$label, $type, $limit])
            <x-admin.field :label="$label" :name="$field" :id="$field">
              <input class="ap-input" id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $limit }}" value="{{ old($field, $order->{$field}) }}" autocomplete="off" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
            </x-admin.field>
          @endforeach
          <div><button class="ap-btn ap-btn-primary" type="submit">Save order</button></div>
        </form>
      </section>

      <section class="ap-card" aria-labelledby="customer-title">
        <div class="ap-card-head"><h2 id="customer-title">Customer</h2></div>
        <dl class="ap-facts">
          <x-admin.fact label="Name">{{ $order->customer_name }}</x-admin.fact>
          <x-admin.fact label="Company">{{ $order->company_name }}</x-admin.fact>
          <x-admin.fact label="Email"><a href="mailto:{{ rawurlencode($order->email) }}">{{ $order->email }}</a></x-admin.fact>
          <x-admin.fact label="Phone"><a href="tel:{{ preg_replace('/[^+\d]/', '', $order->phone_country_code.$order->phone) }}">{{ $order->phone_country_code }} {{ $order->phone }}</a></x-admin.fact>
          <x-admin.fact label="Placed"><x-admin.time :at="$order->created_at" clock /></x-admin.fact>
          <x-admin.fact label="Paid"><x-admin.time :at="$order->paid_at" clock /></x-admin.fact>
          <x-admin.fact label="Shipped"><x-admin.time :at="$order->shipped_at" clock /></x-admin.fact>
        </dl>
      </section>

      <section class="ap-card" aria-labelledby="address-title">
        <div class="ap-card-head"><h2 id="address-title">Addresses</h2></div>
        <dl class="ap-facts">
          <x-admin.fact label="Deliver to">
            <x-admin.address :lines="[$order->customer_name, $order->company_name, $order->shipping_address_line_1, $order->shipping_address_line_2, trim($order->city.' '.$order->postal_code), $order->state, $countries[$order->country] ?? $order->country]" />
          </x-admin.fact>
          <x-admin.fact label="Bill to">
            @if($order->billing_same_as_shipping)
              Same as delivery
            @else
              <x-admin.address :lines="[$order->billing_name, $order->billing_address_line_1, $order->billing_address_line_2, trim($order->billing_city.' '.$order->billing_postal_code), $order->billing_state, $countries[$order->billing_country] ?? $order->billing_country]" />
            @endif
          </x-admin.fact>
        </dl>
      </section>
    </div>
  </div>
</x-admin.layout>
