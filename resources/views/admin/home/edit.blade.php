@php
  $sectionLabels = [
      'hero' => 'Opening slides',
      'supplier' => 'Supplier line',
      'explore' => 'Explore collection',
      'stones' => 'Natural Indian Stones',
      'journal' => 'From the blog',
      'enquiry' => 'Closing band',
  ];
  $nav = [];
  foreach ($groups as $group) {
      $nav[$group['key']] = $sectionLabels[$group['key']] ?? $group['title'];
  }
  $openSection = session('home_section');
  if (! is_string($openSection) || ! isset($nav[$openSection])) {
      $openSection = 'hero';
  }
  $heroSlot = '';
  $heroTab = 'content';
  $heroErrors = [];
  $sectionsWithErrors = [];
  foreach ($errors->keys() as $key) {
      [$field, $section, $slot] = array_pad(explode('.', $key), 3, '');
      if (! isset($nav[$section])) {
          continue;
      }
      $sectionsWithErrors[$section] = true;
      if ($section !== 'hero' || $slot === '' || $field === '') {
          continue;
      }
      if ($heroSlot === '') {
          $heroSlot = $slot;
          $heroTab = in_array($field, ['photo', 'restore'], true) ? 'image' : 'content';
      }
      $heroErrors[$slot][] = $field;
  }
  $heroErrors = array_map(fn (array $fields): array => array_values(array_unique($fields)), $heroErrors);
  $openSection = array_key_first($sectionsWithErrors) ?? $openSection;
@endphp
<x-admin.layout title="Home page" description="Change the words and photos in each part of the home page. Each tab is saved on its own.">
  @push('head')
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,560&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/admin-editors.css') }}?v=2" rel="stylesheet">
    <script>
    document.documentElement.classList.add('home-editor-enhanced');
    @if(! $errors->any())
    (function () {
      var hash = location.hash.slice(1);
      if (@json(array_keys($nav)).indexOf(hash) !== -1) document.documentElement.dataset.homeSection = hash;
    })();
    @endif
    </script>
  @endpush

  <x-slot:actions>
    <a class="ap-btn" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View home page</a>
  </x-slot:actions>

  <div data-home-studio data-open-section="{{ $openSection }}" data-lock="{{ $errors->any() ? '1' : '0' }}">
    @if($errors->any())
      <div class="ap-alert is-bad" role="alert" tabindex="-1" data-home-errors>
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <div>
          <strong>Check the highlighted fields.</strong>
          <ul>
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    <div class="ap-card home-tabs">
      <div class="ap-tabs" role="tablist" aria-label="Home page sections" data-section-nav>
        @foreach($nav as $key => $label)
          <button type="button" role="tab" id="home-tab-{{ $key }}" data-section-tab="{{ $key }}" aria-controls="home-panel-{{ $key }}" aria-selected="{{ $openSection === $key ? 'true' : 'false' }}" tabindex="{{ $openSection === $key ? '0' : '-1' }}" @if(isset($sectionsWithErrors[$key])) data-error="1" @endif>{{ $label }}</button>
        @endforeach
      </div>
    </div>

    @foreach($groups as $group)
      @if($group['kind'] === 'slides')
        @include('admin.home.opening-slides')
      @elseif($group['key'] === 'supplier')
        @include('admin.home.supplier-line')
      @elseif($group['key'] === 'explore')
        @include('admin.home.explore-collection')
      @elseif($group['key'] === 'stones')
        @include('admin.home.stone-applications')
      @else
        <form id="home-panel-{{ $group['key'] }}" class="home-editor-form home-panel{{ $openSection === $group['key'] ? ' is-open' : '' }}" method="post" action="{{ route('admin.home.update', $group['key']) }}" data-home-panel="{{ $group['key'] }}"@if($openSection === $group['key']) data-open="1"@endif role="tabpanel" aria-labelledby="home-tab-{{ $group['key'] }}" autocomplete="off">
          @csrf
          @method('PUT')
          <x-admin.section :title="$group['title']" :text="$group['intro']">
            @isset($group['switch'])
              <input type="hidden" name="copy[{{ $group['key'] }}][is_enabled]" value="0">
              <x-admin.check :label="$group['switch']['label']" :name="'copy['.$group['key'].'][is_enabled]'" :checked="$group['switch']['checked']" />
            @endisset
            @foreach($group['fields'] as $field)
              <x-admin.input :label="$field['label']" :name="'copy['.$group['key'].']['.$field['name'].']'" :id="$group['key'].'-'.$field['name']" :value="$field['value']" :rows="$field['multiline'] ? 4 : null" :maxlength="$field['max']" data-field="{{ $field['name'] }}" />
            @endforeach
          </x-admin.section>
          @include('admin.home.save', ['label' => $group['save']])
        </form>
      @endif
    @endforeach
  </div>

  @push('scripts')
    <script src="{{ asset('assets/js/home-editor.js') }}?v=9"></script>
  @endpush
</x-admin.layout>
