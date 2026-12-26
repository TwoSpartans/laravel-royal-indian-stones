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
      'samples' => ['Samples', 'text', 'Optional. Hidden while empty. Keep it the same as the sample shop and the FAQ.'],
      'inspection' => ['Inspection', 'text', null],
    ],
  ];
  $optional = ['contact_hours', 'map_url', 'reply_time', 'samples'];
@endphp
<x-admin.layout title="Company and trade terms" description="Contact, stone pages, stone categories, the footer and the linked FAQ answers read these details from here.">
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
    <x-admin.form-actions label="Save details" />
  </form>
</x-admin.layout>
