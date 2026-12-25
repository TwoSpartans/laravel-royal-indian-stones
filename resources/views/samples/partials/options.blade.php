@php
  use App\Support\SampleOffer;
  $byWeight = $stone['mode'] === 'weight';
  $sizes = $byWeight
    ? collect($stone['grades'])->map(fn (array $grade): array => ['key' => $grade['id'], 'label' => $grade['range_label'], 'finishes' => $grade['finishes'], 'grade' => $grade])
    : collect($stone['sizes'])->map(fn (array $size): array => ['key' => $size['id'] ?? 'default', 'label' => $size['dimensions'], 'finishes' => $stone['finishes'], 'size' => $size]);
  $single = $sizes->count() === 1 && count($sizes->first()['finishes'] ?? []) === 1;
@endphp
@if(! $stone['enabled'])
  <div class="rs-dialog-message">
    <x-samples.alert tone="info" title="Samples of this stone are not available right now">Choose another stone, or <a href="{{ route('contact', ['product' => $stone['slug']]) }}">ask our team</a>.</x-samples.alert>
  </div>
@else
<form class="rs-options" data-rs-options data-product="{{ $stone['product_id'] }}" data-unit="{{ $byWeight ? 'weight' : 'quantity' }}" novalidate>
  <x-samples.image class="rs-options-photo" :src="$stone['image']" :alt="$stone['name']" sizes="(max-width: 767px) 100vw, 440px" loading="eager" />
  <div class="rs-options-body">
    <h2 id="rs-dialog-title">{{ $stone['name'] }}</h2>
    <p class="rs-muted">{{ $byWeight ? $offer->weightPrice() : 'Pick as many finishes as you like and add them together.' }}</p>
    @if($stone['representative_material'])<p class="rs-note">This sample shows the material. The finished article may differ in size, finish and detail.</p>@endif

    @if($sizes->count() > 1)
      <fieldset class="rs-choices">
        <legend>Size</legend>
        @foreach($sizes as $size)
          <label class="rs-choice">
            <input type="radio" name="rs-size" value="{{ $size['key'] }}" @checked($loop->first) data-rs-size>
            <span>{{ $size['label'] }}@if(! $byWeight)<small>{{ SampleOffer::money($size['size']['first']) }}, then {{ SampleOffer::money($size['size']['additional']) }}</small>@endif<b data-rs-size-count="{{ $size['key'] }}" hidden></b></span>
          </label>
        @endforeach
      </fieldset>
    @else
      <p class="rs-one-size"><strong>Size</strong> {{ $sizes->first()['label'] }}@if(! $byWeight)<span class="rs-muted">{{ SampleOffer::money($stone['sizes'][0]['first']) }} for the first sample, then {{ SampleOffer::money($stone['sizes'][0]['additional']) }} each</span>@endif</p>
    @endif

    @foreach($sizes as $size)
      <fieldset class="rs-finishes" data-rs-finishes="{{ $size['key'] }}" @if(! $loop->first) hidden @endif>
        <legend>{{ $byWeight ? 'Finish and weight' : 'Finish and quantity' }}@if($sizes->count() > 1)<span class="visually-hidden"> for {{ $size['label'] }}</span>@endif</legend>
        @if($byWeight)<p class="rs-muted">From {{ SampleOffer::kg($size['grade']['min_weight_kg']) }} to {{ SampleOffer::kg($size['grade']['max_weight_kg']) }} of each finish.</p>@endif
        @foreach($size['finishes'] as $finish)
          @php
            $already = $selected->first(fn ($item) => $item->finish === $finish && ($byWeight ? $item->sample_size_grade_id : ($item->sample_size_id ?? 'default')) === $size['key']);
          @endphp
          <div class="rs-finish">
            <span>{{ $finish }}@if($already)<small>{{ $byWeight ? SampleOffer::kg($already->weight_kg) : $already->quantity }} already chosen</small>@endif</span>
            @if($byWeight)
              <x-samples.stepper :label="$finish.', '.$size['label']" zero :min="$size['grade']['min_weight_kg']" :max="$size['grade']['max_weight_kg']" :step="$size['grade']['weight_increment_kg']" unit="kg" :value="$single ? $size['grade']['min_weight_kg'] : 0" data-rs-amount :data-size="$size['key']" :data-finish="$finish" />
            @else
              <x-samples.stepper :label="$finish.', '.$size['label']" zero :value="$single ? 1 : 0" data-rs-amount :data-size="$size['key']" :data-finish="$finish" />
            @endif
          </div>
        @endforeach
      </fieldset>
    @endforeach
    <p class="rs-note">{{ $byWeight ? $offer->weightNote() : $offer->stoneNote() }}</p>
  </div>
  <div class="rs-options-foot">
    <p class="rs-error" data-rs-options-error role="alert" hidden></p>
    <p class="rs-options-price" role="status" data-rs-price>Choose at least one finish.</p>
    <button type="submit" class="ris-button" data-rs-add disabled>Add samples</button>
  </div>
</form>
@endif
