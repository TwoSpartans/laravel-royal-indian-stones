@extends('layouts.site')

@push('head')
<link href="{{ asset('assets/css/samples.css') }}?v=10" rel="stylesheet">
@endpush

@section('content')
@php
  $value = fn (string $name, mixed $default = '') => old($name, $details[$name] ?? $default);
  $country = (string) $value('country');
  $billingCountry = (string) $value('billing_country');
  $sameBilling = filter_var($value('billing_same_as_shipping', true), FILTER_VALIDATE_BOOL);
  $countryNames = $countries->pluck('name', 'iso2');
  $noPostcode = \App\Support\SampleDefaults::NO_POSTAL_CODE;
  $stateNeeded = \App\Support\SampleDefaults::STATE_REQUIRED;
@endphp
<main id="main" class="rs">
  <div class="container">
    <x-samples.header title="Where should we send them?" :step="2" />
    <div class="rs-layout">
      <form id="rs-details" class="rs-main rs-form" method="post" action="{{ route('samples.details.save') }}" novalidate data-rs-details data-no-postcode="{{ implode(',', $noPostcode) }}" data-state-needed="{{ implode(',', $stateNeeded) }}" data-dial-codes="{{ json_encode(\App\Support\SampleDefaults::DIAL_CODES) }}">
        @csrf
        <x-samples.alert tone="error" title="Check the highlighted fields" tabindex="-1" data-rs-form-error :hidden="$errors->isEmpty()">
          <ul data-rs-form-errors>@foreach($errors->keys() as $name)<li><a href="#{{ $name }}">{{ $errors->first($name) }}</a></li>@endforeach</ul>
        </x-samples.alert>

        <fieldset class="rs-card-section">
          <legend>Contact</legend>
          <div class="rs-grid">
            <x-samples.field name="customer_name" label="Full name" :value="$value('customer_name')" maxlength="150" autocomplete="name" autocapitalize="words" />
            <x-samples.field name="company_name" label="Company" :value="$value('company_name')" :required="false" maxlength="150" autocomplete="organization" />
            <x-samples.field name="email" label="Email" type="email" inputmode="email" :value="$value('email')" maxlength="190" autocomplete="email" autocapitalize="off" spellcheck="false" hint="We send your order updates here." />
          </div>
        </fieldset>

        <fieldset class="rs-card-section">
          <legend>Delivery address</legend>
          <div class="rs-grid">
            <x-samples.field class="is-wide" name="country" label="Country" :value="$country" :options="$countryNames" autocomplete="country" />
            <x-samples.field class="is-wide" name="shipping_address_line_1" label="Street address" :value="$value('shipping_address_line_1')" maxlength="180" autocomplete="address-line1" />
            <x-samples.field class="is-wide" name="shipping_address_line_2" label="Apartment, unit or building" :value="$value('shipping_address_line_2')" :required="false" maxlength="180" autocomplete="address-line2" />
            <x-samples.field name="city" label="Town or city" :value="$value('city')" maxlength="100" autocomplete="address-level2" />
            <x-samples.field name="state" label="State or province" :value="$value('state')" :required="in_array($country, $stateNeeded, true)" maxlength="100" autocomplete="address-level1" />
            <x-samples.field name="postal_code" label="Postal code" :value="$value('postal_code')" :required="! in_array($country, $noPostcode, true)" maxlength="20" autocomplete="postal-code" autocapitalize="characters" />
            <div class="rs-phone">
              <x-samples.field name="phone_country_code" label="Code" type="tel" inputmode="tel" :value="$value('phone_country_code')" maxlength="5" autocomplete="tel-country-code" placeholder="+44" pattern="\+?\d{1,4}" />
              <x-samples.field name="phone" label="Phone for the courier" type="tel" inputmode="tel" :value="$value('phone')" maxlength="20" autocomplete="tel-national" pattern="[\d\s\(\)\.\-]{5,20}" />
            </div>
          </div>
        </fieldset>

        <fieldset class="rs-card-section">
          <legend>Billing address</legend>
          <input type="hidden" name="billing_same_as_shipping" value="0">
          <label class="rs-check"><input type="checkbox" name="billing_same_as_shipping" value="1" @checked($sameBilling) id="rs-same-billing" data-rs-same-billing><span>Same as the delivery address</span></label>
          <div class="rs-grid" data-rs-billing @if($sameBilling) hidden @endif>
            <x-samples.field name="billing_name" label="Name on the bill" :value="$value('billing_name')" maxlength="150" autocomplete="billing name" />
            <x-samples.field name="billing_country" label="Billing country" :value="$billingCountry" :options="$countryNames" autocomplete="billing country" />
            <x-samples.field class="is-wide" name="billing_address_line_1" label="Billing street address" :value="$value('billing_address_line_1')" maxlength="180" autocomplete="billing address-line1" />
            <x-samples.field class="is-wide" name="billing_address_line_2" label="Billing apartment, unit or building" :value="$value('billing_address_line_2')" :required="false" maxlength="180" autocomplete="billing address-line2" />
            <x-samples.field name="billing_city" label="Billing town or city" :value="$value('billing_city')" maxlength="100" autocomplete="billing address-level2" />
            <x-samples.field name="billing_state" label="Billing state or province" :value="$value('billing_state')" :required="false" maxlength="100" autocomplete="billing address-level1" />
            <x-samples.field name="billing_postal_code" label="Billing postal code" :value="$value('billing_postal_code')" :required="! in_array($billingCountry, $noPostcode, true)" maxlength="20" autocomplete="billing postal-code" autocapitalize="characters" />
          </div>
        </fieldset>

        <fieldset class="rs-card-section">
          <legend>Anything else?</legend>
          <x-samples.field name="instructions" label="Note for our team" :value="$value('instructions')" :required="false" multiline rows="3" maxlength="2000" />
        </fieldset>
        <div class="rs-trap" aria-hidden="true"><label for="rs-website">Leave this empty</label><input id="rs-website" name="website" tabindex="-1" autocomplete="off"></div>
        <p class="rs-muted">We use these details only for your order. Read our <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</p>
        <div class="rs-actions is-desktop">
          <button type="submit" class="ris-button">Review order</button>
          <button type="submit" class="ris-button ris-button-outline" name="go" value="samples" formnovalidate>Back to samples</button>
        </div>
      </form>
      <aside class="rs-aside" aria-labelledby="rs-summary-title">
        <h2 id="rs-summary-title">Your samples</h2>
        <ul class="rs-lines">@foreach($quote['lines'] as $line)<x-samples.line :line="$line" />@endforeach</ul>
        <x-samples.summary :quote="$quote" />
        <x-samples.terms :offer="$offer" />
      </aside>
    </div>
    <x-samples.help />
  </div>
</main>
<x-samples.bar>
  <button type="submit" class="rs-bar-back" form="rs-details" name="go" value="samples" formnovalidate>Back</button>
  <button type="submit" class="ris-button" form="rs-details">Review order</button>
</x-samples.bar>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/samples.js') }}?v=10" defer></script>
@endpush
