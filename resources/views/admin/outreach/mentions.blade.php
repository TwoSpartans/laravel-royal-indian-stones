@php $filtered = $list->search !== '' || $status !== ''; @endphp
<x-admin.layout title="Mentions" heading="Outreach" description="Pitches to a person or publication that already has readers: who you contacted, the page you offered, and where it was published.">
  <x-admin.outreach-tabs />

  <div class="ap-columns">
    <div class="ap-card">
      <x-admin.filter-tabs label="Status" route="admin.outreach.mentions.index" parameter="status" :list="$list" :current="$status" :tabs="['' => 'All', ...$statuses]" :counts="$counts" />
      <form class="ap-filters" method="get" action="{{ route('admin.outreach.mentions.index') }}" role="search" aria-label="Mentions">
        @if($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
        <x-admin.field class="is-wide" label="Name, page or note" name="q" id="mention-search">
          <input class="ap-input" id="mention-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
        </x-admin.field>
        <x-admin.list-options :list="$list" :sorts="['-changed' => 'Last changed first', 'changed' => 'Last changed last', 'name' => 'Name, A to Z', '-name' => 'Name, Z to A']" />
        @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.outreach.mentions.index') }}">Reset filters</a>@endif
      </form>
      <x-admin.list-summary :total="$mentions->total()" one="mention" many="mentions" :selectable="false" />
      @if($mentions->isEmpty())
        @if($filtered)
          <x-admin.empty icon="search" title="No mention matched." text="Try a shorter word, or reset the filters." />
        @else
          <x-admin.empty icon="megaphone" title="No mentions yet" text="Start with one architect, importer, or trade editor." />
        @endif
      @else
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Mentions</caption>
            <thead>
              <tr>
                <x-admin.sort key="name" :sort="$list->sort">Who</x-admin.sort>
                <th scope="col">Pages</th>
                <th scope="col">Status</th>
                <x-admin.sort key="changed" :sort="$list->sort" newest-first class="ap-hide-tablet">Last changed</x-admin.sort>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($mentions as $mention)
                <tr @if($editing?->is($mention)) aria-current="true" @endif>
                  <td class="is-lead">
                    <a class="ap-item-name" href="{{ route('admin.outreach.mentions.index', [...$list->parameters, 'edit' => $mention->id]) }}#edit">{{ $mention->publication }}</a>
                    @if($mention->contact_name)<span class="ap-item-note">{{ $mention->contact_name }}</span>@endif
                    @if($mention->note)<span class="ap-item-note">{{ \Illuminate\Support\Str::limit($mention->note, 110) }}</span>@endif
                  </td>
                  <td class="is-text">
                    @if($mention->offered_url)<span class="ap-item-note">Offered <a href="{{ str_starts_with($mention->offered_url, '/') ? url($mention->offered_url) : $mention->offered_url }}" rel="noopener noreferrer" target="_blank">{{ $mention->offered_url }}</a></span>@endif
                    @if($mention->published_url)<span class="ap-item-note">Published <a href="{{ $mention->published_url }}" rel="noopener noreferrer" target="_blank">{{ $mention->published_url }}</a></span>@endif
                  </td>
                  <td data-label="Status"><x-admin.badge :tone="['to_contact' => 'warn', 'sent' => 'info', 'published' => 'good', 'passed' => null][$mention->status->value]">{{ $mention->status->label() }}</x-admin.badge></td>
                  <td data-label="Last changed" class="is-date ap-hide-tablet"><x-admin.time :at="$mention->updated_at" /></td>
                  <td>
                    <div class="ap-row-actions">
                      <a class="ap-icon-btn" href="{{ route('admin.outreach.mentions.index', [...$list->parameters, 'edit' => $mention->id]) }}#edit" aria-label="Edit {{ $mention->publication }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      <x-admin.delete :action="route('admin.outreach.mentions.destroy', [$mention, ...$list->parameters])" :label="'Delete '.$mention->publication" :title="'Delete the mention for '.$mention->publication.'?'" confirm="Delete mention" />
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        {{ $mentions->links('admin.partials.pagination') }}
      @endif
    </div>

    <x-admin.section class="ap-aside" id="edit" :title="$editing ? 'Edit mention' : 'Add mention'" plain>
      <form class="ap-card-body ap-form" method="post" action="{{ $editing ? route('admin.outreach.mentions.update', [$editing, ...$list->parameters]) : route('admin.outreach.mentions.store', $list->parameters) }}" data-unsaved>
        @csrf
        @if($editing)@method('PUT')@endif
        <x-admin.input label="Person or publication" name="publication" id="publication" :value="$editing?->publication" required maxlength="160" autocomplete="off" />
        <x-admin.input label="Contact name" name="contact_name" id="contact_name" :value="$editing?->contact_name" maxlength="120" autocomplete="off" />
        <x-admin.select label="Status" name="status" id="status" :options="$statuses" :value="$editing?->status->value ?? 'to_contact'" required />
        <x-admin.input label="Page offered" name="offered_url" id="offered_url" :value="$editing?->offered_url" maxlength="255" autocomplete="off" help="A page on your website, such as /sandstone." />
        <x-admin.input label="Published address" name="published_url" id="published_url" :value="$editing?->published_url" maxlength="255" autocomplete="off" help="The full address, starting with https://. Needed once it is published." />
        <x-admin.input label="Note" name="note" id="note" :value="$editing?->note" rows="3" maxlength="2000" />
        <x-admin.form-actions :label="$editing ? 'Save mention' : 'Add mention'" :cancel="$editing ? route('admin.outreach.mentions.index', $list->parameters) : null" />
      </form>
    </x-admin.section>
  </div>
</x-admin.layout>
