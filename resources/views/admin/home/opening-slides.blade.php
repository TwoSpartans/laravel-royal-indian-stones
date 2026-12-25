@php
  $slots = array_column($group['items'], 'slot');
  $activeSlot = in_array($heroSlot, $slots, true) ? $heroSlot : ($slots[0] ?? '');
  $activeTab = in_array($heroTab, ['content', 'image'], true) ? $heroTab : 'content';
  $activeItem = $group['items'][0] ?? null;
  $activeIndex = 0;
  foreach ($group['items'] as $index => $item) {
      if ($item['slot'] === $activeSlot) {
          $activeItem = $item;
          $activeIndex = $index;
          break;
      }
  }
  $picture = function (mixed $path): string {
      if (! is_string($path) || $path === '') {
          return '';
      }

      return asset($path);
  };
  $display = function (string $slot, string $field, string $saved, string $fallback) use ($group): string {
      $submitted = old($field.'.'.$group['key'].'.'.$slot);
      if (! is_string($submitted)) {
          return $saved;
      }
      $submitted = trim($submitted);

      return $submitted === '' ? $fallback : $submitted;
  };
  $slideCount = count($group['items']);
  $countLabel = ($activeIndex + 1).' of '.$slideCount;
  $editorSlides = [];
  foreach ($group['items'] as $index => $item) {
      $defaults = $item['defaults'];
      $editorSlides[] = [
          'slot' => $item['slot'],
          'index' => $index,
          'secondLine' => (bool) $item['second_line'],
          'custom' => (bool) $item['custom'],
          'image' => $picture($item['image']),
          'fallbackImage' => $picture($defaults['image'] ?? ''),
          'saved' => [
              'eyebrow' => $item['eyebrow'],
              'title' => $item['title'],
              'subtitle' => $item['subtitle'],
              'body' => $item['text'],
              'button_label' => $item['label'],
              'link' => $item['url'],
              'alt' => $item['alt'],
          ],
          'defaults' => [
              'eyebrow' => $defaults['eyebrow'],
              'title' => $defaults['title'],
              'subtitle' => $defaults['subtitle'],
              'body' => $defaults['text'],
              'button_label' => $defaults['label'],
              'link' => $defaults['url'],
              'alt' => $defaults['alt'],
          ],
      ];
  }
  $slotErrors = $heroErrors[$activeSlot] ?? [];
  $tabHasError = function (string $tab) use ($slotErrors): bool {
      $fields = [
          'content' => ['eyebrow', 'title', 'subtitle', 'body', 'button_label', 'link', 'alt'],
          'image' => ['photo', 'restore'],
      ];

      return array_intersect($slotErrors, $fields[$tab] ?? []) !== [];
  };
  $previewTitle = $activeItem ? $display($activeSlot, 'title', $activeItem['title'], $activeItem['defaults']['title']) : '';
  $previewSubtitle = $activeItem && $activeItem['second_line']
      ? $display($activeSlot, 'subtitle', $activeItem['subtitle'], $activeItem['defaults']['subtitle'])
      : '';
  $previewEyebrow = $activeItem ? $display($activeSlot, 'eyebrow', $activeItem['eyebrow'], $activeItem['defaults']['eyebrow']) : '';
  $previewBody = $activeItem ? $display($activeSlot, 'body', $activeItem['text'], $activeItem['defaults']['text']) : '';
  $previewButton = $activeItem ? $display($activeSlot, 'button_label', $activeItem['label'], $activeItem['defaults']['label']) : '';
  $previewLink = $activeItem ? $display($activeSlot, 'link', $activeItem['url'], $activeItem['defaults']['url']) : '';
  $previewAlt = $activeItem ? $display($activeSlot, 'alt', $activeItem['alt'], $activeItem['defaults']['alt']) : '';
  $previewSrc = '';
  if ($activeItem) {
      $currentImage = $picture($activeItem['image']);
      $fallbackImage = $picture($activeItem['defaults']['image'] ?? '');
      $restore = old('restore.'.$group['key'].'.'.$activeSlot);
      $useOriginal = is_string($restore) && $restore !== '' && $restore !== '0';
      $previewSrc = $useOriginal ? $fallbackImage : ($currentImage !== '' ? $currentImage : $fallbackImage);
  }
@endphp

