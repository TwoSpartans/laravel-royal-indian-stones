@php
  use App\Support\SampleOffer;
  $count = $quote['item_count'];
@endphp
<div class="rs-selection" data-rs-selection data-count="{{ $count }}" data-label="{{ $count === 1 ? '1 sample' : $count.' samples' }}" data-total="{{ SampleOffer::money($quote['total']) }}" data-ready="{{ $quote['lines'] !== [] && $quote['unavailable'] === [] ? 'true' : 'false' }}">
  @if($quote['lines'] === [] && $quote['unavailable'] === [])
    <div class="rs-selection-empty">
      <i class="bi bi-bag" aria-hidden="true"></i>
      <p><strong>No samples yet</strong>Choose a stone to start.</p>
    </div>
  @else
    <p class="rs-error" data-rs-selection-error role="alert" hidden></p>
    @if($quote['unavailable'] !== [])
      <x-samples.alert tone="error" title="Some samples are no longer available">Remove them to continue.</x-samples.alert>
    @endif
    <ul class="rs-lines">
      @foreach($quote['unavailable'] as $line)
        <li class="rs-line is-unavailable">
          <x-samples.image :src="$line['image']" />
          <div class="rs-line-copy"><strong>{{ $line['name'] }}</strong><span>{{ $line['detail'] }}</span><span class="rs-error">{{ $line['reason'] }}</span></div>
          @include('samples.partials.remove', ['name' => $line['name'].' '.$line['detail']])
        </li>
      @endforeach
      @foreach($quote['lines'] as $line)
        @php
          $name = $line['name'].', '.$line['sample_dimensions'].', '.$line['finish'];
          $weight = $line['kind'] === 'weight';
        @endphp
        <li class="rs-line">
          <x-samples.image :src="$line['image']" />
          <div class="rs-line-copy"><strong>{{ $line['name'] }}</strong><span>{{ $line['sample_dimensions'] }}, {{ $line['finish'] }}</span></div>
          @include('samples.partials.remove', ['name' => $name])
          <form method="post" action="{{ route('samples.cart.update', $line['id']) }}" class="rs-line-amount" data-rs-line-form>
            @csrf
            @method('PATCH')
            <x-samples.stepper :label="($weight ? 'Weight of ' : 'Quantity of ').$name" :value="$weight ? (float) $line['weight_kg'] : $line['quantity']" :min="$weight ? $line['min_weight_kg'] : 1" :max="$weight ? $line['max_weight_kg'] : 50" :step="$weight ? $line['weight_increment_kg'] : 1" :unit="$weight ? 'kg' : null" :name="$weight ? 'weight_kg' : 'quantity'" />
          </form>
        </li>
      @endforeach
    </ul>
    @if($quote['lines'] !== [])<x-samples.summary :quote="$quote" />@endif
  @endif
</div>
