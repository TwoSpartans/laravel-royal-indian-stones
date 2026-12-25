@extends('admin.layout')
@section('pageTitle', 'Sample settings')
@section('pageDescription', 'Global sample pricing, shipping countries, and grouping.')
@section('content')
<form method="post" action="{{ route('admin.sample-settings.update') }}" class="card card-body">
  @csrf
  @method('PUT')
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label" for="standard_first_price">First standard sample (USD)</label><input class="form-control" id="standard_first_price" name="standard_first_price" value="{{ old('standard_first_price', $settings->standard_first_price) }}" required></div>
    <div class="col-md-4"><label class="form-label" for="standard_additional_price">Additional standard sample (USD)</label><input class="form-control" id="standard_additional_price" name="standard_additional_price" value="{{ old('standard_additional_price', $settings->standard_additional_price) }}" required></div>
    <div class="col-md-4"><label class="form-label" for="standard_sample_dimensions">Default sample dimensions</label><input class="form-control" id="standard_sample_dimensions" name="standard_sample_dimensions" value="{{ old('standard_sample_dimensions', $settings->standard_sample_dimensions) }}" required></div>
    <div class="col-md-3"><label class="form-label" for="weight_base_kg">Included weight (kg)</label><input class="form-control" id="weight_base_kg" name="weight_base_kg" value="{{ old('weight_base_kg', $settings->weight_base_kg) }}" required></div>
    <div class="col-md-3"><label class="form-label" for="weight_base_price">Weight base price (USD)</label><input class="form-control" id="weight_base_price" name="weight_base_price" value="{{ old('weight_base_price', $settings->weight_base_price) }}" required></div>
    <div class="col-md-3"><label class="form-label" for="weight_additional_price_per_kg">Additional price per kg</label><input class="form-control" id="weight_additional_price_per_kg" name="weight_additional_price_per_kg" value="{{ old('weight_additional_price_per_kg', $settings->weight_additional_price_per_kg) }}" required></div>
    <div class="col-md-3"><label class="form-label" for="weight_increment_kg">Weight increment (kg)</label><input class="form-control" id="weight_increment_kg" name="weight_increment_kg" value="{{ old('weight_increment_kg', $settings->weight_increment_kg) }}" required></div>
    <div class="col-md-3"><label class="form-label" for="weight_max_kg">Maximum sample weight (kg)</label><input class="form-control" id="weight_max_kg" name="weight_max_kg" value="{{ old('weight_max_kg', $settings->weight_max_kg) }}" required></div>
    <div class="col-md-9 d-flex align-items-end gap-4">
      <label><input type="checkbox" name="combine_matching_weight_rules" value="1" @checked(old('combine_matching_weight_rules', $settings->combine_matching_weight_rules))> Combine matching weight-based prices</label>
      <label><input type="checkbox" name="shipping_is_free" value="1" @checked(old('shipping_is_free', $settings->shipping_is_free))> Free international shipping</label>
    </div>
    <div class="col-md-3"><label class="form-label" for="shipping_amount">Shipping amount if not free (USD)</label><input class="form-control" id="shipping_amount" name="shipping_amount" value="{{ old('shipping_amount', $settings->shipping_amount) }}"></div>
    <div class="col-md-4"><label class="form-label" for="dispatch_time">Dispatch time</label><input class="form-control" id="dispatch_time" name="dispatch_time" value="{{ old('dispatch_time', $settings->dispatch_time) }}" maxlength="120" placeholder="5–7 working days"></div>
    <div class="col-md-8"><label class="form-label" for="refund_note">Refund note</label><input class="form-control" id="refund_note" name="refund_note" value="{{ old('refund_note', $settings->refund_note) }}" maxlength="255"></div>
    <div class="col-12"><label class="form-label" for="variation_disclaimer">Natural stone disclaimer</label><textarea class="form-control" id="variation_disclaimer" name="variation_disclaimer" rows="3">{{ old('variation_disclaimer', $settings->variation_disclaimer) }}</textarea></div>
    <div class="col-12"><label class="form-label" for="weight_piece_disclaimer">Weight and piece-count disclaimer</label><textarea class="form-control" id="weight_piece_disclaimer" name="weight_piece_disclaimer" rows="3">{{ old('weight_piece_disclaimer', $settings->weight_piece_disclaimer) }}</textarea></div>
  </div>
  <h2 class="h5 mt-4">Supported shipping countries</h2>
  <div class="row g-2">
    @foreach($countries as $country)
      <div class="col-md-3"><label><input type="checkbox" name="supported_countries[]" value="{{ $country->iso2 }}" @checked($country->is_supported)> {{ $country->name }}</label></div>
    @endforeach
  </div>
  <p class="mt-3 text-muted">Razorpay mode: {{ config('services.razorpay.mode', 'test') }}. Keys stay in the environment file. Live payments also need RAZORPAY_MODE set to live on the production site.</p>
  <button class="btn btn-dark mt-3" type="submit">Save settings</button>
</form>
@endsection
