@extends('layouts.site')

@section('content')
<main id="main" class="sample-page">
  <section class="catalogue-intro">
    <div class="container">
      <p class="eyebrow">Checkout</p>
      <h1>Sample order details</h1>
      <p>Enter shipping details for this sample order. Payment is collected in USD after review.</p>
    </div>
  </section>
  <section class="sample-section">
    <div class="container sample-checkout-layout">
      <form method="post" action="{{ route('samples.checkout.store') }}" class="quote-form sample-checkout-form" novalidate>
        @csrf
        <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
        <h2>Customer and shipping</h2>
        @if($errors->any())
          <div class="form-status is-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <fieldset class="sample-fieldset">
          <legend>Contact</legend>
          <div class="form-grid">
            <div>
              <label for="customer_name">Customer name *</label>
              <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="150" autocomplete="name" @error('customer_name') aria-invalid="true" @enderror>
              @error('customer_name')<p class="sample-field-error">{{ $message }}</p>@enderror
            </div>
            <div>
              <label for="company_name">Company name</label>
              <input id="company_name" name="company_name" value="{{ old('company_name') }}" maxlength="150" autocomplete="organization">
            </div>
            <div>
              <label for="email">Business email *</label>
              <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" @error('email') aria-invalid="true" @enderror>
              @error('email')<p class="sample-field-error">{{ $message }}</p>@enderror
            </div>
            <div class="sample-phone">
              <label for="phone">Phone *</label>
              <div>
                <input id="phone_country_code" name="phone_country_code" value="{{ old('phone_country_code', '+1') }}" required maxlength="8" aria-label="Country code" autocomplete="tel-country-code">
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel">
              </div>
              @error('phone')<p class="sample-field-error">{{ $message }}</p>@enderror
            </div>
          </div>
        </fieldset>
        <fieldset class="sample-fieldset">
          <legend>Shipping address</legend>
          <div class="form-grid">
            <div class="full-width">
              <label for="country">Country *</label>
              <select id="country" name="country" required>
                <option value="">Select a country</option>
                @foreach($countries as $country)
                  <option value="{{ $country->iso2 }}" @selected(old('country') === $country->iso2)>{{ $country->name }}</option>
                @endforeach
              </select>
              @error('country')<p class="sample-field-error">{{ $message }}</p>@enderror
            </div>
            <div class="full-width"><label for="shipping_address_line_1">Address line 1 *</label><input id="shipping_address_line_1" name="shipping_address_line_1" value="{{ old('shipping_address_line_1') }}" required maxlength="180" autocomplete="address-line1"></div>
            <div class="full-width"><label for="shipping_address_line_2">Address line 2</label><input id="shipping_address_line_2" name="shipping_address_line_2" value="{{ old('shipping_address_line_2') }}" maxlength="180" autocomplete="address-line2"></div>
            <div><label for="city">City *</label><input id="city" name="city" value="{{ old('city') }}" required maxlength="100" autocomplete="address-level2"></div>
            <div><label for="state">State / region</label><input id="state" name="state" value="{{ old('state') }}" maxlength="100" autocomplete="address-level1"></div>
            <div><label for="postal_code">Postal code *</label><input id="postal_code" name="postal_code" value="{{ old('postal_code') }}" required maxlength="20" autocomplete="postal-code"></div>
          </div>
        </fieldset>
        <input type="hidden" name="billing_same_as_shipping" value="0">
        <label class="sample-check"><input type="checkbox" name="billing_same_as_shipping" value="1" @checked(old('billing_same_as_shipping', true))> Billing address is the same as shipping</label>
        <fieldset class="sample-fieldset" data-billing-fields>
          <legend>Billing address</legend>
          <div class="form-grid">
            <div><label for="billing_name">Billing name</label><input id="billing_name" name="billing_name" value="{{ old('billing_name') }}" maxlength="150"></div>
            <div>
              <label for="billing_country">Billing country</label>
              <select id="billing_country" name="billing_country">
                <option value="">Select a country</option>
                @foreach($countries as $country)
                  <option value="{{ $country->iso2 }}" @selected(old('billing_country') === $country->iso2)>{{ $country->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="full-width"><label for="billing_address_line_1">Billing address</label><input id="billing_address_line_1" name="billing_address_line_1" value="{{ old('billing_address_line_1') }}" maxlength="180"></div>
            <div><label for="billing_city">Billing city</label><input id="billing_city" name="billing_city" value="{{ old('billing_city') }}" maxlength="100"></div>
            <div><label for="billing_state">Billing state</label><input id="billing_state" name="billing_state" value="{{ old('billing_state') }}" maxlength="100"></div>
            <div><label for="billing_postal_code">Billing postal code</label><input id="billing_postal_code" name="billing_postal_code" value="{{ old('billing_postal_code') }}" maxlength="20"></div>
          </div>
        </fieldset>
        <div class="sample-field"><label for="instructions">Additional instructions</label><textarea id="instructions" name="instructions" rows="3" maxlength="2000">{{ old('instructions') }}</textarea></div>
        <div class="form-trap" aria-hidden="true"><label for="checkout_website">Leave this empty</label><input id="checkout_website" name="website" tabindex="-1" autocomplete="off"></div>
        @unless($paymentsConfigured)
          <p class="sample-note">Payment will be available after Razorpay test keys are added. Saving this order will not charge a card.</p>
        @endunless
        <button type="submit" class="ris-button sample-checkout-submit">Continue to payment</button>
      </form>
      <aside class="sample-summary">
        <h2>Order review</h2>
        @foreach($quote['lines'] as $line)
          <div class="sample-review-line">
            @if($line['image'])
              <img src="{{ asset($line['image']) }}" alt="" width="64" height="48">
            @endif
            <div>
              <strong>{{ $line['name'] }}</strong>
              <p>{{ $line['finish'] }}@if($line['kind']==='weight') · {{ $line['weight_kg'] }} kg @else · Qty {{ $line['quantity'] }} @endif</p>
            </div>
          </div>
        @endforeach
        @foreach($quote['groups'] as $group)
          <div class="sample-summary-row"><span>{{ $group['label'] }}</span><strong>${{ number_format($group['amount'], 2) }}</strong></div>
        @endforeach
        <div class="sample-summary-row"><span>International shipping</span><strong>{{ ($quote['shipping_is_free'] ?? true) ? 'Free' : '$'.number_format((float) ($quote['shipping'] ?? 0), 2) }}</strong></div>
        <div class="sample-summary-row sample-total"><span>Total payable</span><strong>${{ number_format($quote['total'], 2) }} USD</strong></div>
      </aside>
    </div>
  </section>
</main>
@endsection
