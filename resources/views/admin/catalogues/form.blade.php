@php
  $isEdit = $catalogue->exists;
@endphp
<x-admin.layout :title="$isEdit ? $catalogue->title : 'Add catalogue'" description="A title, an optional cover, and the PDF visitors preview and download." :breadcrumbs="['PDF catalogues' => route('admin.catalogues.index')]">
  @if($isEdit && $pdfReady)
    <x-slot:actions>
      <a class="ap-btn" href="{{ route('e-catalogue.preview', ['catalogue' => $catalogue->slug]) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View on website</a>
    </x-slot:actions>
  @endif

  <form method="post" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.catalogues.update', $catalogue) : route('admin.catalogues.store') }}" data-unsaved>
    @csrf
    @if($isEdit)@method('PUT')@endif
    <div class="ap-columns">
      <div class="ap-stack">
        <x-admin.section title="Details">
          <div class="ap-form-row">
            <x-admin.input label="Title" name="title" id="title" :value="$catalogue->title" required maxlength="120" autocomplete="off" help="Shown on the catalogue card and the preview page." />
            <x-admin.input label="Page address" name="slug" id="slug" :value="$catalogue->slug" maxlength="200" autocomplete="off" help="Leave it empty to build it from the title." />
          </div>
          <x-admin.input label="Short description" name="description" id="description" :value="$catalogue->description" rows="3" maxlength="500" help="Optional. One or two sentences, up to 500 characters." />
          <div class="ap-form-row">
            <x-admin.input label="Year or version" name="version_label" id="version_label" :value="$catalogue->version_label" maxlength="40" autocomplete="off" help="Optional, such as 2026. For your own use; visitors do not see it." />
            <x-admin.input label="Position" name="position" id="position" type="number" min="0" max="9999" :value="$catalogue->position ?? 0" help="Lower numbers appear first. The arrows in the list change this for you." />
          </div>
        </x-admin.section>
        <x-admin.section title="PDF file" :text="'Needed before the catalogue appears on the website. PDF only, up to '.$maxMegabytes.' MB.'">
          @if($isEdit && $pdfReady)
            <x-admin.alert tone="good"><strong>{{ $catalogue->pdf_original_name ?: 'PDF ready' }}</strong> @if($catalogue->pdfSizeLabel())({{ $catalogue->pdfSizeLabel() }})@endif is on the website.</x-admin.alert>
          @elseif($isEdit && filled($catalogue->pdf_original_name))
            <x-admin.alert tone="bad"><strong>{{ $catalogue->pdf_original_name }}</strong> is missing from the server. Upload it again. Visitors will not see this catalogue until the file is saved.</x-admin.alert>
          @endif
          <x-admin.input type="file" :label="$isEdit && $pdfReady ? 'Replace the PDF' : 'Choose a PDF'" name="pdf" id="pdf" accept="application/pdf,.pdf" :required="! ($isEdit && $pdfReady)" :help="$isEdit && $pdfReady ? 'Leave this empty to keep the current PDF.' : null" />
        </x-admin.section>
      </div>
      <div class="ap-stack ap-aside">
        <x-admin.section title="Cover photo" text="Optional. A tall photo fits the public card best.">
          <x-admin.photo-field :label="$catalogue->cover_path ? 'Replace the photo' : 'Choose a photo'" name="cover" :current="$catalogue->cover_path" shape="portrait" help="JPG, PNG or WebP, up to 5 MB." remove="remove_cover" remove-label="Remove the current photo" />
        </x-admin.section>
      </div>
    </div>
    <x-admin.save-bar :label="$isEdit ? 'Save catalogue' : 'Add catalogue'" :cancel="route('admin.catalogues.index')" />
  </form>
</x-admin.layout>
