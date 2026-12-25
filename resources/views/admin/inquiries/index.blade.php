@extends('admin.layout')
@section('pageTitle', 'Bulk and export inquiries')
@section('content')
@include('admin.partials.inbox-tabs')
<form method="get" class="mb-3">
  <select class="form-select" name="status" onchange="this.form.submit()">
    <option value="">All statuses</option>
    @foreach(\App\Enums\EnquiryStatus::cases() as $item)
      <option value="{{ $item->value }}" @selected($status === $item->value)>{{ $item->label() }}</option>
    @endforeach
  </select>
</form>
<div class="admin-table-wrap">
<table class="table admin-table">
  <thead><tr><th>Reference</th><th>Buyer</th><th>Product</th><th>Status</th><th>Assigned</th></tr></thead>
  <tbody>
  @forelse($enquiries as $enquiry)
    <tr>
      <td><a href="{{ route('admin.inquiries.show', $enquiry) }}">{{ $enquiry->reference ?: '#'.$enquiry->id }}</a></td>
      <td>{{ $enquiry->name }}<br>{{ $enquiry->email }}</td>
      <td>{{ $enquiry->product }}</td>
      <td>{{ $enquiry->status?->label() ?? $enquiry->status }}</td>
      <td>{{ $enquiry->assignee?->name ?: '—' }}</td>
    </tr>
  @empty
    <tr><td colspan="5">No inquiries yet.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
{{ $enquiries->links() }}
@endsection
