<x-admin.layout title="Sitemap history" heading="Sitemap" description="Every time the sitemap was updated, and whether it worked." :breadcrumbs="['Sitemap' => route('admin.sitemap.index')]">
  <x-admin.sitemap-tabs />
  <div class="ap-card">
    <x-admin.filter-tabs label="Result" route="admin.sitemap.history" parameter="result" :list="$list" :current="$result" :tabs="['' => 'All', 'success' => 'Success', 'failed' => 'Failed']" :counts="$counts" />
    <form class="ap-filters" method="get" action="{{ route('admin.sitemap.history') }}" aria-label="Updates">
      @if($result !== '')<input type="hidden" name="result" value="{{ $result }}">@endif
      <x-admin.field label="Order" name="sort" id="history-sort">
        <select class="ap-select" id="history-sort" name="sort">
          <option value="-finished" @selected($list->sort === '-finished')>Newest first</option>
          <option value="finished" @selected($list->sort === 'finished')>Oldest first</option>
        </select>
      </x-admin.field>
      <x-admin.field class="is-narrow" label="Per page" name="per_page" id="history-per-page">
        <select class="ap-select" id="history-per-page" name="per_page">
          @foreach($list::PAGE_SIZES as $size)<option value="{{ $size }}" @selected($list->perPage === $size)>{{ $size }}</option>@endforeach
        </select>
      </x-admin.field>
      <button class="ap-btn" type="submit">Apply</button>
      @if($result !== '')<a class="ap-btn ap-btn-quiet" href="{{ route('admin.sitemap.history') }}">Reset filters</a>@endif
    </form>
    <x-admin.list-summary :total="$runs->total()" one="update" many="updates" :selectable="false" />
    @if($runs->isEmpty())
      <x-admin.empty icon="clock-history" :title="$result === '' ? 'No sitemap updates yet.' : 'No update matched.'" text="Each update of the sitemap will be listed here." />
    @else
      @include('admin.sitemap.runs')
      {{ $runs->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
