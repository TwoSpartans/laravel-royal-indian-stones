ROYAL INDIAN STONES

{!! $heading !!}

@foreach($intro as $paragraph)
{!! $paragraph !!}

@endforeach
Order reference: {!! $order->reference !!}

{!! $button[0] !!}: {!! $button[1] !!}

Your samples
@foreach($order->pricing_snapshot['lines'] ?? [] as $line)
- {!! $line['name'] !!}, {!! collect([$line['sample_dimensions'] ?? null, $line['finish']])->filter()->implode(', ') !!}, {!! $line['kind'] === 'weight' ? \App\Support\SampleOffer::kg($line['weight_kg']) : 'quantity '.$line['quantity'] !!}
@endforeach
Shipping: {!! (float) $order->shipping_amount > 0 ? \App\Support\SampleOffer::money($order->shipping_amount) : 'Free' !!}
Total: {!! \App\Support\SampleOffer::money($order->total) !!} {!! $order->currency !!}

Delivery address
{!! implode("\n", $order->deliveryLines()) !!}
@if($forAdmin ?? false)

{!! $order->email !!}
{!! $order->phone_country_code !!} {!! $order->phone !!}
@if($order->instructions)
Customer note: {!! $order->instructions !!}
@endif
@endif
@foreach($notes as $note)

{!! $note !!}
@endforeach

Questions? Email info@royalindianstones.com or call {!! \App\Models\CompanySetting::current()->phone !!}, and give your order reference.
