@if($forAdmin)
A sample order has been paid.
@else
Thank you. We have received payment for your sample order.
@endif

Reference: {!! $order->reference !!}
Name: {!! $order->customer_name !!}
@if($order->company_name)
Company: {!! $order->company_name !!}
@endif
Email: {!! $order->email !!}
Total: {!! $order->currency !!} {!! number_format((float) $order->total, 2) !!}
Shipping: {!! (float) $order->shipping_amount > 0 ? $order->currency.' '.number_format((float) $order->shipping_amount, 2) : 'Free international shipping' !!}

Items:
@foreach($order->items as $item)
- {!! $item->product_name !!}@if($item->finish) · {!! $item->finish !!}@endif @if($item->kind === 'weight') · {!! rtrim(rtrim(number_format((float) $item->weight_kg, 2, '.', ''), '0'), '.') !!} kg @if($item->size_grade_name) · {!! $item->size_grade_name !!}@endif @else · Qty {!! $item->quantity !!}@endif
@endforeach

Track this order with the reference and the email used at checkout.
