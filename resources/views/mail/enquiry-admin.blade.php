A bulk and export inquiry has been received.

Reference: {!! $enquiry->reference !!}
Name: {!! $enquiry->name !!}
Email: {!! $enquiry->email !!}
@if($enquiry->company_name)
Company: {!! $enquiry->company_name !!}
@endif
@if($enquiry->phone)
Phone: {!! $enquiry->phone_country_code !!} {!! $enquiry->phone !!}
@endif
@if($enquiry->product)
Product: {!! $enquiry->product !!}
@endif
@if($enquiry->product_form)
Form: {!! $enquiry->product_form !!}
@endif
@if($enquiry->dimensions)
Dimensions: {!! $enquiry->dimensions !!}
@endif
@if($enquiry->thickness)
Thickness: {!! $enquiry->thickness !!}
@endif
@if($enquiry->finish)
Finish: {!! $enquiry->finish !!}
@endif
@if($enquiry->size_grade)
Size grade: {!! $enquiry->size_grade !!}
@endif
@if($enquiry->quantity)
Quantity: {!! $enquiry->quantity !!} {!! $enquiry->quantity_unit !!}
@endif
@if($enquiry->destination)
Destination: {!! $enquiry->destination !!}
@endif
@if($enquiry->destination_port)
Port / delivery: {!! $enquiry->destination_port !!}
@endif

Requirements:
{!! $enquiry->project_requirements ?: $enquiry->message !!}
