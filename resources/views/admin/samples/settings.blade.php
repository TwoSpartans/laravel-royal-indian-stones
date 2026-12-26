@php
  $chosenCountries = session()->hasOldInput() ? (array) old('supported_countries') : $countries->where('is_supported', true)->pluck('iso2')->all();
  $liveMode = config('services.razorpay.mode', 'test') === 'live';
@endphp
<x-admin.layout title="Pricing and shipping" description="Sample settings for the whole website: prices, delivery countries, and what customers read before they pay.">
  <form method="post" action="{{ route('admin.sample-settings.update') }}" data-unsaved>
    @csrf
    @method('PUT')
    <div class="ap-columns">
      <div class="ap-stack">
        <x-admin.section title="Slab and tile samples" text="The default size and its price. Add more sizes under Sample sizes.">
          <x-slot:aside><a href="{{ route('admin.sample-sizes.index') }}">Sample sizes</a></x-slot:aside>
          <div class="ap-form-row">
            <x-admin.input label="Default size" name="standard_sample_dimensions" :value="$settings->standard_sample_dimensions" required maxlength="120" autocomplete="off" />
            <x-admin.input label="First sample (USD)" name="standard_first_price" :value="$settings->standard_first_price" required inputmode="decimal" autocomplete="off" />
            <x-admin.input label="Each additional sample (USD)" name="standard_additional_price" :value="$settings->standard_additional_price" required inputmode="decimal" autocomplete="off" />
          </div>
        </x-admin.section>

        <x-admin.section title="Samples sold by weight" text="Used for pebbles, cobbles and chips.">
          <x-slot:aside><a href="{{ route('admin.sample-grades.index') }}">Size grades</a></x-slot:aside>
          <div class="ap-form-row">
            <x-admin.input label="Weight in first price (kg)" name="weight_base_kg" :value="$settings->weight_base_kg" required inputmode="decimal" autocomplete="off" />
            <x-admin.input label="First price (USD)" name="weight_base_price" :value="$settings->weight_base_price" required inputmode="decimal" autocomplete="off" />
            <x-admin.input label="Each extra kg (USD)" name="weight_additional_price_per_kg" :value="$settings->weight_additional_price_per_kg" required inputmode="decimal" autocomplete="off" />
          </div>
          <div class="ap-form-row">
            <x-admin.input label="Weight step (kg)" name="weight_increment_kg" :value="$settings->weight_increment_kg" required inputmode="decimal" autocomplete="off" help="How much one press of the plus button adds." />
            <x-admin.input label="Largest sample (kg)" name="weight_max_kg" :value="$settings->weight_max_kg" required inputmode="decimal" autocomplete="off" />
          </div>
          <x-admin.check label="Add up samples with the same prices" name="combine_matching_weight_rules" :checked="$settings->combine_matching_weight_rules" help="The first price is charged once for all samples in the cart that share the same prices." />
        </x-admin.section>

        <x-admin.section title="What customers read">
          <div class="ap-form-row">
            <x-admin.input label="Dispatch time" name="dispatch_time" :value="$settings->dispatch_time" maxlength="120" autocomplete="off" />
            <x-admin.input label="Refund note" name="refund_note" :value="$settings->refund_note" maxlength="255" autocomplete="off" />
          </div>
          <x-admin.input label="Note about natural stone" name="variation_disclaimer" :value="$settings->variation_disclaimer" rows="3" maxlength="1000" />
          <x-admin.input label="Note about weight and number of pieces" name="weight_piece_disclaimer" :value="$settings->weight_piece_disclaimer" rows="3" maxlength="1000" />
        </x-admin.section>
      </div>

      <div class="ap-stack">
        <x-admin.section title="Payments" plain>
          <x-slot:aside><x-admin.badge :tone="$liveMode ? 'good' : 'warn'">{{ $liveMode ? 'Live' : 'Test mode' }}</x-admin.badge></x-slot:aside>
          <p class="ap-card-body">Payments go through Razorpay. The keys and the live or test setting are kept in the server's environment file, not here.</p>
        </x-admin.section>
        <x-admin.section title="Shipping">
          <x-admin.check label="Shipping is free" name="shipping_is_free" :checked="$settings->shipping_is_free" />
          <x-admin.input label="Shipping price when it is not free (USD)" name="shipping_amount" :value="$settings->shipping_amount" inputmode="decimal" autocomplete="off" />
          <fieldset class="ap-fieldset">
            <legend class="ap-label">Countries you deliver samples to</legend>
            <div class="ap-checks">
              @foreach($countries as $country)
                <label class="ap-check"><input type="checkbox" name="supported_countries[]" value="{{ $country->iso2 }}" @checked(in_array($country->iso2, $chosenCountries, true))> {{ $country->name }}</label>
              @endforeach
            </div>
          </fieldset>
        </x-admin.section>
      </div>
    </div>
    <x-admin.save-bar label="Save settings" />
  </form>
</x-admin.layout>
