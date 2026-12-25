@php
  $statuses = \App\Enums\EnquiryStatus::cases();
  $tabs = ['' => 'All'];
  $counts = ['' => $statusCounts->sum()];
  foreach ($statuses as $item) {
    $tabs[$item->value] = $item->label();
    $counts[$item->value] = $statusCounts[$item->value] ?? 0;
  }
  $filtered = $list->search !== '' || $status !== null || $assigned !== '';
@endphp
<x-admin.layout title="Bulk inquiries" heading="Inbox" description="Buyers asking for bulk and export quotes.">
  <x-admin.inbox-tabs />

  <div class="ap-card">
    <x-admin.filter-tabs label="Inquiry status" route="admin.inquiries.index" parameter="status" :list="$list" :current="$status?->value" :tabs="$tabs" :counts="$counts" />

    <form class="ap-filters" method="get" action="{{ route('admin.inquiries.index') }}" role="search" aria-label="Bulk inquiries">
      @if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
      <x-admin.field class="is-wide" label="Reference, buyer, company, product or destination" name="q" id="inquiry-search">
        <input class="ap-input" id="inquiry-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.field label="Assigned to" name="assigned" id="inquiry-assigned">
        <select class="ap-select" id="inquiry-assigned" name="assigned">
          <option value="">Anyone</option>
          <option value="none" @selected($assigned === 'none')>Nobody yet</option>
          @foreach($admins as $admin)
            <option value="{{ $admin->id }}" @selected($assigned === (string) $admin->id)>{{ $admin->name }}</option>
          @endforeach
        </select>
      </x-admin.field>
      <x-admin.list-options :list="$list" :sorts="['-received' => 'Newest first', 'received' => 'Oldest first', 'buyer' => 'Buyer, A to Z', '-buyer' => 'Buyer, Z to A', 'product' => 'Product, A to Z', '-product' => 'Product, Z to A']" />
      @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.inquiries.index') }}">Reset filters</a>@endif
    </form>

    <x-admin.list-summary :total="$enquiries->total()" one="inquiry" many="inquiries" />

    @if($enquiries->isEmpty())
      @if($filtered)
        <x-admin.empty icon="search" title="No inquiry matched." text="Try a shorter word or a reference number, or reset the filters." />
      @else
        <x-admin.empty icon="inboxes" title="No inquiries yet" text="Requests from the bulk and export form will appear here." />
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Bulk inquiries</caption>
          <thead>
            <tr>
              <th scope="col" class="is-check"><input type="checkbox" data-bulk-all aria-label="Select all inquiries on this page"></th>
              <x-admin.sort key="buyer" :sort="$list->sort">Buyer</x-admin.sort>
              <x-admin.sort key="product" :sort="$list->sort">Request</x-admin.sort>
              <th scope="col">Status</th>
              <th scope="col" class="ap-hide-tablet">Assigned to</th>
              <x-admin.sort key="received" :sort="$list->sort" newest-first>Received</x-admin.sort>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($enquiries as $enquiry)
              @php $reference = $enquiry->reference ?: 'Inquiry '.$enquiry->id; @endphp
              <tr>
                <td class="is-check"><input type="checkbox" name="inquiries[]" value="{{ $enquiry->id }}" form="inquiry-bulk" data-bulk-item @checked(in_array($enquiry->id, (array) old('inquiries'))) aria-label="Select {{ $reference }}"></td>
                <td class="is-lead">
                  <a class="ap-item-name" href="{{ route('admin.inquiries.show', $enquiry) }}">{{ $enquiry->name }}</a>
                  @if($enquiry->company_name)<span class="ap-item-note">{{ $enquiry->company_name }}</span>@endif
                  <span class="ap-item-note">{{ $enquiry->email }}</span>
                  <span class="ap-item-note">{{ $reference }}</span>
                </td>
                <td class="is-text">
                  <strong class="ap-item-subject">{{ $enquiry->product ?: 'No product named' }}</strong>
                  <span class="ap-item-note">{{ collect([trim($enquiry->quantity.' '.$enquiry->quantity_unit), $enquiry->destination])->filter()->implode(', to ') }}</span>
                </td>
                <td data-label="Status"><x-admin.enquiry-status :status="$enquiry->status" /></td>
                <td data-label="Assigned to" class="ap-hide-tablet">{{ $enquiry->assignee?->name ?? 'Nobody yet' }}</td>
                <td data-label="Received" class="is-date"><x-admin.time :at="$enquiry->created_at" /></td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.inquiries.show', $enquiry) }}" aria-label="Open {{ $reference }}" title="Open"><i class="bi bi-envelope-open" aria-hidden="true"></i></a>
                    <form method="post" action="{{ route('admin.inquiries.destroy', [$enquiry, ...$list->parameters]) }}" data-confirm="Delete {{ $reference }}?" data-confirm-text="The inquiry from {{ $enquiry->name }}, its notes, replies and attached files are removed. This cannot be undone." data-confirm-action="Delete inquiry">
                      @csrf
                      @method('DELETE')
                      <button class="ap-icon-btn is-danger" type="submit" aria-label="Delete {{ $reference }}" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form class="ap-bulk" id="inquiry-bulk" method="post" action="{{ route('admin.inquiries.bulk', $list->parameters) }}" data-bulk hidden>
        @csrf
        <strong aria-live="polite" data-bulk-count>0 selected</strong>
        <span class="ap-bulk-move">
          <label class="ap-sr" for="bulk-status">New status</label>
          <select class="ap-select" id="bulk-status" name="new_status">
            <option value="">Change status to</option>
            @foreach($statuses as $item)<option value="{{ $item->value }}">{{ $item->label() }}</option>@endforeach
          </select>
          <button class="ap-btn" type="submit" name="action" value="status">Change</button>
        </span>
        <button class="ap-btn ap-btn-danger" type="submit" name="action" value="delete" data-confirm="Delete the selected inquiries?" data-confirm-text="Number selected: :count. Their notes, replies and attached files are removed too. This cannot be undone." data-confirm-action="Delete">Delete</button>
        <button class="ap-btn" type="button" data-bulk-clear>Clear</button>
      </form>

      {{ $enquiries->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
