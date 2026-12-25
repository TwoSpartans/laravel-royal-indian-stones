Thank you for your enquiry. We have received it, and our export team will reply to this email address.{!! \App\Models\Enquiry::replyTimeSentence() !!}

Your reference: {!! $enquiry->reference !!}
@foreach($enquiry->details() as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach

Your requirements:
{!! $enquiry->requirements() !!}

To add or correct something, write to info@royalindianstones.com or call {!! \App\Models\CompanySetting::current()->phone !!}, and give your reference.

We use these details only to respond to your request.

{!! \App\Models\CompanySetting::current()->brand_statement !!}
