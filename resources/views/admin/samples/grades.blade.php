@extends('admin.layout')
@section('pageTitle', 'Size grades and pricing')
@section('pageDescription', 'Set category size ranges first. Product overrides are optional.')
@section('content')
<form method="get" class="row g-2 mb-3">
  <div class="col-md-4">
    <label class="form-label" for="category">Category</label>
    <select class="form-select" id="category" name="category" onchange="this.form.submit()">
      @foreach($categories as $item)
        <option value="{{ $item->id }}" @selected($category?->id === $item->id)>{{ $item->name }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label" for="product">Product override</label>
    <select class="form-select" id="product" name="product" onchange="this.form.submit()">
      <option value="">Category defaults only</option>
      @foreach($products as $item)
        <option value="{{ $item->id }}" @selected($product?->id === $item->id)>{{ $item->name }}</option>
      @endforeach
    </select>
  </div>
</form>
@if($category)
<form method="post" action="{{ route('admin.sample-grades.categories.update', $category) }}">
  @csrf
  @method('PUT')
  @foreach($grades as $grade)
    @php $row = $categoryGrades->get($grade->id); @endphp
    <div class="card card-body mb-3">
      <h2 class="h5">{{ $grade->name }}</h2>
      <div class="row g-2">
        <div class="col-md-2"><label class="form-label">Min</label><input class="form-control" name="grades[{{ $grade->id }}][min_dimension]" value="{{ $row?->min_dimension }}"></div>
        <div class="col-md-2"><label class="form-label">Max</label><input class="form-control" name="grades[{{ $grade->id }}][max_dimension]" value="{{ $row?->max_dimension }}"></div>
        <div class="col-md-2"><label class="form-label">Unit</label><input class="form-control" name="grades[{{ $grade->id }}][measurement_unit]" value="{{ $row?->measurement_unit ?: 'mm' }}"></div>
        <div class="col-md-3"><label class="form-label">Exact dimensions</label><input class="form-control" name="grades[{{ $grade->id }}][exact_dimensions]" value="{{ $row?->exact_dimensions }}"></div>
        <div class="col-md-3"><label class="form-label">Finishes</label><input class="form-control" name="grades[{{ $grade->id }}][finishes]" value="{{ implode(', ', $row?->finishes ?? []) }}"></div>
        <div class="col-md-2"><label class="form-label">Min kg</label><input class="form-control" name="grades[{{ $grade->id }}][min_weight_kg]" value="{{ $row?->min_weight_kg }}"></div>
        <div class="col-md-2"><label class="form-label">Max kg</label><input class="form-control" name="grades[{{ $grade->id }}][max_weight_kg]" value="{{ $row?->max_weight_kg }}"></div>
        <div class="col-md-2"><label class="form-label">Increment</label><input class="form-control" name="grades[{{ $grade->id }}][weight_increment_kg]" value="{{ $row?->weight_increment_kg }}"></div>
        <div class="col-md-2"><label class="form-label">Base price</label><input class="form-control" name="grades[{{ $grade->id }}][base_price]" value="{{ $row?->base_price }}"></div>
        <div class="col-md-2"><label class="form-label">Per extra kg</label><input class="form-control" name="grades[{{ $grade->id }}][additional_price_per_kg]" value="{{ $row?->additional_price_per_kg }}"></div>
        <div class="col-md-2 d-flex align-items-end"><label><input type="checkbox" name="grades[{{ $grade->id }}][is_available]" value="1" @checked($row?->is_available)> Available</label></div>
      </div>
    </div>
  @endforeach
  <button class="btn btn-dark" type="submit">Save category grades</button>
</form>
@endif
@if($product)
<form method="post" action="{{ route('admin.sample-grades.products.update', $product) }}" class="mt-4">
  @csrf
  @method('PUT')
  <h2 class="h5">{{ $product->name }} overrides</h2>
  <p class="text-muted">Leave a field empty to keep the category value. Availability can inherit, or be set for this product only.</p>
  @foreach($grades as $grade)
    @php $row = $productGrades->get($grade->id); @endphp
    <div class="card card-body mb-3">
      <h3 class="h6">{{ $grade->name }}</h3>
      <div class="row g-2">
        <div class="col-md-2"><label class="form-label">Min</label><input class="form-control" name="grades[{{ $grade->id }}][min_dimension]" value="{{ $row?->min_dimension }}"></div>
        <div class="col-md-2"><label class="form-label">Max</label><input class="form-control" name="grades[{{ $grade->id }}][max_dimension]" value="{{ $row?->max_dimension }}"></div>
        <div class="col-md-2"><label class="form-label">Unit</label><input class="form-control" name="grades[{{ $grade->id }}][measurement_unit]" value="{{ $row?->measurement_unit }}"></div>
        <div class="col-md-3"><label class="form-label">Exact dimensions</label><input class="form-control" name="grades[{{ $grade->id }}][exact_dimensions]" value="{{ $row?->exact_dimensions }}"></div>
        <div class="col-md-3"><label class="form-label">Finishes</label><input class="form-control" name="grades[{{ $grade->id }}][finishes]" value="{{ implode(', ', $row?->finishes ?? []) }}"></div>
        <div class="col-md-2"><label class="form-label">Min kg</label><input class="form-control" name="grades[{{ $grade->id }}][min_weight_kg]" value="{{ $row?->min_weight_kg }}"></div>
        <div class="col-md-2"><label class="form-label">Max kg</label><input class="form-control" name="grades[{{ $grade->id }}][max_weight_kg]" value="{{ $row?->max_weight_kg }}"></div>
        <div class="col-md-2"><label class="form-label">Increment</label><input class="form-control" name="grades[{{ $grade->id }}][weight_increment_kg]" value="{{ $row?->weight_increment_kg }}"></div>
        <div class="col-md-2"><label class="form-label">Base price</label><input class="form-control" name="grades[{{ $grade->id }}][base_price]" value="{{ $row?->base_price }}"></div>
        <div class="col-md-2"><label class="form-label">Per extra kg</label><input class="form-control" name="grades[{{ $grade->id }}][additional_price_per_kg]" value="{{ $row?->additional_price_per_kg }}"></div>
        <div class="col-md-3">
          <label class="form-label">Availability</label>
          <select class="form-select" name="grades[{{ $grade->id }}][is_available]">
            <option value="" @selected($row?->is_available === null)>Inherit category</option>
            <option value="1" @selected($row?->is_available === true)>Available</option>
            <option value="0" @selected($row?->is_available === false)>Unavailable</option>
          </select>
        </div>
      </div>
    </div>
  @endforeach
  <button class="btn btn-dark" type="submit">Save product grades</button>
</form>
@endif
@endsection
