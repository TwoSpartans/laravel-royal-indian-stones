<nav class="outreach-tabs mb-4" aria-label="Inbox">
  <a href="{{ route('admin.enquiries') }}" @if(request()->routeIs('admin.enquiries')) aria-current="page" @endif>Messages</a>
  <a href="{{ route('admin.inquiries.index') }}" @if(request()->routeIs('admin.inquiries.*')) aria-current="page" @endif>Bulk inquiries</a>
</nav>
