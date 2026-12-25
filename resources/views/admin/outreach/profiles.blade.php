@php $filtered = $list->search !== '' || $kind !== ''; @endphp
<x-admin.layout title="Profiles" heading="Outreach" description="Your pages on other websites, such as Google Business Profile, LinkedIn and trade directories. Note what is missing, then check them again.">
  <x-admin.outreach-tabs />

  <div class="ap-columns">
    <div class="ap-card">
      <x-admin.filter-tabs label="Kind" route="admin.outreach.profiles.index" parameter="kind" :list="$list" :current="$kind" :tabs="['' => 'All', ...$kinds]" :counts="$counts" />
      <form class="ap-filters" method="get" action="{{ route('admin.outreach.profiles.index') }}" role="search" aria-label="Profiles">
        @if($kind !== '')<input type="hidden" name="kind" value="{{ $kind }}">@endif
        <x-admin.field class="is-wide" label="Name, address or note" name="q" id="profile-search">
          <input class="ap-input" id="profile-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
        </x-admin.field>
        <x-admin.list-options :list="$list" :sorts="['name' => 'Name, A to Z', '-name' => 'Name, Z to A', 'checked' => 'Checked longest ago', '-checked' => 'Checked most recently']" />
        @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.outreach.profiles.index') }}">Reset filters</a>@endif
      </form>
      <x-admin.list-summary :total="$profiles->total()" one="profile" many="profiles" :selectable="false" />
      @if($profiles->isEmpty())
        @if($filtered)
          <x-admin.empty icon="search" title="No profile matched." text="Try a shorter word, or reset the filters." />
        @else
          <x-admin.empty icon="person-badge" title="No profiles yet" text="Add Google Business Profile first, using the same Jodhpur address as this site." />
        @endif
      @else
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Profiles</caption>
            <thead>
              <tr>
                <x-admin.sort key="name" :sort="$list->sort">Profile</x-admin.sort>
                <th scope="col">What is missing</th>
                <x-admin.sort key="checked" :sort="$list->sort">Last checked</x-admin.sort>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($profiles as $profile)
                <tr @if($editing?->is($profile)) aria-current="true" @endif>
                  <td class="is-lead">
                    <a class="ap-item-name" href="{{ route('admin.outreach.profiles.index', [...$list->parameters, 'edit' => $profile->id]) }}#edit">{{ $profile->name }}</a>
                    <span class="ap-item-note">{{ $profile->kind->label() }}</span>
                  </td>
                  <td class="is-text" data-label="What is missing">{{ $profile->gap ?: 'Nothing noted' }}</td>
                  <td data-label="Last checked" class="is-date">{{ $profile->last_checked_on?->format('j M Y') ?? 'Not checked yet' }}</td>
                  <td>
                    <div class="ap-row-actions">
                      <a class="ap-icon-btn" href="{{ route('admin.outreach.profiles.index', [...$list->parameters, 'edit' => $profile->id]) }}#edit" aria-label="Edit {{ $profile->name }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      <a class="ap-icon-btn" href="{{ $profile->url }}" target="_blank" rel="noopener noreferrer" aria-label="Open {{ $profile->name }}, opens a new tab" title="Open profile"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                      <x-admin.delete :action="route('admin.outreach.profiles.destroy', [$profile, ...$list->parameters])" :label="'Delete '.$profile->name" :title="'Delete '.$profile->name.'?'" text="Only this note is deleted. The profile itself stays where it is. This cannot be undone." confirm="Delete profile" />
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        {{ $profiles->links('admin.partials.pagination') }}
      @endif
    </div>

    <x-admin.section class="ap-aside" id="edit" :title="$editing ? 'Edit profile' : 'Add profile'" plain>
      <form class="ap-card-body ap-form" method="post" action="{{ $editing ? route('admin.outreach.profiles.update', [$editing, ...$list->parameters]) : route('admin.outreach.profiles.store', $list->parameters) }}" data-unsaved>
        @csrf
        @if($editing)@method('PUT')@endif
        <x-admin.input label="Name" name="name" id="profile-name" :value="$editing?->name" required maxlength="160" autocomplete="off" />
        <x-admin.input label="Address" name="url" id="profile-url" type="url" :value="$editing?->url" required maxlength="255" autocomplete="off" help="The full address, starting with https://." />
        <x-admin.select label="Kind" name="kind" id="profile-kind" :options="$kinds" :value="$editing?->kind->value ?? 'company_profile'" required />
        <x-admin.input label="Last checked" name="last_checked_on" id="last_checked_on" type="date" :value="$editing?->last_checked_on?->toDateString()" />
        <x-admin.input label="What is missing" name="gap" id="gap" :value="$editing?->gap" rows="3" maxlength="2000" />
        <x-admin.form-actions :label="$editing ? 'Save profile' : 'Add profile'" :cancel="$editing ? route('admin.outreach.profiles.index', $list->parameters) : null" />
      </form>
    </x-admin.section>
  </div>
</x-admin.layout>
