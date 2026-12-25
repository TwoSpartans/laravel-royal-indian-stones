@extends('admin.layout')
@section('pageTitle', 'Sample setup: '.$product->name)
@section('content')
<form method="post" action="{{ route('admin.sample-products.update', $product) }}" class="card card-body" enctype="multipart/form-data">
  @csrf
  @method('PUT')
  <div class="row g-3">
    <div class="col-md-4">
      <label class="form-label" for="samples_enabled">Availability</label>
      <select class="form-select" id="samples_enabled" name="samples_enabled">
        <option value="">Use category default</option>
        <option value="1" @selected($config->samples_enabled === true)>Enabled</option>
        <option value="0" @selected($config->samples_enabled === false)>Disabled</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label" for="sample_mode">Mode override</label>
      <select class="form-select" id="sample_mode" name="sample_mode">
        <option value="">Use category default</option>
        @foreach(\App\Enums\SampleMode::cases() as $mode)
          <option value="{{ $mode->value }}" @selected($config->sample_mode?->value === $mode->value)>{{ $mode->label() }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-4"><label class="form-label" for="sample_dimensions">Sample dimensions</label><input class="form-control" id="sample_dimensions" name="sample_dimensions" value="{{ old('sample_dimensions', $config->sample_dimensions) }}"></div>
    <div class="col-md-4"><label class="form-label" for="sample_image">Sample image</label><input class="form-control" id="sample_image" name="sample_image" type="file" accept=".jpg,.jpeg,.png,.webp">@if($config->sample_image_path)<p class="form-text mb-0">Current image: {{ $config->sample_image_path }}</p>@endif</div>
    <div class="col-md-4"><label><input type="checkbox" name="representative_material" value="1" @checked($config->representative_material)> Representative material sample</label></div>
    <div class="col-md-4"><label class="form-label" for="standard_first_price">First sample override</label><input class="form-control" id="standard_first_price" name="standard_first_price" value="{{ old('standard_first_price', $config->standard_first_price) }}"></div>
    <div class="col-md-4"><label class="form-label" for="standard_additional_price">Additional sample override</label><input class="form-control" id="standard_additional_price" name="standard_additional_price" value="{{ old('standard_additional_price', $config->standard_additional_price) }}"></div>
    <div class="col-md-3"><label class="form-label" for="weight_base_kg">Included kg override</label><input class="form-control" id="weight_base_kg" name="weight_base_kg" value="{{ old('weight_base_kg', $config->weight_base_kg) }}"></div>
    <div class="col-md-3"><label class="form-label" for="weight_base_price">Base price override</label><input class="form-control" id="weight_base_price" name="weight_base_price" value="{{ old('weight_base_price', $config->weight_base_price) }}"></div>
    <div class="col-md-3"><label class="form-label" for="weight_additional_price_per_kg">Price per extra kg</label><input class="form-control" id="weight_additional_price_per_kg" name="weight_additional_price_per_kg" value="{{ old('weight_additional_price_per_kg', $config->weight_additional_price_per_kg) }}"></div>
    <div class="col-md-3"><label class="form-label" for="weight_increment_kg">Weight step (kg)</label><input class="form-control" id="weight_increment_kg" name="weight_increment_kg" value="{{ old('weight_increment_kg', $config->weight_increment_kg) }}"></div>
    <div class="col-md-3"><label class="form-label" for="weight_max_kg">Max kg override</label><input class="form-control" id="weight_max_kg" name="weight_max_kg" value="{{ old('weight_max_kg', $config->weight_max_kg) }}"></div>
  </div>
  <button class="btn btn-dark mt-3" type="submit">Save product configuration</button>
</form>
@endsection
