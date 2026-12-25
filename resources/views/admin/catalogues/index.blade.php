<x-admin.layout title="PDF catalogues" description="Visitors preview and download these on the e-catalogue page, in this order.">
  <x-slot:actions>
    <a class="ap-btn" href="{{ route('e-catalogue') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View e-catalogue</a>
    <a class="ap-btn ap-btn-primary" href="{{ route('admin.catalogues.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add catalogue</a>
  </x-slot:actions>

  <div class="ap-card">
    @if($catalogues->isEmpty())
      <x-admin.empty icon="file-earmark-pdf" title="No catalogues yet" text="Add a title and a PDF. The catalogue appears on the website once the file is saved.">
        <a class="ap-btn ap-btn-primary" href="{{ route('admin.catalogues.create') }}">Add catalogue</a>
      </x-admin.empty>
    @else
      <x-admin.list-summary :total="$catalogues->count()" one="catalogue" many="catalogues" :selectable="false" />
      <div class="ap-table-wrap">
        <table class="ap-table">
          <caption class="ap-sr">PDF catalogues</caption>
          <thead>
            <tr>
              <th scope="col">Catalogue</th>
              <th scope="col">PDF file</th>
              <th scope="col">On the website</th>
              <th scope="col">Order</th>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($catalogues as $catalogue)
              @php $pdfReady = $catalogue->pdfFileExists(); @endphp
              <tr>
                <td>
                  <div class="ap-item">
                    <span class="ap-item-photo">
                      @if($catalogue->cover_path)
                        <x-picture :src="$catalogue->cover_path" alt="" sizes="52px" loading="lazy" />
                      @else
                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                      @endif
                    </span>
                    <span>
                      <a class="ap-item-name" href="{{ route('admin.catalogues.edit', $catalogue) }}">{{ $catalogue->title }}</a>
                      @if($catalogue->version_label)<span class="ap-item-note">{{ $catalogue->version_label }}</span>@endif
                    </span>
                  </div>
                </td>
                <td class="is-text" data-label="PDF file">
                  {{ $catalogue->pdf_original_name ?: ($pdfReady ? 'PDF ready' : 'No PDF') }}
                  @if($pdfReady && $catalogue->pdfSizeLabel())<span class="ap-item-note">{{ $catalogue->pdfSizeLabel() }}</span>@endif
                </td>
                <td data-label="On the website">
                  @if($pdfReady)
                    <x-admin.badge tone="good">Shown</x-admin.badge>
                  @elseif(filled($catalogue->pdf_original_name))
                    <x-admin.badge tone="bad">File missing</x-admin.badge>
                  @else
                    <x-admin.badge>Hidden</x-admin.badge>
                  @endif
                </td>
                <td data-label="Order"><x-admin.move :action="route('admin.catalogues.reorder')" :id="$catalogue->id" :name="$catalogue->title" :first="$loop->first" :last="$loop->last" /></td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ route('admin.catalogues.edit', $catalogue) }}" aria-label="Edit {{ $catalogue->title }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    @if($pdfReady)
                      <a class="ap-icon-btn" href="{{ route('e-catalogue.preview', ['catalogue' => $catalogue->slug]) }}" target="_blank" rel="noopener" aria-label="View {{ $catalogue->title }} on the website, opens a new tab" title="View on website"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                    <x-admin.delete :action="route('admin.catalogues.destroy', $catalogue)" :label="'Delete '.$catalogue->title" :title="'Delete '.$catalogue->title.'?'" text="Its PDF and cover are removed from the website. This cannot be undone." confirm="Delete catalogue" />
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</x-admin.layout>