<form id="home-panel-hero" class="home-editor-form home-panel{{ $openSection === 'hero' ? ' is-open' : '' }}" method="post" enctype="multipart/form-data" action="{{ route('admin.home.update', $group['key']) }}" data-home-panel="hero"@if($openSection === 'hero') data-open="1"@endif role="tabpanel" aria-labelledby="home-tab-hero" autocomplete="off">
  @csrf
  @method('PUT')
  <div class="home-slides">
    <section class="ap-card" aria-labelledby="home-slide-library">
      <div class="ap-card-head">
        <div>
          <h2 id="home-slide-library">Slide library</h2>
          <p class="ap-help">In the order visitors see them.</p>
        </div>
      </div>
      <div class="home-library" role="listbox" aria-label="Opening slides" aria-orientation="vertical" data-slide-list>
        @foreach($group['items'] as $index => $item)
          @php
            $thumb = $picture($item['image']);
            $fallbackThumb = $picture($item['defaults']['image'] ?? '');
            $restore = old('restore.'.$group['key'].'.'.$item['slot']);
            $useOriginal = is_string($restore) && $restore !== '' && $restore !== '0';
            $thumbSrc = $useOriginal ? $fallbackThumb : ($thumb !== '' ? $thumb : $fallbackThumb);
            $selected = $item['slot'] === $activeSlot;
          @endphp
          <button class="{{ $selected ? 'is-active' : '' }}" type="button" role="option" data-select-slide="{{ $item['slot'] }}" aria-selected="{{ $selected ? 'true' : 'false' }}" id="home-slide-option-{{ $item['slot'] }}">
            @if($thumbSrc !== '')
              <img src="{{ $thumbSrc }}" alt="" width="72" height="54" data-library-thumb @if($index > 0) loading="lazy" @endif>
            @else
              <span class="home-library-missing" data-library-missing>No photo</span>
            @endif
            <span>
              <strong data-library-title>{{ $index + 1 }}. {{ $display($item['slot'], 'title', $item['title'], $item['defaults']['title']) }}</strong>
              <small data-library-state>{{ $useOriginal || ! $item['custom'] ? 'Original photo' : 'Your photo' }}</small>
            </span>
          </button>
        @endforeach
      </div>
    </section>

    <section class="ap-card" aria-labelledby="home-editor-title">
      <div class="ap-card-head">
        <div>
          <h2 id="home-editor-title" data-editor-title>Slide {{ $activeIndex + 1 }}</h2>
          <p class="ap-help">Leave a field empty to keep the original words.</p>
        </div>
      </div>
      <div class="ap-tabs" role="tablist" aria-label="Slide fields" data-editor-tabs>
        @foreach(['content' => 'Words', 'image' => 'Photo'] as $tab => $label)
          <button type="button" role="tab" @class(['has-error' => $tabHasError($tab)]) id="home-editor-tab-{{ $tab }}" data-editor-tab="{{ $tab }}" aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}" aria-controls="home-{{ $activeSlot }}-{{ $tab }}" tabindex="{{ $activeTab === $tab ? '0' : '-1' }}">{{ $label }}</button>
        @endforeach
      </div>

      @foreach($group['items'] as $item)
        @php
          $defaults = $item['defaults'];
          $slot = $item['slot'];
          $currentImage = $picture($item['image']);
          $fallbackImage = $picture($defaults['image'] ?? '');
          $restore = old('restore.'.$group['key'].'.'.$slot);
          $useOriginal = is_string($restore) && $restore !== '' && $restore !== '0';
          $fields = array_filter([
              'eyebrow' => ['Small line above the title', 80, $item['eyebrow'], $defaults['eyebrow'], null, null],
              'title' => ['Title', 160, $item['title'], $defaults['title'], null, null],
              'subtitle' => $item['second_line'] ? ['Second line of the title', 120, $item['subtitle'], $defaults['subtitle'], null, null] : null,
              'body' => ['Paragraph', 500, $item['text'], $defaults['text'], 4, null],
              'button_label' => ['Button', 80, $item['label'], $defaults['label'], null, null],
              'link' => ['Page the button opens', 200, $item['url'], $defaults['url'], null, 'The page must already exist, such as /sandstone.'],
              'alt' => ['Photo description', 180, $item['alt'], $defaults['alt'], null, 'Read aloud to visitors who cannot see the photo.'],
          ]);
        @endphp
        <div class="home-slide-fields{{ $slot === $activeSlot ? ' is-active' : '' }}" data-slide="{{ $slot }}">
          <div class="home-editor-tabpanel{{ $activeTab === 'content' ? ' is-active' : '' }}" data-tab="content" id="home-{{ $slot }}-content" role="tabpanel" aria-labelledby="home-editor-tab-content">
            @foreach($fields as $name => [$label, $max, $saved, $original, $rows, $help])
              <x-admin.input :label="$label" :name="$name.'['.$group['key'].']['.$slot.']'" :id="($name === 'button_label' ? 'button' : $name).'-'.$group['key'].'-'.$slot" :value="$saved" :rows="$rows" :help="$help" :maxlength="$max" :placeholder="$original" :data-field="$name" />
            @endforeach
          </div>
          <div class="home-editor-tabpanel{{ $activeTab === 'image' ? ' is-active' : '' }}" data-tab="image" id="home-{{ $slot }}-image" role="tabpanel" aria-labelledby="home-editor-tab-image">
            @include('admin.home.photo', [
                'section' => $group['key'],
                'source' => $useOriginal ? $fallbackImage : ($currentImage !== '' ? $currentImage : $fallbackImage),
                'alt' => $display($slot, 'alt', $item['alt'], $defaults['alt']),
                'state' => $useOriginal || ! $item['custom'] ? 'Original photo' : 'Your photo',
                'note' => 'The original photo is kept.',
                'custom' => $item['custom'],
                'restoring' => $useOriginal,
            ])
          </div>
        </div>
      @endforeach
    </section>

    <section class="ap-card home-preview" aria-labelledby="home-preview-title">
      <div class="ap-card-head">
        <h2 id="home-preview-title">Live homepage preview</h2>
        <button class="ap-btn is-small" type="button" data-preview-sizes><i class="bi bi-aspect-ratio" aria-hidden="true"></i> Compare sizes</button>
      </div>
      <div class="ap-card-body ap-form">
        <x-admin.device-switch desktop='data-preview-mode="desktop"' mobile='data-preview-mode="mobile"' />
        <div class="home-preview-frame" data-preview-frame>
          <div class="home-preview-hero">
            @if($previewSrc !== '')
              <img data-preview="image" src="{{ $previewSrc }}" alt="{{ $previewAlt }}">
            @else
              <img data-preview="image" alt="" hidden>
            @endif
            <div class="home-preview-shade"></div>
            <div class="home-preview-copy">
              <p data-preview="eyebrow">{{ $previewEyebrow }}</p>
              <h3 data-preview="title">{{ $previewTitle }}@if($previewSubtitle !== '')<br>{{ $previewSubtitle }}@endif</h3>
              <p data-preview="body">{{ $previewBody }}</p>
              <span class="home-preview-cta" data-preview="button">{{ $previewButton }}</span>
            </div>
          </div>
        </div>
        <div class="home-preview-controls">
          <button class="ap-icon-btn" type="button" data-preview-prev aria-label="Previous slide"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
          <span data-preview-count>{{ $countLabel }}</span>
          <button class="ap-icon-btn" type="button" data-preview-next aria-label="Next slide"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
        </div>
        <p class="ap-help">The button opens <strong data-preview="link">{{ $previewLink }}</strong>. Visitors see your changes after you save.</p>
      </div>
    </section>
  </div>

  @include('admin.home.save', ['label' => $group['save']])

  <dialog class="ap-dialog is-wide" id="home-preview-sizes" data-preview-sizes-dialog aria-labelledby="home-preview-sizes-title">
    <div class="ap-dialog-bar">
      <h2 id="home-preview-sizes-title">Computer and phone</h2>
      <button class="ap-icon-btn" type="button" data-preview-sizes-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
    <div class="ap-dialog-scroll home-sizes">
      <section>
        <h3>Computer</h3>
        <div data-size-slot="desktop"></div>
      </section>
      <section>
        <h3>Phone</h3>
        <div data-size-slot="mobile"></div>
      </section>
    </div>
  </dialog>
  <script type="application/json" id="home-opening-slides">@json(['slides' => $editorSlides, 'errors' => (object) $heroErrors])</script>
</form>
