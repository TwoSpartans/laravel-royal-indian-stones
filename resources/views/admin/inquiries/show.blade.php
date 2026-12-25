@extends('admin.layout')
@section('pageTitle', $enquiry->reference ?: 'Inquiry')
@section('content')
@include('admin.partials.inbox-tabs')
<div class="card card-body mb-3">
  <p><strong>{{ $enquiry->name }}</strong> · {{ $enquiry->company_name }} · {{ $enquiry->email }} · {{ $enquiry->phone_country_code }} {{ $enquiry->phone }}</p>
  <p>{{ $enquiry->product }} · {{ $enquiry->product_form }} · {{ $enquiry->finish }} · {{ $enquiry->dimensions }} · {{ $enquiry->quantity }} {{ $enquiry->quantity_unit }}</p>
  <p>{{ $enquiry->destination }} {{ $enquiry->destination_port }}</p>
  <p>{{ $enquiry->project_requirements ?: $enquiry->message }}</p>
  @foreach($enquiry->attachments as $attachment)
    <p><a href="{{ route('admin.inquiries.attachments.download', [$enquiry, $attachment]) }}">{{ $attachment->original_name }}</a></p>
  @endforeach
</div>
<form method="post" action="{{ route('admin.inquiries.update', $enquiry) }}" class="card card-body mb-3">
  @csrf
  @method('PUT')
  <div class="row g-3">
    <div class="col-md-3">
      <label class="form-label">Status</label>
      <select class="form-select" name="status">
        @foreach(\App\Enums\EnquiryStatus::cases() as $status)
          <option value="{{ $status->value }}" @selected($enquiry->status === $status)>{{ $status->label() }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Quotation</label>
      <select class="form-select" name="quotation_status">
        @foreach(\App\Enums\QuotationStatus::cases() as $status)
          <option value="{{ $status->value }}" @selected($enquiry->quotation_status === $status)>{{ $status->label() }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Follow-up</label>
      <select class="form-select" name="follow_up_status">
        @foreach(\App\Enums\FollowUpStatus::cases() as $status)
          <option value="{{ $status->value }}" @selected($enquiry->follow_up_status === $status)>{{ $status->label() }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Assigned to</label>
      <select class="form-select" name="assigned_to">
        <option value="">Unassigned</option>
        @foreach($admins as $admin)
          <option value="{{ $admin->id }}" @selected($enquiry->assigned_to === $admin->id)>{{ $admin->name }}</option>
        @endforeach
      </select>
    </div>
  </div>
  <button class="btn btn-dark mt-3" type="submit">Save inquiry</button>
</form>
<form method="post" action="{{ route('admin.inquiries.notes.store', $enquiry) }}" class="card card-body mb-3">
  @csrf
  <label class="form-label" for="note">Internal note</label>
  <textarea class="form-control" id="note" name="note" rows="3" required></textarea>
  <button class="btn btn-outline-dark mt-2" type="submit">Add note</button>
  @foreach($enquiry->notes as $note)
    <p class="mt-2 mb-0"><strong>{{ $note->user?->name }}:</strong> {{ $note->note }}</p>
  @endforeach
</form>
<form method="post" action="{{ route('admin.inquiries.replies.store', $enquiry) }}" class="card card-body">
  @csrf
  <label class="form-label" for="body">Reply to buyer</label>
  <textarea class="form-control" id="body" name="body" rows="4" required>{{ old('body') }}</textarea>
  <button class="btn btn-dark mt-2" type="submit">Send reply</button>
  @foreach($enquiry->replies as $reply)
    <p class="mt-2 mb-0"><strong>{{ $reply->emailed ? 'Emailed' : 'Not emailed' }}</strong> · {{ $reply->body }}</p>
  @endforeach
</form>
@endsection
