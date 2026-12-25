@props(['quote'])
<dl class="rs-summary">
  @foreach($quote['groups'] ?? [] as $group)
    <div><dt>{{ $group['label'] }}<small>{{ $group['formula'] }}</small></dt><dd>{{ \App\Support\SampleOffer::money($group['amount']) }}</dd></div>
  @endforeach
  <div><dt>Shipping</dt><dd>{{ (float) ($quote['shipping'] ?? 0) > 0 ? \App\Support\SampleOffer::money($quote['shipping']) : 'Free' }}</dd></div>
  <div class="is-total"><dt>Total</dt><dd>{{ \App\Support\SampleOffer::money($quote['total']) }} {{ $quote['currency'] ?? 'USD' }}</dd></div>
</dl>
