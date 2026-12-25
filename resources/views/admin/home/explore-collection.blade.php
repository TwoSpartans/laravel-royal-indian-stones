@php
  use App\Support\HomeContent;

  $section = $group['key'];
  $defaults = HomeContent::sectionDefaults()['explore'];
  $byName = [];
  foreach ($group['fields'] as $field) {
      $byName[$field['name']] = $field;
  }
  $heading = $byName['heading'] ?? ['max' => 160, 'value' => $defaults['heading']];
  $body = $byName['body'] ?? ['max' => 1200, 'value' => $defaults['body']];
  $cards = $group['items'];
  $cardCount = count($cards);
  $knownSlots = array_column($cards, 'slot');
  $openCard = '';
  foreach ($errors->keys() as $key) {
      $parts = explode('.', $key);
      if (($parts[1] ?? '') !== $section || ! in_array($parts[0] ?? '', ['alt', 'photo', 'restore'], true)) {
          continue;
      }
      $candidate = $parts[2] ?? '';
      if ($candidate !== '' && in_array($candidate, $knownSlots, true)) {
          $openCard = $candidate;
          break;
      }
  }
  $picture = function (mixed $path): string {
      if (! is_string($path) || $path === '') {
          return '';
      }

      return asset($path);
  };
  $openAttributes = $openSection === $section ? ' data-open="1"' : '';
  if ($openCard !== '') {
      $openAttributes .= ' data-open-slot="'.e($openCard).'"';
  }
@endphp

