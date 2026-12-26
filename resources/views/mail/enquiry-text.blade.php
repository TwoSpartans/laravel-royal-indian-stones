Reference: {!! $enquiry->reference !!}
Name: {!! $enquiry->name !!}
Email: {!! $enquiry->email !!}
Subject: {!! $enquiry->subject !!}
@foreach($enquiry->details() as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach

Requirements:
{!! $enquiry->requirements() !!}

Open it in the admin panel: {!! route('admin.enquiries.show', $enquiry) !!}
