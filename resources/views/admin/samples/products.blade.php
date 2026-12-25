@extends('admin.layout')
@section('pageTitle', 'Product sample configuration')
@section('pageDescription', 'Category defaults apply unless a product override is saved.')
@section('content')
@foreach($categories as $category)
  <form method="post" action="{{ route('admin.sample-categories.update', $category) }}" class="card card-body mb-3">
    @csrf
    @method('PUT')
    <div class="row g-2 align-items-end">
      <div class="col-md-3"><strong>{{ $category->name }}</strong></div>
      <div class="col-md-3">
        <label class="form-label">Mode</label>
        <select class="form-select" name="sample_mode">
          @foreach(\App\Enums\SampleMode::cases() as $mode)
            <option value="{{ $mode->value }}" @selected(($category->sampleProfile?->sample_mode?->value ?? '') === $mode->value)>{{ $mode->label() }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2"><label><input type="checkbox" name="samples_enabled" value="1" @checked($category->sampleProfile?->samples_enabled)> Enabled</label></div>
      <div class="col-md-2"><input class="form-control" name="sample_dimensions" placeholder="Dimensions" value="{{ $category->sampleProfile?->sample_dimensions }}"></div>
      <div class="col-md-2"><button class="btn btn-outline-dark" type="submit">Save category</button></div>
    </div>
  </form>
@endforeach
<form method="get" class="mb-3"><input class="form-control" name="q" value="{{ $search }}" placeholder="Search products"></form>
<div class="admin-table-wrap">
<table class="table admin-table">
  <thead><tr><th>Product</th><th>Category</th><th></th></tr></thead>
  <tbody>
  @foreach($products as $product)
    <tr>
      <td>{{ $product->name }}</td>
      <td>{{ $product->category?->name }}</td>
      <td><a href="{{ route('admin.sample-products.edit', $product) }}">Configure</a></td>
    </tr>
  @endforeach
  </tbody>
</table>
</div>
{{ $products->links() }}
@endsection