<form id="home-panel-{{ $section }}" class="home-editor-form home-panel{{ $openSection === $section ? ' is-open' : '' }}" method="post" enctype="multipart/form-data" action="{{ route('admin.home.update', $section) }}" data-home-panel="{{ $section }}"{!! $openAttributes !!} role="tabpanel" aria-labelledby="home-tab-{{ $section }}" autocomplete="off">
  @csrf
  @method('PUT')
  <div class="ap-stack">
    <x-admin.section title="Explore collection" :text="$group['intro']">
      <x-admin.input label="Heading" :name="'copy['.$section.'][heading]'" id="explore-heading" :value="$heading['value']" :maxlength="$heading['max']" :placeholder="$defaults['heading']" data-field="heading" />
      <x-admin.input label="Paragraph" :name="'copy['.$section.'][body]'" id="explore-body" :value="$body['value']" rows="3" :maxlength="$body['max']" :placeholder="$defaults['body']" data-field="body" />
    </x-admin.section>
    <section class="ap-card home-cards" aria-labelledby="home-explore-cards-title">
      <div class="ap-card-head">
        <div>
          <h2 id="home-explore-cards-title">Category cards ({{ $cardCount }})</h2>
          <p class="ap-help">Names and links come from the catalogue. These photos are used on the home page only.</p>
        </div>
      </div>
      <div class="ap-card-body">
        @if($cards === [])
          <p>Nothing to show in this section yet.</p>
        @endif
        <div class="ap-gallery">
          @foreach($cards as $item)
            @php
              $fallback = is_string($item['fallback'] ?? null) ? $item['fallback'] : '';
              $restore = old('restore.'.$section.'.'.$item['slot']);
              $useOriginal = (bool) $item['custom'] && is_string($restore) && $restore !== '' && $restore !== '0';
              $cardSrc = $useOriginal ? $picture($fallback) : $picture($item['image']);
              if ($cardSrc === '') {
                  $cardSrc = $picture($fallback);
              }
              $imageLabel = $cardSrc === '' ? 'No photo' : ($item['custom'] && ! $useOriginal ? 'Home page photo' : 'Catalogue photo');
            @endphp
            <article class="ap-gallery-item" data-explore-card="{{ $item['slot'] }}" aria-labelledby="explore-card-{{ $item['slot'] }}">
              <div class="ap-photo-frame">
                <img src="{{ $cardSrc }}" alt="" width="640" height="480" loading="lazy" data-card-thumb @if($cardSrc === '') hidden @endif>
                <p data-card-missing @if($cardSrc !== '') hidden @endif>No photo yet</p>
              </div>
              <div class="home-card-foot">
                <div>
                  <h3 id="explore-card-{{ $item['slot'] }}">{{ $item['heading'] }}</h3>
                  <p class="ap-help">{{ $item['detail'] }}</p>
                  <p class="ap-help" data-card-state>{{ $imageLabel }}</p>
                </div>
                <button class="ap-btn is-small" type="button" data-edit-card="{{ $item['slot'] }}" aria-haspopup="dialog" aria-controls="home-explore-drawer" aria-expanded="false" aria-label="Edit {{ $item['heading'] }}">Edit</button>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </section>

    <div class="home-store" data-explore-store>
      @foreach($cards as $item)
        @php
          $fallback = is_string($item['fallback'] ?? null) ? $item['fallback'] : '';
          $restore = old('restore.'.$section.'.'.$item['slot']);
          $useOriginal = (bool) $item['custom'] && is_string($restore) && $restore !== '' && $restore !== '0';
          $frameSrc = $useOriginal ? $picture($fallback) : $picture($item['image']);
          if ($frameSrc === '') {
              $frameSrc = $picture($fallback);
          }
          $photoInvalid = $errors->has('photo.'.$section.'.'.$item['slot']);
          $altInvalid = $errors->has('alt.'.$section.'.'.$item['slot']);
          $mustSubmit = $photoInvalid || $altInvalid || $useOriginal;
        @endphp
        <div class="ap-form" id="explore-editor-{{ $item['slot'] }}" data-explore-slot="{{ $item['slot'] }}" data-name="{{ $item['heading'] }}" data-url="{{ $item['detail'] }}" data-image="{{ $picture($item['image']) }}" data-fallback="{{ $picture($fallback) }}" data-custom="{{ $item['custom'] ? '1' : '0' }}" data-must-submit="{{ $mustSubmit ? '1' : '0' }}">
          <h3 class="home-store-title">{{ $item['heading'] }}</h3>
          <p>Opens <a href="{{ url($item['detail']) }}" target="_blank" rel="noopener">{{ $item['detail'] }}</a></p>
          @include('admin.home.photo', [
              'slot' => $item['slot'],
              'source' => $frameSrc,
              'alt' => old('alt.'.$section.'.'.$item['slot'], $item['alt']),
              'state' => $frameSrc === '' ? 'No photo' : ($item['custom'] && ! $useOriginal ? 'Home page photo' : 'Catalogue photo'),
              'note' => 'The catalogue photo does not change.',
              'custom' => $item['custom'],
              'restoring' => $useOriginal,
          ])
          <x-admin.input label="Photo description" :name="'alt['.$section.']['.$item['slot'].']'" :id="'alt-'.$section.'-'.$item['slot']" :value="$item['alt']" rows="3" maxlength="180" help="Read aloud to visitors who cannot see the photo. Leave it empty to keep the current words." data-field="alt" />
        </div>
      @endforeach
    </div>
  </div>

  @include('admin.home.save', ['label' => $group['save']])

  <dialog class="ap-dialog ap-drawer" id="home-explore-drawer" data-explore-drawer aria-labelledby="home-explore-drawer-title">
    <div class="ap-dialog-bar">
      <h2 id="home-explore-drawer-title" data-drawer-title tabindex="-1">Edit category</h2>
      <button class="ap-icon-btn" type="button" data-drawer-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
    <div class="ap-drawer-body" data-drawer-mount></div>
    <div class="ap-dialog-foot">
      <p class="ap-help">Saves the whole Explore collection tab.</p>
      <button class="ap-btn" type="button" data-drawer-cancel>Cancel</button>
      <button class="ap-btn ap-btn-primary" type="submit" form="home-panel-{{ $section }}" data-drawer-save>Save</button>
    </div>
  </dialog>
</form>
