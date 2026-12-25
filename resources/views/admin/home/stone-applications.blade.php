@php
  use App\Support\HomeContent;

  $section = $group['key'];
  $defaults = HomeContent::sectionDefaults()['stones'];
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
      if (($parts[1] ?? '') !== $section || ! in_array($parts[0] ?? '', ['title', 'link', 'alt', 'photo', 'restore'], true)) {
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
    <x-admin.section title="Natural Indian Stones" :text="$group['intro']">
      <x-admin.input label="Heading" :name="'copy['.$section.'][heading]'" id="stones-heading" :value="$heading['value']" :maxlength="$heading['max']" :placeholder="$defaults['heading']" data-field="heading" />
      <x-admin.input label="Paragraph" :name="'copy['.$section.'][body]'" id="stones-body" :value="$body['value']" rows="4" :maxlength="$body['max']" :placeholder="$defaults['body']" data-field="body" />
    </x-admin.section>
    <section class="ap-card home-cards" aria-labelledby="home-stones-library-title">
      <div class="ap-card-head">
        <div>
          <h2 id="home-stones-library-title">Stone application cards ({{ $cardCount }})</h2>
          <p class="ap-help">These photos are used on the home page only.</p>
        </div>
        <div class="ap-field">
          <label class="ap-sr" for="stones-search">Search by name or page</label>
          <input class="ap-input" id="stones-search" type="search" placeholder="Search by name or page" data-stone-search autocomplete="off">
        </div>
      </div>
      <div class="ap-card-body">
        @if($cards === [])
          <p>Nothing to show in this section yet.</p>
        @endif
        <div class="ap-gallery">
          @foreach($cards as $index => $item)
            @php $thumb = $picture($item['image']); @endphp
            <article class="ap-gallery-item" data-stone-row="{{ $item['slot'] }}" data-stone-index="{{ $index }}" aria-labelledby="stone-card-{{ $item['slot'] }}">
              <div class="ap-photo-frame">
                <img src="{{ $thumb }}" alt="" width="640" height="480" loading="lazy" data-stone-thumb @if($thumb === '') hidden @endif>
              </div>
              <div class="home-card-foot">
                <div>
                  <h3 id="stone-card-{{ $item['slot'] }}" data-stone-name>{{ $item['heading'] }}</h3>
                  <p class="ap-help" data-stone-destination>{{ $item['url'] }}</p>
                  <p class="ap-help" data-stone-photo>{{ $item['custom'] ? 'Home page photo' : ($thumb !== '' ? 'Original photo' : 'No photo') }}</p>
                </div>
                <button class="ap-btn is-small" type="button" data-stone-edit="{{ $item['slot'] }}" aria-haspopup="dialog" aria-controls="home-stones-drawer" aria-expanded="false" aria-label="Edit {{ $item['heading'] }}">Edit</button>
              </div>
            </article>
          @endforeach
        </div>
        <p data-stone-empty hidden>No card matches that search.</p>
      </div>
    </section>

    <div class="home-store" data-stone-store>
      @foreach($cards as $item)
        @php
          $frameSrc = $picture($item['image']);
          $useOriginal = old('restore.'.$section.'.'.$item['slot']);
          $mustSubmit = $useOriginal || collect(['title', 'link', 'alt', 'photo', 'restore'])->contains(fn (string $field): bool => $errors->has($field.'.'.$section.'.'.$item['slot']));
        @endphp
        <div class="ap-form" data-stone-slot="{{ $item['slot'] }}" data-default-name="{{ $item['default_name'] }}" data-default-url="{{ $item['default_url'] }}" data-image="{{ $frameSrc }}" data-fallback="{{ $picture($item['fallback']) }}" data-custom="{{ $item['custom'] ? '1' : '0' }}" data-must-submit="{{ $mustSubmit ? '1' : '0' }}">
          @include('admin.home.photo', [
              'slot' => $item['slot'],
              'source' => $frameSrc,
              'alt' => old('alt.'.$section.'.'.$item['slot'], $item['alt']),
              'state' => $item['custom'] ? 'Home page photo' : ($frameSrc !== '' ? 'Original photo' : 'No photo'),
              'note' => 'The original photo is kept.',
              'custom' => $item['custom'],
              'restoring' => (bool) $useOriginal,
          ])
          <x-admin.input label="Name" :name="'title['.$section.']['.$item['slot'].']'" :id="'title-'.$section.'-'.$item['slot']" :value="$item['name']" maxlength="160" data-field="title" />
          <x-admin.input label="Page the card opens" :name="'link['.$section.']['.$item['slot'].']'" :id="'link-'.$section.'-'.$item['slot']" :value="$item['url']" maxlength="200" help="The page must already exist." data-field="link" />
          <x-admin.input label="Photo description" :name="'alt['.$section.']['.$item['slot'].']'" :id="'alt-'.$section.'-'.$item['slot']" :value="$item['alt']" maxlength="180" help="Read aloud to visitors who cannot see the photo." data-field="alt" />
        </div>
      @endforeach
    </div>
  </div>

  @include('admin.home.save', ['label' => $group['save']])

  <dialog class="ap-dialog ap-drawer" id="home-stones-drawer" data-stones-drawer aria-labelledby="home-stones-drawer-title">
    <div class="ap-dialog-bar">
      <h2 id="home-stones-drawer-title" data-stone-drawer-title tabindex="-1">Edit card</h2>
      <button class="ap-icon-btn" type="button" data-stone-drawer-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
    <div class="ap-drawer-body" data-stone-mount></div>
    <div class="ap-dialog-foot">
      <p class="ap-help">Saves the whole Natural Indian Stones tab.</p>
      <button class="ap-btn" type="button" data-stone-drawer-cancel>Cancel</button>
      <button class="ap-btn ap-btn-primary" type="submit" form="home-panel-{{ $section }}" data-drawer-save>Save</button>
    </div>
  </dialog>
</form>
