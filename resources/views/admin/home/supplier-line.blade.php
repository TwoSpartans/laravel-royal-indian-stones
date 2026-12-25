@php
  use App\Support\HomeContent;

  $defaults = HomeContent::sectionDefaults()['supplier'];
  $byName = [];
  foreach ($group['fields'] as $field) {
      $byName[$field['name']] = $field;
  }
  $shown = function (string $name) use ($byName, $defaults): string {
      $saved = (string) ($byName[$name]['value'] ?? $defaults[$name] ?? '');
      $submitted = old('copy.supplier.'.$name);
      if (! is_string($submitted)) {
          return $saved;
      }
      $submitted = trim($submitted);

      return $submitted === '' ? (string) ($defaults[$name] ?? '') : $submitted;
  };
  $heading = $byName['heading'] ?? ['max' => 160, 'value' => $defaults['heading']];
  $body = $byName['body'] ?? ['max' => 1200, 'value' => $defaults['body']];
  $supplierEditor = [
      'saved' => [
          'heading' => (string) ($heading['value'] ?? ''),
          'body' => (string) ($body['value'] ?? ''),
      ],
      'defaults' => [
          'heading' => $defaults['heading'],
          'body' => $defaults['body'],
      ],
  ];
@endphp

<form id="home-panel-supplier" class="home-editor-form home-panel{{ $openSection === 'supplier' ? ' is-open' : '' }}" method="post" action="{{ route('admin.home.update', 'supplier') }}" data-home-panel="supplier"@if($openSection === 'supplier') data-open="1"@endif role="tabpanel" aria-labelledby="home-tab-supplier" autocomplete="off">
  @csrf
  @method('PUT')
  <div class="ap-with-preview">
    <x-admin.section title="Supplier line" text="The heading and paragraph under the opening slides. Leave a field empty to keep the original words.">
      <x-admin.input label="Heading" name="copy[supplier][heading]" id="supplier-heading" :value="$heading['value']" :maxlength="$heading['max']" :placeholder="$defaults['heading']" data-field="heading" />
      <x-admin.input label="Paragraph" name="copy[supplier][body]" id="supplier-body" :value="$body['value']" rows="8" :maxlength="$body['max']" :placeholder="$defaults['body']" data-field="body" />
    </x-admin.section>
    <section class="ap-card home-preview" aria-labelledby="home-supplier-preview-title">
      <div class="ap-card-head"><h2 id="home-supplier-preview-title">Live section preview</h2></div>
      <div class="ap-card-body ap-form">
        <x-admin.device-switch desktop='data-preview-mode="desktop"' mobile='data-preview-mode="mobile"' />
        <div class="home-preview-frame" data-preview-frame>
          <div class="home-preview-supplier">
            <h3 data-supplier-preview="heading">{{ $shown('heading') }}</h3>
            <p data-supplier-preview="body">{{ $shown('body') }}</p>
          </div>
        </div>
        <p class="ap-help">This part of the page has no photo. Visitors see your changes after you save.</p>
      </div>
    </section>
  </div>
  @include('admin.home.save', ['label' => $group['save']])
  <script type="application/json" id="home-supplier-line">@json($supplierEditor)</script>
</form>
