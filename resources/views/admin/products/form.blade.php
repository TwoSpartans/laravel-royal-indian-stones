@php
  $isEdit = $product->exists;
  $published = (string) old('is_published', $product->is_published ? '1' : '0') === '1';
  $removedIds = array_map(intval(...), (array) old('remove_images', []));
  if (session()->hasOldInput()) {
      $specRows = collect(old('specs', []))->map(fn ($spec) => ['label' => $spec['label'] ?? '', 'value' => $spec['value'] ?? ''])->values();
  } else {
      $specRows = $product->specs
          ->reject(fn ($spec) => in_array(mb_strtolower(trim($spec->label)), \App\Models\Product::OWN_FIELD_LABELS, true))
          ->map(fn ($spec) => ['label' => $spec->label === 'Color' ? 'Colour' : $spec->label, 'value' => $spec->value])->values();
  }
  if ($specRows->isEmpty()) {
      $specRows = collect([['label' => '', 'value' => ''], ['label' => '', 'value' => '']]);
  }
  $images = $isEdit ? $product->images : collect();
  $sections = ['basics' => 'Basics', 'photos' => 'Photos', 'specifications' => 'Specifications', 'story' => 'Story', 'search' => 'Search'];
  $errorTabs = [
      'photos' => 'photos', 'existing_images' => 'photos', 'remove_images' => 'photos', 'photo_alts' => 'photos',
      'specs' => 'specifications', 'thickness' => 'specifications', 'density' => 'specifications', 'water_absorption' => 'specifications',
      'compressive_strength' => 'specifications', 'slip_result' => 'specifications', 'test_standard' => 'specifications', 'test_date' => 'specifications', 'data_sheet_file' => 'specifications',
      'summary' => 'story', 'detail' => 'story', 'application' => 'story',
      'meta_title' => 'search', 'meta_description' => 'search',
  ];
  $tabsWithErrors = collect($errors->keys())->map(fn (string $key): string => $errorTabs[explode('.', $key)[0]] ?? 'basics')->unique();
  $openSection = $tabsWithErrors->first() ?? 'basics';
  [$saveMode, $saveLabel, $saveIcon] = match (true) {
      $errors->any() => ['error', 'Check the highlighted fields', 'exclamation-circle'],
      ! $isEdit => ['fresh', 'Not saved', 'circle'],
      default => ['saved', 'All changes saved', 'check-circle'],
  };
  $stoneName = old('name', $product->name) ?: 'New stone';
  $selectedCategoryId = (int) old('category_id', $product->category_id);
  $materialName = $categories->firstWhere('id', $selectedCategoryId)?->name;
  $hasMaterialTemplate = is_string($materialName) && array_key_exists($materialName, $specTemplates);
  $materialButtonLabel = match (true) {
      $hasMaterialTemplate => 'Add '.$materialName.' labels',
      is_string($materialName) && $materialName !== '' => 'No suggested labels for '.$materialName,
      default => 'Select a material first',
  };
  $checks = [
      'name' => ['name', 'Name'],
      'category' => ['category_id', 'Material'],
      'photos' => ['photos', 'At least one photo'],
      'alts' => ['photos', 'Words describing each photo'],
      'specs' => ['specifications', 'A specification'],
      'summary' => ['summary', 'Summary'],
      'title' => ['meta_title', 'Page title'],
      'description' => ['meta_description', 'Page description'],
  ];
