<div class="ap-table-wrap">
  <table class="ap-table">
    <caption class="ap-sr">Sitemap updates</caption>
    <thead>
      <tr>
        <th scope="col">When</th>
        <th scope="col">Contents</th>
        <th scope="col">Why</th>
        <th scope="col">Result</th>
        <th scope="col" class="is-number">Addresses</th>
      </tr>
    </thead>
    <tbody>
      @foreach($runs as $run)
        <tr>
          <td class="is-lead"><strong class="ap-item-subject"><x-admin.time :at="$run->finished_at" clock /></strong></td>
          <td data-label="Contents">{{ $run->sitemap_group ? (\App\Enums\SitemapGroup::tryFrom($run->sitemap_group)?->label() ?? $run->sitemap_group) : 'Everything' }}</td>
          <td data-label="Why">{{ $run->startedBy() }}</td>
          <td data-label="Result">
            <x-admin.badge :tone="$run->status === 'success' ? 'good' : 'bad'">{{ $run->status === 'success' ? 'Success' : 'Failed' }}</x-admin.badge>
            @if($run->message)<span class="ap-item-note">{{ $run->message }}</span>@endif
          </td>
          <td data-label="Addresses" class="is-number">{{ $run->url_count }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
