@extends('layouts.site')

@section('content')
<main id="main" class="sample-page" data-sample-cart-page>
  <section class="catalogue-intro">
    <div class="container">
      <p class="eyebrow">Samples</p>
      <h1>Sample cart</h1>
    </div>
  </section>
  <section class="sample-section">
    <div class="container">
      <p class="form-status" data-cart-status role="status" aria-live="polite">{{ session('status') }}</p>
      @if(($quote['lines'] ?? []) === [])
        <div class="sample-empty" data-cart-empty>
          <h2>Your sample cart is empty</h2>
          <p>Choose a stone and add a standard or weight-based sample.</p>
          <a class="ris-button" href="{{ url('/products') }}">Continue browsing</a>
        </div>
      @else
        <div class="sample-cart-layout" data-cart-filled>
          <div class="sample-cart-lines">
            @foreach($quote['lines'] as $line)
              <article class="sample-cart-line" data-cart-line="{{ $line['id'] }}">
                <a class="sample-cart-media" href="{{ url('/'.$line['slug']) }}">
                  @if($line['image'])
                    <img src="{{ asset($line['image']) }}" alt="{{ $line['name'] }}" width="128" height="96">
                  @else
                    <span class="sample-cart-media-fallback" aria-hidden="true"></span>
                  @endif
                </a>
                <div class="sample-cart-copy">
                  <p class="eyebrow">{{ $line['category'] }}</p>
                  <h2><a href="{{ url('/'.$line['slug']) }}">{{ $line['name'] }}</a></h2>
                  <p class="sample-cart-specs">
                    <span>{{ $line['finish'] }}</span>
                    @if($line['sample_dimensions'])<span>{{ $line['sample_dimensions'] }}</span>@endif
                    @if($line['grade_name'])<span>{{ $line['grade_name'] }}</span>@endif
                  </p>
                  <div class="sample-cart-actions">
                    @if($line['kind'] === 'standard')
                      @include('partials.sample-stepper', [
                        'stepperId' => 'qty_'.$line['id'],
                        'stepperName' => 'quantity',
                        'stepperValue' => $line['quantity'],
                        'stepperMin' => 1,
                        'stepperMax' => 50,
                        'stepperStep' => 1,
                        'stepperKind' => 'standard',
                        'stepperLabel' => 'Quantity',
                      ])
                    @else
                      @include('partials.sample-stepper', [
                        'stepperId' => 'wt_'.$line['id'],
                        'stepperName' => 'weight_kg',
                        'stepperValue' => $line['weight_kg'],
                        'stepperMin' => $line['min_weight_kg'],
                        'stepperMax' => $line['max_weight_kg'],
                        'stepperStep' => $line['weight_increment_kg'],
                        'stepperKind' => 'weight',
                        'stepperLabel' => 'Weight',
                        'stepperSuffix' => 'kg',
                      ])
                    @endif
                    <button type="button" class="sample-remove" data-cart-remove="{{ $line['id'] }}" aria-label="Remove {{ $line['name'] }} {{ $line['finish'] }} sample">
                      <i class="bi bi-trash" aria-hidden="true"></i>
                      <span>Remove</span>
                    </button>
                  </div>
                  <p class="sample-line-error" data-line-error hidden></p>
                </div>
              </article>
            @endforeach
          </div>
          <aside class="sample-summary" data-cart-summary>
            <h2>Order summary</h2>
            <div data-cart-groups>
              @foreach($quote['groups'] as $group)
                <div class="sample-summary-row">
                  <span>{{ $group['label'] }}</span>
                  <strong>${{ number_format($group['amount'], 2) }}</strong>
                </div>
                <p class="sample-help">{{ $group['formula'] }}</p>
              @endforeach
            </div>
            <div class="sample-summary-row">
              <span>International shipping</span>
              <strong data-cart-shipping>{{ ($quote['shipping_is_free'] ?? true) ? 'Free' : '$'.number_format((float) ($quote['shipping'] ?? 0), 2) }}</strong>
            </div>
            <div class="sample-summary-row sample-total">
              <span>Total payable</span>
              <strong data-cart-total>${{ number_format($quote['total'], 2) }} USD</strong>
            </div>
            <a class="ris-button sample-summary-cta" href="{{ route('samples.checkout') }}">Proceed to checkout</a>
            <a class="sample-secondary-link" href="{{ url('/products') }}">Continue browsing</a>
          </aside>
        </div>
      @endif
    </div>
  </section>
</main>
@endsection
