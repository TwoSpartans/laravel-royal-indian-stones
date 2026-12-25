<x-admin.layout title="Newsletter" description="Email addresses people gave you on the website.">
  <x-slot:actions>
    <p class="ap-help" role="status" data-copy-note></p>
    <a class="ap-btn" href="{{ route('admin.newsletter.addresses') }}" data-copy-list="All addresses copied."><i class="bi bi-clipboard" aria-hidden="true"></i> Copy all addresses</a>
  </x-slot:actions>

  <x-admin.alert>
    Put this link at the end of every newsletter you send: <a href="{{ route('newsletter.unsubscribe') }}">{{ route('newsletter.unsubscribe') }}</a>
    <p>People who unsubscribe leave this list, so copy the addresses again before each mailing.</p>
  </x-admin.alert>

  <div class="ap-card">
    <form class="ap-filters" method="get" action="{{ route('admin.newsletter') }}" role="search" aria-label="Subscribers">
      <x-admin.field class="is-wide" label="Email address" name="q" id="subscriber-search">
        <input class="ap-input" id="subscriber-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.list-options :list="$list" :sorts="['-joined' => 'Newest first', 'joined' => 'Oldest first', 'email' => 'Email, A to Z', '-email' => 'Email, Z to A']" />
      @if($list->search !== '')<a class="ap-btn ap-btn-quiet" href="{{ route('admin.newsletter') }}">Reset filters</a>@endif
    </form>

    <x-admin.list-summary :total="$subscribers->total()" one="subscriber" many="subscribers" :selectable="false" />

    @if($subscribers->isEmpty())
      @if($list->search !== '')
        <x-admin.empty icon="search" title="No address matched." text="Try part of the address, such as the name before the @ sign." />
      @else
        <x-admin.empty icon="envelope-paper" title="No subscribers yet" text="Addresses from the newsletter form on your website will appear here." />
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Subscribers</caption>
          <thead>
            <tr>
              <x-admin.sort key="email" :sort="$list->sort">Email address</x-admin.sort>
              <x-admin.sort key="joined" :sort="$list->sort" newest-first>Joined</x-admin.sort>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($subscribers as $subscriber)
              <tr>
                <td class="is-lead"><strong class="ap-item-subject">{{ $subscriber->email }}</strong></td>
                <td data-label="Joined" class="is-date"><x-admin.time :at="$subscriber->created_at" /></td>
                <td>
                  <div class="ap-row-actions">
                    <x-admin.delete :action="route('admin.newsletter.destroy', [$subscriber, ...$list->parameters])" :label="'Delete '.$subscriber->email" :title="'Delete '.$subscriber->email.'?'" text="This address will no longer be on your mailing list. This cannot be undone." confirm="Delete address" />
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      {{ $subscribers->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
