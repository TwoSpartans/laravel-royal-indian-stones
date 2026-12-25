<x-admin.layout title="Messages" heading="Inbox" description="Messages sent from the contact form on your website.">
  <x-admin.inbox-tabs />

  <div class="ap-card">
    <x-admin.filter-tabs label="Message state" route="admin.enquiries" parameter="state" :list="$list" :current="$state" :tabs="['' => 'All', 'new' => 'New', 'handled' => 'Handled']" :counts="$stateCounts" />

    <form class="ap-filters" method="get" action="{{ route('admin.enquiries') }}" role="search" aria-label="Messages">
      @if($state !== '')<input type="hidden" name="state" value="{{ $state }}">@endif
      <x-admin.field class="is-wide" label="Name, email, subject or words in the message" name="q" id="message-search">
        <input class="ap-input" id="message-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.list-options :list="$list" :sorts="['-received' => 'Newest first', 'received' => 'Oldest first', 'name' => 'Name, A to Z', '-name' => 'Name, Z to A']" />
      @if($list->search !== '' || $state !== '')<a class="ap-btn ap-btn-quiet" href="{{ route('admin.enquiries') }}">Reset filters</a>@endif
    </form>

    <x-admin.list-summary :total="$enquiries->total()" one="message" many="messages" />

    @if($enquiries->isEmpty())
      @if($list->search !== '' || $state !== '')
        <x-admin.empty icon="search" title="No message matched." text="Try a shorter word or an email address, or reset the filters." />
      @else
        <x-admin.empty icon="inbox" title="No messages yet" text="Messages from the contact form will appear here." />
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Messages</caption>
          <thead>
            <tr>
              <th scope="col" class="is-check"><input type="checkbox" data-bulk-all aria-label="Select all messages on this page"></th>
              <x-admin.sort key="name" :sort="$list->sort">From</x-admin.sort>
              <th scope="col">Message</th>
              <th scope="col">State</th>
              <x-admin.sort key="received" :sort="$list->sort" newest-first>Received</x-admin.sort>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($enquiries as $enquiry)
              @php $isNew = $enquiry->status === \App\Enums\EnquiryStatus::New; @endphp
              <tr>
                <td class="is-check"><input type="checkbox" name="messages[]" value="{{ $enquiry->id }}" form="message-bulk" data-bulk-item aria-label="Select the message from {{ $enquiry->name }}"></td>
                <td class="is-lead">
                  <a class="ap-item-name" href="{{ route('admin.enquiries.show', $enquiry) }}">{{ $enquiry->name }}</a>
                  <span class="ap-item-note">{{ $enquiry->email }}</span>
                </td>
                <td class="is-text">
                  <strong class="ap-item-subject">{{ $enquiry->subject }}</strong>
                  <span class="ap-item-note">{{ \Illuminate\Support\Str::limit($enquiry->message, 110) }}</span>
                </td>
                <td data-label="State"><x-admin.badge :tone="$isNew ? 'warn' : null">{{ $isNew ? 'New' : 'Handled' }}</x-admin.badge></td>
                <td data-label="Received" class="is-date"><x-admin.time :at="$enquiry->created_at" /></td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.enquiries.show', $enquiry) }}" aria-label="Open the message from {{ $enquiry->name }}" title="Open"><i class="bi bi-envelope-open" aria-hidden="true"></i></a>
                    <form method="post" action="{{ route('admin.enquiries.destroy', [$enquiry, ...$list->parameters]) }}" data-confirm="Delete the message from {{ $enquiry->name }}?" data-confirm-text="The message and the sender's details are removed. This cannot be undone." data-confirm-action="Delete message">
                      @csrf
                      @method('DELETE')
                      <button class="ap-icon-btn is-danger" type="submit" aria-label="Delete the message from {{ $enquiry->name }}" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form class="ap-bulk" id="message-bulk" method="post" action="{{ route('admin.enquiries.bulk', $list->parameters) }}" data-bulk hidden>
        @csrf
        <strong aria-live="polite" data-bulk-count>0 selected</strong>
        <button class="ap-btn" type="submit" name="action" value="handled">Mark handled</button>
        <button class="ap-btn" type="submit" name="action" value="new">Mark new</button>
        <button class="ap-btn ap-btn-danger" type="submit" name="action" value="delete" data-confirm="Delete the selected messages?" data-confirm-text="Number selected: :count. The messages and the senders' details are removed. This cannot be undone." data-confirm-action="Delete">Delete</button>
        <button class="ap-btn" type="button" data-bulk-clear>Clear</button>
      </form>

      {{ $enquiries->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
