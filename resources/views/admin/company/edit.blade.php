@php
  $sections = [
    'Company' => [
      'brand_statement' => ['Brand line', 'text', 'Shown on About, Contact and in the footer.'],
      'summary' => ['Company summary', 'text', 'The description of the About page for search engines.'],
      'phone' => ['Phone and WhatsApp', 'tel', 'Used everywhere on the website and in sample order emails.'],
    ],
    'Contact details' => [
      'contact_hours' => ['Contact hours', 'text', 'Optional. Hidden while empty. Give the time zone, for example “(IST)”.'],
      'map_url' => ['Map link', 'url', 'Optional. Hidden while empty. Paste the share link from Google Maps.'],
      'reply_time' => ['Reply time', 'text', 'Optional. Hidden while empty. Completes the sentence “We usually reply …”, for example “within … working days”.'],
    ],
    'Stone trade terms' => [
      'minimum_order' => ['Minimum order', 'text', 'Also shown beside the quote buttons.'],
      'container_quantity' => ['Quantity per container', 'text', null],
      'time_to_port' => ['Time to port', 'text', null],
      'payment_standard' => ['Payment, standard orders', 'text', null],
      'payment_custom' => ['Payment, custom orders', 'text', null],
      'port' => ['Port of shipment', 'text', null],
      'inspection' => ['Inspection', 'text', null],
    ],
  ];
  $optional = ['contact_hours', 'map_url', 'reply_time'];
  $registrations = [...(session()->hasOldInput() ? array_values((array) old('registrations', [])) : $settings->allRegistrations()), []];
@endphp
<x-admin.layout title="Company and trade terms" description="About, Contact, stone pages, stone categories, the footer and the linked FAQ answers read these details from here.">
  <form class="ap-stack" method="post" action="{{ route('admin.company.update') }}" data-unsaved>
    @csrf
    @method('PUT')
    @foreach($sections as $heading => $fields)
      <x-admin.section :title="$heading">
        @foreach($fields as $name => [$label, $type, $help])
          <x-admin.input :label="$label" :name="$name" :type="$type" :help="$help" :value="$settings->{$name}" :maxlength="['phone' => 40, 'map_url' => 500][$name] ?? 255" :required="! in_array($name, $optional, true)" />
        @endforeach
      </x-admin.section>
    @endforeach
    <x-admin.section title="Company registrations" text="A registration appears on About, Contact and in the footer once it has a number. Never enter bank details or personal ID numbers here. Save to get another empty row.">
      @foreach($registrations as $index => $registration)
        <div class="ap-form-row">
          @foreach(['name' => ['Registration', 120], 'meaning' => ['What it shows', 255], 'number' => ['Number', 60]] as $field => [$label, $length])
            <x-admin.input :label="$label.' '.($index + 1)" :name="'registrations['.$index.']['.$field.']'" :value="$registration[$field] ?? ''" :maxlength="$length" autocomplete="off" />
          @endforeach
        </div>
      @endforeach
    </x-admin.section>
    <x-admin.form-actions label="Save details" />
  </form>
</x-admin.layout>
