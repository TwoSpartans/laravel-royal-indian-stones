@php $filtered = $list->search !== '' || $group !== ''; @endphp
<x-admin.layout title="Left out of the sitemap" heading="Sitemap" description="Addresses and photos that are not in the sitemap, and the reason for each." :breadcrumbs="['Sitemap' => route('admin.sitemap.index')]">
  <x-admin.sitemap-tabs />
  <div class="ap-card">
    <x-admin.filter-tabs label="Contents" route="admin.sitemap.exclusions" parameter="group" :list="$list" :current="$group" :tabs="['' => 'All', ...collect(\App\Enums\SitemapGroup::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])]" :counts="$counts" />
    <form class="ap-filters" method="get" action="{{ route('admin.sitemap.exclusions') }}" role="search" aria-label="Addresses left out">
      @if($group !== '')<input type="hidden" name="group" value="{{ $group }}">@endif
      <x-admin.field class="is-wide" label="Address or reason" name="q" id="exclusion-search">
        <input class="ap-input" id="exclusion-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.list-options :list="$list" :sorts="['group' => 'Contents, A to Z', '-group' => 'Contents, Z to A', 'address' => 'Address, A to Z', '-address' => 'Address, Z to A']" />
      @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.sitemap.exclusions') }}">Reset filters</a>@endif
    </form>
    <x-admin.list-summary :total="$exclusions->total()" one="address" many="addresses" :selectable="false" />
    @if($exclusions->isEmpty())
      @if($filtered)
        <x-admin.empty icon="search" title="No address matched." text="Try a shorter word, or reset the filters." />
      @else
        <x-admin.empty icon="check-circle" title="Nothing is left out" text="Every public page and photo is in the sitemap." />
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">Addresses left out</caption>
          <thead>
            <tr>
              <x-admin.sort key="address" :sort="$list->sort">Address</x-admin.sort>
              <x-admin.sort key="group" :sort="$list->sort">Contents</x-admin.sort>
              <th scope="col">Reason</th>
            </tr>
          </thead>
          <tbody>
            @foreach($exclusions as $exclusion)
              <tr>
                <td class="is-text is-long">
                  @if(str_starts_with($exclusion->loc, 'http'))
                    <a href="{{ $exclusion->loc }}" target="_blank" rel="noopener">{{ $exclusion->loc }}</a>
                  @else
                    {{ $exclusion->loc }}
                  @endif
                </td>
                <td data-label="Contents">{{ \App\Enums\SitemapGroup::tryFrom($exclusion->sitemap_group)?->label() ?? $exclusion->sitemap_group }}</td>
                <td class="is-text" data-label="Reason">{{ $exclusion->reason }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      {{ $exclusions->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
