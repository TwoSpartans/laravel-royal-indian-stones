@props(['line'])
<li class="rs-line">
  <x-samples.image :src="$line['image'] ?? null" />
  <div class="rs-line-copy">
    <strong>{{ $line['name'] }}</strong>
    <span>{{ collect([$line['sample_dimensions'] ?? null, $line['finish'] ?? null])->filter()->implode(', ') }}</span>
  </div>
  <span class="rs-line-amount">{{ $line['kind'] === 'weight' ? \App\Support\SampleOffer::kg($line['weight_kg']) : '× '.$line['quantity'] }}</span>
</li>