@endphp
<x-admin.layout :title="$isEdit ? $product->name : 'Add product'" description="Save keeps the changes in every tab together." :breadcrumbs="['Products' => route('admin.products.index')]">
  @push('head')
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,560&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/admin-editors.css') }}?v=1" rel="stylesheet">
    <script>
    document.documentElement.classList.add('has-panels');
    @if(! $errors->any())
    (function () {
      var hash = location.hash.slice(1);
      if (@json(array_keys($sections)).indexOf(hash) !== -1) document.documentElement.dataset.panel = hash;
    })();
    @endif
    </script>
  @endpush

  <x-slot:actions>
    <button class="ap-btn" type="button" data-open-preview><i class="bi bi-eye" aria-hidden="true"></i> Preview</button>
    @if($isEdit)
      @if($product->is_published)<a class="ap-btn" href="{{ url('/'.$product->slug) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View on website</a>@endif
      <form method="post" action="{{ route('admin.products.duplicate', $product) }}" data-confirm="Copy {{ $product->name }}?" data-confirm-text="A hidden copy is made and opened. The original does not change. Save first if you have changes here." data-confirm-action="Make a copy" data-confirm-safe>
        @csrf
        <button class="ap-btn" type="submit"><i class="bi bi-files" aria-hidden="true"></i> Duplicate</button>
      </form>
      <form method="post" action="{{ route('admin.products.destroy', $product) }}" data-delete-form data-confirm="Delete {{ $product->name }}?" data-confirm-text="It will leave the catalogue and its page will stop working. Photographs that no other stone uses are removed too. This cannot be undone." data-confirm-action="Delete stone">
        @csrf
        @method('DELETE')
        <button class="ap-btn ap-btn-remove" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Delete</button>
      </form>
    @endif
  </x-slot:actions>

  <form method="post" enctype="multipart/form-data" novalidate action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}" data-product-studio data-open-section="{{ $openSection }}" data-lock="{{ $errors->any() ? '1' : '0' }}" data-save-mode="{{ $saveMode }}">
    @csrf
    @if($isEdit)@method('PUT')@endif

    <div class="ap-columns">
      <div class="ap-card">
        <div class="ap-tabs" role="tablist" aria-label="Product sections" data-section-nav>
          @foreach($sections as $key => $label)
            <button type="button" role="tab" id="product-tab-{{ $key }}" data-section-tab="{{ $key }}" aria-controls="product-panel-{{ $key }}" aria-selected="{{ $openSection === $key ? 'true' : 'false' }}" tabindex="{{ $openSection === $key ? '0' : '-1' }}" @if($tabsWithErrors->contains($key)) data-error="1" @endif>{{ $label }}</button>
          @endforeach
        </div>

        <section id="product-panel-basics" @class(['ap-card-body ap-form ap-panel', 'is-open' => $openSection === 'basics']) data-panel="basics" role="tabpanel" aria-labelledby="product-tab-basics">
          <h2 class="ap-sr">Basics</h2>
          <div class="ap-form-row is-pair">
            <x-admin.input label="Name" name="name" id="name" :value="$product->name" required maxlength="200" autocomplete="off" data-product-name />
            <x-admin.field label="Material" name="category_id" id="category_id" help="Changing it leaves the photographs where they are.">
              <select class="ap-select" id="category_id" name="category_id" required aria-describedby="category_id-help @error('category_id') category_id-error @enderror" @error('category_id') aria-invalid="true" @enderror>
                <option value="" disabled @selected($selectedCategoryId === 0)>Select a material</option>
                @foreach($categories as $category)
                  <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>{{ $category->name }}</option>
                @endforeach
              </select>
            </x-admin.field>
            <x-admin.input label="Page address" name="slug" id="slug" :value="$product->slug" maxlength="200" autocomplete="off" help="Use letters, numbers, hyphens, or underscores. Leave it empty to build it from the name." data-product-slug :data-slug-follows-name="! $isEdit && ! session()->hasOldInput()" />
            <x-admin.input label="Colour" name="color" id="color" :value="$product->color" maxlength="120" autocomplete="off" />
            <x-admin.input label="Finishes" name="finishes_text" id="finishes_text" :value="implode(', ', $product->finishes ?? [])" maxlength="1000" autocomplete="off" data-own-spec="Finishes" help="The one list for this stone. The specification, the cards, the catalogue filters and the sample shop all use it. Separate them with commas, such as Honed, Polished." />
            <x-admin.input label="Applications" name="applications_text" id="applications_text" :value="implode(', ', $product->applications ?? [])" maxlength="1000" autocomplete="off" help="Separate them with commas, such as Paving, Wall cladding. Each one becomes a filter in the catalogue." />
          </div>
          @if($finishDifference)
            <x-admin.alert tone="warn">The page text names other finishes. {{ $finishDifference }} Correct the list, then write {finishes} in the text so that both stay the same.</x-admin.alert>
          @endif
        </section>

        <section id="product-panel-photos" @class(['ap-card-body ap-form ap-panel', 'is-open' => $openSection === 'photos']) data-panel="photos" role="tabpanel" aria-labelledby="product-tab-photos">
          <h2 class="ap-sr" id="photos">Photos</h2>
          <p class="ap-help">The first photo is the cover in the catalogue. Drag a photo by its handle, or use the arrows, to change the order.</p>
          <p class="ap-sr" data-order-status aria-live="polite"></p>
          <div class="ap-gallery" data-photo-list>
            @foreach($images as $image)
              @php $removed = in_array($image->id, $removedIds, true); @endphp
              <article @class(['ap-gallery-item', 'is-removed' => $removed]) data-photo-card data-image-id="{{ $image->id }}">
                <div class="ap-gallery-photo">
                  <button type="button" class="ap-gallery-open" data-open-photo aria-label="Look at this photo">
                    <img src="{{ asset($image->path) }}" alt="" loading="lazy" @if($image->width) width="{{ $image->width }}" @endif @if($image->height) height="{{ $image->height }}" @endif>
                  </button>
                  <span class="ap-gallery-cover" data-cover-badge hidden>Cover</span>
                </div>
                <div class="ap-gallery-tools">
                  <button type="button" class="ap-icon-btn is-handle" draggable="true" data-drag-handle aria-label="Drag to change the order" title="Drag to change the order"><i class="bi bi-grip-vertical" aria-hidden="true"></i></button>
                  <button type="button" class="ap-icon-btn" data-move-up aria-label="Move earlier" title="Move earlier"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
                  <button type="button" class="ap-icon-btn" data-move-down aria-label="Move later" title="Move later"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                  <button type="button" class="ap-btn is-small" data-make-cover>Make cover</button>
                </div>
                <div class="ap-field">
                  <label class="ap-label" for="image-alt-{{ $image->id }}">What the photo shows</label>
                  <input class="ap-input" id="image-alt-{{ $image->id }}" data-photo-alt name="existing_images[{{ $image->id }}][alt]" value="{{ old('existing_images.'.$image->id.'.alt', $image->alt) }}" maxlength="255" autocomplete="off">
                </div>
                <input type="hidden" data-photo-position name="existing_images[{{ $image->id }}][position]" value="{{ old('existing_images.'.$image->id.'.position', $image->position) }}">
                <div class="ap-gallery-foot">
                  <label class="ap-check"><input type="checkbox" data-remove-image name="remove_images[]" value="{{ $image->id }}" @checked($removed)> <span data-remove-label>{{ $removed ? 'Will be removed' : 'Remove' }}</span></label>
                  <span class="ap-help">{{ collect([$image->width && $image->height ? $image->width.' × '.$image->height : null, $imageDetails[$image->id]['label'] ?? null])->filter()->implode(', ') }}</span>
                </div>
              </article>
            @endforeach
          </div>

          <div class="ap-drop" data-drop-zone>
            <i class="bi bi-images" aria-hidden="true"></i>
            <label class="ap-label" for="new-photos">Add photos</label>
            <p class="ap-help" id="new-photos-help">Drop JPG, PNG, or WebP files here, or choose them. Up to 5 MB each. They are stored when you save.</p>
            <input class="ap-input" id="new-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="new-photos-help new-photos-error" @if($errors->has('photos*')) aria-invalid="true" @endif>
            <ul class="ap-drop-errors" id="new-photos-error" data-upload-errors>
              @foreach(collect($errors->get('photos*'))->flatten() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
            <div class="ap-drop-preview" data-photo-preview></div>
          </div>
        </section>

        <section id="product-panel-specifications" @class(['ap-card-body ap-panel', 'is-open' => $openSection === 'specifications']) data-panel="specifications" role="tabpanel" aria-labelledby="product-tab-specifications">
          <h2 class="ap-sr" id="specifications">Specifications</h2>
          <div class="ap-with-preview">
            <div class="ap-form">
              <p class="ap-help">All of these are optional. A detail without a value is not shown on the product page.</p>
              <div class="ap-form-row is-pair">
                <x-admin.input label="Thickness" name="thickness" id="thickness" :value="$product->thickness" maxlength="255" autocomplete="off" data-own-spec="Thickness" help="With the unit, in mm or cm." />
                @foreach(\App\Models\Product::TEST_RESULTS as $field => $label)
                  <x-admin.input :label="$label" :name="$field" :id="$field" :value="$product->{$field}" maxlength="255" autocomplete="off" :data-own-spec="$label" data-test-result help="Copy the result and its unit from the laboratory report." />
                @endforeach
                <x-admin.input label="Test standard" name="test_standard" id="test_standard" :value="$product->test_standard" maxlength="255" autocomplete="off" data-own-spec="Test standard" help="Shown beside the results. Copy the number of the standard from the report." />
                <x-admin.input label="Test date" name="test_date" id="test_date" type="date" :value="$product->test_date?->toDateString()" :max="now()->toDateString()" data-own-spec="Test date" help="The date on the report." />
              </div>
              <x-admin.input type="file" :label="$product->data_sheet ? 'Replace the data sheet' : 'Data sheet'" name="data_sheet_file" id="data_sheet_file" accept="application/pdf" help="A PDF, up to 10 MB. Visitors can open it from the product page." />
              @if($product->data_sheet)
                <p class="ap-help"><a href="{{ asset($product->data_sheet) }}" target="_blank" rel="noopener">Open the current data sheet</a></p>
                <x-admin.check label="Remove the current data sheet" name="remove_data_sheet" />
              @endif
              <p class="ap-help">Each complete row below becomes a line in the table on the product page. Empty rows are ignored.</p>
              <div class="ap-specs-start">
                <button class="ap-btn" type="button" data-apply-material @disabled(! $hasMaterialTemplate)>{{ $materialButtonLabel }}</button>
                <label class="ap-help" for="spec-template">or labels for</label>
                <select class="ap-select" id="spec-template" data-spec-template>
                  <option value="">Another material</option>
                  @foreach($specTemplates as $material => $labels)
                    <option value="{{ $material }}">{{ $material }}</option>
                  @endforeach
                </select>
                <button class="ap-btn" type="button" data-apply-template>Add those labels</button>
              </div>
              <script type="application/json" data-spec-templates>@json($specTemplates)</script>
              <div class="ap-specs" data-spec-list>
                @foreach($specRows as $index => $spec)
                  @include('admin.products.spec-row', ['index' => $index, 'label' => $spec['label'], 'value' => $spec['value']])
                @endforeach
              </div>
              <div><button class="ap-btn" type="button" data-add-spec><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a row</button></div>
              <template id="spec-row-template">@include('admin.products.spec-row', ['index' => '__INDEX__', 'label' => '', 'value' => ''])</template>
            </div>
            <aside class="ap-page-preview" aria-label="Specification preview">
              <p class="ap-help">On the product page</p>
              <div data-spec-preview></div>
            </aside>
          </div>
        </section>

        <section id="product-panel-story" @class(['ap-card-body ap-panel', 'is-open' => $openSection === 'story']) data-panel="story" role="tabpanel" aria-labelledby="product-tab-story">
          <h2 class="ap-sr" id="story">Story</h2>
          <div class="ap-with-preview">
            <div class="ap-form">
              <x-admin.input label="Summary" name="summary" id="summary" :value="$product->summary" rows="3" maxlength="180" help="Up to 180 characters." />
              <x-admin.input label="Product detail" name="detail" id="detail" :value="$product->detail" rows="8" help="A blank line starts a new paragraph on the product page." />
              <x-admin.input label="Application areas" name="application" id="application" :value="$product->application" rows="6" help="Write {finishes} to show the finish list from the Basics tab." />
            </div>
            <aside class="ap-page-preview" aria-label="Story preview">
              <p class="ap-help">On the product page</p>
              <div data-story-preview></div>
            </aside>
          </div>
        </section>

        <section id="product-panel-search" @class(['ap-card-body ap-panel', 'is-open' => $openSection === 'search']) data-panel="search" role="tabpanel" aria-labelledby="product-tab-search">
          <h2 class="ap-sr" id="search">Search</h2>
          <div class="ap-with-preview">
            <div class="ap-form">
              <x-admin.input label="Page title" name="meta_title" id="meta_title" :value="$product->meta_title" maxlength="255" autocomplete="off" help="About 50 to 60 characters works well." />
              <x-admin.input label="Page description" name="meta_description" id="meta_description" :value="$product->meta_description" rows="4" maxlength="2000" help="About 120 to 160 characters works well." />
            </div>
            <aside class="ap-page-preview" aria-label="Search result preview">
              <p class="ap-help">In search results. The search engine decides what it finally shows.</p>
              <div class="ap-snippet" data-seo-snippet>
                <p data-seo-url></p>
                <p data-seo-title></p>
                <p data-seo-description></p>
              </div>
            </aside>
          </div>
        </section>
      </div>

      <div class="ap-stack ap-aside">
        <section class="ap-card" aria-labelledby="stone-card">
          <div class="ap-card-head">
            <h2 id="stone-card" data-bar-name>{{ $stoneName }}</h2>
            <span @class(['ap-badge', 'is-good' => $published]) data-bar-visibility>{{ $published ? 'Shown' : 'Hidden' }}</span>
          </div>
          <div class="ap-card-body ap-form">
            <div class="ap-photo-frame">
              <img data-stone-cover alt="" hidden>
              <span data-stone-cover-empty><i class="bi bi-image" aria-hidden="true"></i> No photo yet</span>
            </div>
            <input type="hidden" name="is_published" value="0">
            <label class="ap-check"><input type="checkbox" name="is_published" value="1" data-published @checked($published)> Show this stone on the website</label>
          </div>
        </section>
        <section class="ap-card" aria-labelledby="readiness">
          <div class="ap-card-head"><h2 id="readiness">Readiness</h2></div>
          <ul class="ap-readiness">
            @foreach($checks as $check => [$target, $label])
              <li><button type="button" data-goto="{{ $target }}">{{ $label }} <span data-check="{{ $check }}"></span></button></li>
            @endforeach
          </ul>
        </section>
      </div>
    </div>

    <div class="ap-save">
      <p class="ap-save-note is-{{ $saveMode }}" data-save-state role="status"><i class="bi bi-{{ $saveIcon }}" data-save-icon aria-hidden="true"></i> <span data-save-label>{{ $saveLabel }}</span></p>
      <a class="ap-btn" href="{{ route('admin.products.index') }}">Back to products</a>
      <button class="ap-btn ap-btn-primary" type="submit" data-save>{{ $isEdit ? 'Save stone' : 'Add stone' }}</button>
    </div>
  </form>

  <dialog class="ap-dialog is-wide" data-preview aria-label="Preview of the product page">
    <div class="ap-dialog-bar">
      <h2>Preview</h2>
      <x-admin.device-switch desktop="data-preview-desktop" mobile="data-preview-mobile" />
      <button class="ap-btn" type="button" data-preview-close>Back to editing</button>
    </div>
    <div class="ap-dialog-scroll"><article class="ap-page-preview is-page is-desktop" data-preview-frame></article></div>
  </dialog>

  <dialog class="ap-dialog is-photo" data-photo-overlay aria-labelledby="photo-overlay-title">
    <div class="ap-dialog-body ap-form">
      <h2 id="photo-overlay-title">Photo</h2>
      <img data-overlay-image alt="">
      <div class="ap-field">
        <label class="ap-label" for="overlay-alt">What the photo shows</label>
        <input class="ap-input" id="overlay-alt" data-overlay-alt maxlength="255" autocomplete="off">
      </div>
    </div>
    <div class="ap-dialog-foot">
      <button class="ap-btn" type="button" data-overlay-cover>Make cover</button>
      <button class="ap-btn" type="button" data-overlay-up>Earlier</button>
      <button class="ap-btn" type="button" data-overlay-down>Later</button>
      <button class="ap-btn ap-btn-remove" type="button" data-overlay-remove>Remove</button>
      <button class="ap-btn ap-btn-primary" type="button" data-overlay-close>Done</button>
    </div>
  </dialog>

  @push('scripts')
    <script src="{{ asset('assets/js/product-studio.js') }}?v=11"></script>
  @endpush
</x-admin.layout>
