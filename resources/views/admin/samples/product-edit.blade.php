<x-admin.layout :title="$product->name" description="Sample settings for this stone only. Leave a field empty to follow its category and the general settings." :breadcrumbs="['Sample products' => route('admin.sample-products.index')]">
  <x-slot:actions>
    <a class="ap-btn" href="{{ route('admin.products.edit', $product) }}">Edit the stone</a>
    @if($product->is_published)<a class="ap-btn" href="{{ url('/'.$product->slug) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View on website</a>@endif
  </x-slot:actions>

  <form method="post" action="{{ route('admin.sample-products.update', $product) }}" enctype="multipart/form-data" data-unsaved>
    @csrf
    @method('PUT')
    <div class="ap-columns">
      <div class="ap-stack">
        <x-admin.section title="Availability">
          <div class="ap-form-row">
            <x-admin.select label="Can customers order a sample?" name="samples_enabled" :options="['' => 'Follow the category', '1' => 'Yes', '0' => 'No']" :value="$config->samples_enabled === null ? '' : (int) $config->samples_enabled" />
            <x-admin.select label="Kind of sample" name="sample_mode" :options="['' => 'Follow the category', ...collect(\App\Enums\SampleMode::cases())->mapWithKeys(fn ($mode) => [$mode->value => $mode->label()])]" :value="$config->sample_mode?->value" />
          </div>
          <x-admin.input label="Sample size" name="sample_dimensions" :value="$config->sample_dimensions" maxlength="120" autocomplete="off" help="When you fill this in, the stone is offered in this size only." />
          <x-admin.check label="The sample is a piece of the material, not the finished article" name="representative_material" :checked="$config->representative_material" />
        </x-admin.section>
        <x-admin.section title="Prices for slab and tile samples">
          <div class="ap-form-row">
            <x-admin.input label="First sample (USD)" name="standard_first_price" :value="$config->standard_first_price" inputmode="decimal" autocomplete="off" />
            <x-admin.input label="Each additional sample (USD)" name="standard_additional_price" :value="$config->standard_additional_price" inputmode="decimal" autocomplete="off" />
          </div>
        </x-admin.section>
        <x-admin.section title="Prices for samples sold by weight">
          <div class="ap-form-row">
            <x-admin.input label="Weight in first price (kg)" name="weight_base_kg" :value="$config->weight_base_kg" inputmode="decimal" autocomplete="off" />
            <x-admin.input label="First price (USD)" name="weight_base_price" :value="$config->weight_base_price" inputmode="decimal" autocomplete="off" />
            <x-admin.input label="Each extra kg (USD)" name="weight_additional_price_per_kg" :value="$config->weight_additional_price_per_kg" inputmode="decimal" autocomplete="off" />
          </div>
          <div class="ap-form-row">
            <x-admin.input label="Weight step (kg)" name="weight_increment_kg" :value="$config->weight_increment_kg" inputmode="decimal" autocomplete="off" />
            <x-admin.input label="Largest sample (kg)" name="weight_max_kg" :value="$config->weight_max_kg" inputmode="decimal" autocomplete="off" />
          </div>
        </x-admin.section>
      </div>
      <div class="ap-stack ap-aside">
        <x-admin.section title="Sample photo" text="Without one, the stone's own cover photo is used.">
          <x-admin.photo-field :label="$config->sample_image_path ? 'Replace the photo' : 'Choose a photo'" name="sample_image" :current="$config->sample_image_path ?: $product->catalogueImage()?->path" help="JPG, PNG or WebP, up to 4 MB." />
        </x-admin.section>
      </div>
    </div>
    <x-admin.save-bar label="Save sample settings" :cancel="route('admin.sample-products.index')" />
  </form>
</x-admin.layout>
