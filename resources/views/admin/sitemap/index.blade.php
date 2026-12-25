@php
  [$tone, $statusLabel] = match ($status) {
      'error' => ['bad', 'Error'],
      'warning' => ['warn', 'Warning'],
      default => ['good', 'Healthy'],
  };
  $generatedAt = is_string($manifest['last_success_at'] ?? null) && $manifest['last_success_at'] !== '' ? \Illuminate\Support\Carbon::parse($manifest['last_success_at']) : null;
  $problems = [...($manifest['validation']['errors'] ?? []), ...($manifest['validation']['warnings'] ?? [])];
@endphp
<x-admin.layout title="Sitemap" description="The list of pages Google reads. It updates itself when you change a product, page or article, so the buttons are only for when you want it done now.">
  <x-slot:actions>
    <a class="ap-btn" href="{{ route('sitemap.xml') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View sitemap</a>
    <form method="post" action="{{ route('admin.sitemap.validate') }}">
      @csrf
      <button class="ap-btn" type="submit">Check for problems</button>
    </form>
    <form method="post" action="{{ route('admin.sitemap.regenerate') }}">
      @csrf
      <button class="ap-btn ap-btn-primary" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Regenerate all</button>
    </form>
  </x-slot:actions>
  <x-admin.sitemap-tabs />

  @if(! empty($manifest['last_error']))<x-admin.alert tone="bad"><strong>The last update failed.</strong> {{ $manifest['last_error'] }}</x-admin.alert>@endif

  <div class="ap-columns">
    <div class="ap-stack">
      <x-admin.section title="Sitemap files" plain>
        <div class="ap-table-wrap">
          <table class="ap-table">
            <caption class="ap-sr">Sitemap files</caption>
            <thead>
              <tr>
                <th scope="col">Contents</th>
                <th scope="col">File</th>
                <th scope="col" class="is-number">Addresses</th>
                <th scope="col">Last changed</th>
                <th scope="col"><span class="ap-sr">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($files as $file)
                <tr>
                  <td class="is-lead"><strong class="ap-item-subject">{{ $file['label'] }}</strong></td>
                  <td data-label="File"><a href="{{ $file['url'] }}" target="_blank" rel="noopener">{{ $file['name'] }}</a></td>
                  <td data-label="Addresses" class="is-number">{{ $file['urls'] ?? $counts['total'] }}</td>
                  <td data-label="Last changed" class="is-date">
                    @if(is_string($file['lastmod']) && $file['lastmod'] !== '')<x-admin.time :at="\Illuminate\Support\Carbon::parse($file['lastmod'])" clock />@elseif($generatedAt)<x-admin.time :at="$generatedAt" clock />@else Not made yet @endif
                  </td>
                  <td>
                    @if(! empty($file['regenerate']))
                      <form class="ap-row-actions" method="post" action="{{ route('admin.sitemap.regenerate-group') }}">
                        @csrf
                        <input type="hidden" name="group" value="{{ $file['group'] }}">
                        <button class="ap-btn is-small" type="submit" aria-label="Regenerate {{ $file['label'] }}">Regenerate</button>
                      </form>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </x-admin.section>

      <x-admin.section title="Recent updates" plain>
        <x-slot:aside><a href="{{ route('admin.sitemap.history') }}">See all updates</a></x-slot:aside>
        @if($runs->isEmpty())
          <x-admin.empty icon="clock-history" title="No updates yet" text="Each update of the sitemap will be listed here." />
        @else
          @include('admin.sitemap.runs')
        @endif
      </x-admin.section>
    </div>

    <div class="ap-stack">
      <x-admin.section title="Status" plain>
        <x-slot:aside><x-admin.badge :tone="$tone">{{ $statusLabel }}</x-admin.badge></x-slot:aside>
        <dl class="ap-facts">
          <x-admin.fact label="Last update">@if($generatedAt)<x-admin.time :at="$generatedAt" clock />@else Not made yet @endif</x-admin.fact>
          <x-admin.fact label="Eligible URLs">{{ $counts['total'] }}</x-admin.fact>
          <x-admin.fact label="Products">{{ $counts['products'] }}</x-admin.fact>
          <x-admin.fact label="Categories">{{ $counts['categories'] }}</x-admin.fact>
          <x-admin.fact label="Pages">{{ $counts['pages'] }}</x-admin.fact>
          <x-admin.fact label="Articles">{{ $counts['journal'] }}</x-admin.fact>
          <x-admin.fact label="Photos">{{ $counts['images'] }}</x-admin.fact>
          <x-admin.fact label="Left out"><a href="{{ route('admin.sitemap.exclusions') }}">{{ $exclusionCount }} {{ $exclusionCount === 1 ? 'address' : 'addresses' }}</a></x-admin.fact>
        </dl>
      </x-admin.section>
      <x-admin.section title="Problems found" plain>
        @if($problems === [])
          <p class="ap-card-body">No problems are recorded. Use “Check for problems” to look at the current files again.</p>
        @else
          <ul class="ap-list">@foreach($problems as $problem)<li>{{ $problem }}</li>@endforeach</ul>
        @endif
      </x-admin.section>
      <x-admin.section title="Google Search Console" plain>
        <div class="ap-card-body ap-form">
          <p>
            @if(config('sitemap.search_console.enabled'))
              {{ $manifest['search_console']['message'] ?? 'Search Console submission is on. It does not request indexing.' }}
            @else
              Search Console submission is off. Publishing a sitemap does not request indexing.
            @endif
          </p>
          @if(filled(config('sitemap.asset_url')))<p>Image addresses use the configured image host. Verify that host in Search Console when it is a different domain.</p>@endif
        </div>
      </x-admin.section>
    </div>
  </div>
</x-admin.layout>
