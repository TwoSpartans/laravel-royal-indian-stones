@props(['product', 'sizes' => '(max-width: 1023px) calc(50vw - 20px), 24vw'])

@php
    $image = $product->images->first();
@endphp

<a class="catalogue-card" href="{{ url('/'.$product->slug) }}" data-track="product_view" data-product="{{ $product->slug }}">
  @if($image)
    <x-picture src="{{ $image->path }}" alt="{{ $product->name }}" :width="$image->width ? (string) $image->width : null" :height="$image->height ? (string) $image->height : null" loading="lazy" sizes="{{ $sizes }}" />
  @endif
  <div class="catalogue-card-body">
    @if($product->category)
      <p class="eyebrow">{{ $product->category->name }}</p>
    @endif
    <div class="catalogue-card-title">
      <h3>{{ $product->name }}</h3>
      <span class="text-link">View stone →</span>
    </div>
    <p class="catalogue-card-detail">{{ collect([$product->color])->merge(array_slice($product->finishes ?? [], 0, 2))->filter()->implode(' · ') }}</p>
  </div>
</a>
