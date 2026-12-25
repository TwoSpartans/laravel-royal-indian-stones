@php $filtered = $list->search !== '' || $intent !== ''; @endphp
<x-admin.layout title="Topics" heading="Outreach" description="The words buyers type into Google, each matched to the one page on your website that should answer it.">
  <x-slot:actions>
    <a class="ap-btn" href="https://search.google.com/search-console" rel="noopener noreferrer" target="_blank"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Search Console</a>
  </x-slot:actions>
  <x-admin.outreach-tabs />

  <div class="ap-columns">
    <div class="ap-card">
      <x-admin.filter-tabs label="Intent" route="admin.outreach.topics.index" parameter="intent" :list="$list" :current="$intent" :tabs="['' => 'All', ...$intents]" :counts="$counts" />
      <form class="ap-filters" method="get" action="{{ route('admin.outreach.topics.index') }}" role="search" aria-label="Topics">
        @if($intent !== '')<input type="hidden" name="intent" value="{{ $intent }}">@endif
        <x-admin.field class="is-wide" label="Phrase, country, page or note" name="q" id="topic-search">
          <input class="ap-input" id="topic-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
        </x-admin.field>
        <x-admin.list-options :list="$list" :sorts="['phrase' => 'Phrase, A to Z', '-phrase' => 'Phrase, Z to A', '-changed' => 'Last changed first', 'changed' => 'Last changed last']" />
        @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.outreach.topics.index') }}">Reset filters</a>@endif
      </form>
      <x-admin.list-summary :total="$topics->total()" one="topic" many="topics" :selectable="false" />
      @if($topics->isEmpty())
        @if($filtered)
          <x-admin.empty icon="search" title="No topic matched." text="Try a shorter word, or reset the filters." />
        @else
          <x-admin.empty icon="chat-square-quote" title="No topics yet" text="Add a phrase this site should answer, and the page that answers it." />
        @endif
      @else
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Topics</caption>
            <thead>
              <tr>
                <x-admin.sort key="phrase" :sort="$list->sort">Phrase</x-admin.sort>
                <th scope="col">Buyer wants to</th>
                <th scope="col">Page that answers it</th>
                <th scope="col">Country</th>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($topics as $topic)
                <tr @if($editing?->is($topic)) aria-current="true" @endif>
                  <td class="is-lead">
                    <a class="ap-item-name" href="{{ route('admin.outreach.topics.index', [...$list->parameters, 'edit' => $topic->id]) }}#edit">{{ $topic->phrase }}</a>
                    @if($topic->note)<span class="ap-item-note">{{ \Illuminate\Support\Str::limit($topic->note, 110) }}</span>@endif
                  </td>
                  <td data-label="Buyer wants to"><x-admin.badge>{{ $topic->intent->label() }}</x-admin.badge></td>
                  <td data-label="Page that answers it">
                    @if($topic->target_url)
                      <a href="{{ str_starts_with($topic->target_url, '/') ? url($topic->target_url) : $topic->target_url }}" rel="noopener noreferrer" target="_blank">{{ $topic->target_url }}</a>
                    @else
                      <x-admin.badge tone="warn">No page yet</x-admin.badge>
                    @endif
                  </td>
                  <td data-label="Country">{{ $topic->country ?: 'Any' }}</td>
                  <td>
                    <div class="ap-row-actions">
                      <a class="ap-icon-btn" href="{{ route('admin.outreach.topics.index', [...$list->parameters, 'edit' => $topic->id]) }}#edit" aria-label="Edit {{ $topic->phrase }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      <x-admin.delete :action="route('admin.outreach.topics.destroy', [$topic, ...$list->parameters])" :label="'Delete '.$topic->phrase" :title="'Delete “'.$topic->phrase.'”?'" confirm="Delete topic" />
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        {{ $topics->links('admin.partials.pagination') }}
      @endif
    </div>

    <x-admin.section class="ap-aside" id="edit" :title="$editing ? 'Edit topic' : 'Add topic'" plain>
      <form class="ap-card-body ap-form" method="post" action="{{ $editing ? route('admin.outreach.topics.update', [$editing, ...$list->parameters]) : route('admin.outreach.topics.store', $list->parameters) }}" data-unsaved>
        @csrf
        @if($editing)@method('PUT')@endif
        <x-admin.input label="Phrase" name="phrase" id="phrase" :value="$editing?->phrase" required maxlength="160" autocomplete="off" help="Exactly what a buyer types." />
        <x-admin.select label="Buyer wants to" name="intent" id="intent" :options="$intents" :value="$editing?->intent->value ?? 'buy'" required />
        <x-admin.input label="Page that answers it" name="target_url" id="target_url" :value="$editing?->target_url" maxlength="255" autocomplete="off" help="A page on your website, such as /sandstone." />
        <x-admin.input label="Country" name="country" id="country" :value="$editing?->country" maxlength="80" autocomplete="off" />
        <x-admin.input label="Note" name="note" id="topic-note" :value="$editing?->note" rows="3" maxlength="2000" />
        <x-admin.form-actions :label="$editing ? 'Save topic' : 'Add topic'" :cancel="$editing ? route('admin.outreach.topics.index', $list->parameters) : null" />
      </form>
    </x-admin.section>
  </div>
</x-admin.layout>
