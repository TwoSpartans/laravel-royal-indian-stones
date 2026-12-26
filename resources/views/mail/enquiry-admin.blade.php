A bulk and export enquiry has been received.

Reference: {!! $enquiry->reference !!}
Name: {!! $enquiry->name !!}
Email: {!! $enquiry->email !!}
@foreach($enquiry->details() as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach

Requirements:
{!! $enquiry->requirements() !!}

Open it in the admin panel: {!! route('admin.inquiries.show', $enquiry) !!}
