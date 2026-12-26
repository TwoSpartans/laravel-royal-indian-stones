@props(['shop'])

<section class="journal-part" data-part="shop" aria-labelledby="journal-shop-title">
  <div class="container">
    <x-journal.heading id="journal-shop-title" :kicker="$shop['kicker']" :title="$shop['heading']">
      <a class="ris-button ris-button-outline" href="{{ url('/products') }}">{{ $shop['button'] }} <span aria-hidden="true">→</span></a>
    </x-journal.heading>
    <div class="journal-shop">
      @foreach($shop['products'] as $product)
        <x-product-card :product="$product" />
      @endforeach
    </div>
  </div>
</section>
