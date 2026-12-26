@php $isNew = $enquiry->status === \App\Enums\EnquiryStatus::New; @endphp
<x-admin.layout :title="'Message from '.$enquiry->name" :breadcrumbs="['Messages' => route('admin.enquiries')]">
  <x-slot:actions>
    <form method="post" action="{{ route('admin.enquiries.update', $enquiry) }}">
      @csrf
      @method('PUT')
      <button class="ap-btn" type="submit" name="state" value="{{ $isNew ? 'handled' : 'new' }}">{{ $isNew ? 'Mark handled' : 'Mark new' }}</button>
    </form>
    <a class="ap-btn ap-btn-primary" href="mailto:{{ rawurlencode($enquiry->email) }}?subject={{ rawurlencode('Re: '.$enquiry->subject) }}"><i class="bi bi-reply" aria-hidden="true"></i> Reply by email</a>
  </x-slot:actions>

  @if($enquiry->status === \App\Enums\EnquiryStatus::Spam)
    <x-admin.alert tone="warn">This message looked like spam, so no emails were sent. If it is genuine, mark it new and reply to the sender.</x-admin.alert>
  @endif

  <div class="ap-columns">
    <section class="ap-card" aria-labelledby="message-title">
      <div class="ap-card-head"><h2 id="message-title">{{ $enquiry->subject }}</h2></div>
      <div class="ap-card-body"><p class="ap-prose">{{ $enquiry->message }}</p></div>
      <x-admin.attachments :enquiry="$enquiry" route="admin.enquiries.attachments.download" />
    </section>

    <div class="ap-stack">
      <section class="ap-card" aria-labelledby="sender-title">
        <div class="ap-card-head"><h2 id="sender-title">Sender</h2><x-admin.message-state :status="$enquiry->status" /></div>
        <dl class="ap-facts">
          <x-admin.fact label="Name">{{ $enquiry->name }}</x-admin.fact>
          <x-admin.fact label="Company">{{ $enquiry->company_name }}</x-admin.fact>
          <x-admin.fact label="Email">{{ $enquiry->email }}</x-admin.fact>
          <x-admin.fact label="Phone or WhatsApp">@if($enquiry->phone)<a href="tel:{{ preg_replace('/[^+\d]/', '', $enquiry->phone) }}">{{ $enquiry->phone }}</a>@endif</x-admin.fact>
          <x-admin.fact label="Received"><x-admin.time :at="$enquiry->created_at" clock /></x-admin.fact>
          <x-admin.fact label="Reference">{{ $enquiry->reference }}</x-admin.fact>
          <x-admin.fact label="Product">{{ $enquiry->product }}</x-admin.fact>
          <x-admin.fact label="Quantity">{{ $enquiry->quantity }}</x-admin.fact>
          <x-admin.fact label="Dimensions">{{ $enquiry->dimensions }}</x-admin.fact>
          <x-admin.fact label="Finish">{{ $enquiry->finish }}</x-admin.fact>
          <x-admin.fact label="Destination">{{ $enquiry->destination }}</x-admin.fact>
          <x-admin.fact label="Date needed">{{ $enquiry->target_date?->format('j M Y') }}</x-admin.fact>
        </dl>
      </section>
      <form method="post" action="{{ route('admin.enquiries.destroy', $enquiry) }}" data-confirm="Delete the message from {{ $enquiry->name }}?" data-confirm-text="The message, the sender's details and attached files are removed. This cannot be undone." data-confirm-action="Delete message">
        @csrf
        @method('DELETE')
        <button class="ap-btn ap-btn-remove" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Delete message</button>
      </form>
    </div>
  </div>
</x-admin.layout>
