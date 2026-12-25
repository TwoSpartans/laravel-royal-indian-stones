@php
  $forms = $sizes->map(fn ($size) => ['id' => $size->id, 'bag' => 'size'.$size->id, 'size' => $size])->push(['id' => 'new', 'bag' => 'newSize', 'size' => null]);
@endphp
<x-admin.layout title="Sample sizes" description="Extra sizes customers can choose for slab and tile samples. A size appears on the website once it has both prices and is switched on.">
  <div class="ap-stack">
    <section class="ap-card" aria-labelledby="default-size">
      <div class="ap-card-head"><h2 id="default-size">{{ $settings->standard_sample_dimensions }}</h2><x-admin.badge tone="good">On the website</x-admin.badge></div>
      <div class="ap-card-body">
        <p>This is the default size. The first sample costs USD {{ number_format((float) $settings->standard_first_price, 2) }} and each additional sample costs USD {{ number_format((float) $settings->standard_additional_price, 2) }}. Change it in <a href="{{ route('admin.sample-settings.edit') }}">Pricing and shipping</a>.</p>
      </div>
    </section>

    @foreach($forms as $form)
      @php
        $size = $form['size'];
        $bag = $errors->getBag($form['bag']);
        $value = fn (string $name) => $bag->isNotEmpty() ? old($name) : $size?->{$name};
        $on = $bag->isNotEmpty() ? (bool) old('is_available') : (bool) $size?->is_available;
      @endphp
      <section class="ap-card" aria-labelledby="size-{{ $form['id'] }}">
        <div class="ap-card-head">
          <h2 id="size-{{ $form['id'] }}">{{ $size?->dimensions ?? 'Add a size' }}</h2>
          @if($size)<x-admin.badge :tone="$size->is_available ? 'good' : null">{{ $size->is_available ? 'On the website' : ($size->first_price === null ? 'Needs a price' : 'Off') }}</x-admin.badge>@endif
        </div>
        <form class="ap-card-body ap-form" method="post" action="{{ $size ? route('admin.sample-sizes.update', $size) : route('admin.sample-sizes.store') }}">
          @csrf
          @if($size)@method('PUT')@endif
          <div class="ap-form-row">
            @foreach(['dimensions' => ['Size', 'text'], 'first_price' => ['First sample (USD)', 'decimal'], 'additional_price' => ['Each additional sample (USD)', 'decimal']] as $name => [$label, $mode])
              @php $id = $name.'-'.$form['id']; @endphp
              <div class="ap-field">
                <label class="ap-label" for="{{ $id }}">{{ $label }}</label>
                <input class="ap-input" id="{{ $id }}" name="{{ $name }}" value="{{ $value($name) }}" inputmode="{{ $mode }}" autocomplete="off" @if($name === 'dimensions') maxlength="60" @endif @if($bag->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                @if($bag->has($name))<p class="ap-error" id="{{ $id }}-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $bag->first($name) }}</p>@endif
              </div>
            @endforeach
          </div>
          <label class="ap-check"><input type="checkbox" name="is_available" value="1" @checked($on)> Customers can order this size</label>
          <div><button class="ap-btn ap-btn-primary" type="submit">{{ $size ? 'Save size' : 'Add size' }}</button></div>
        </form>
      </section>
    @endforeach
  </div>
</x-admin.layout>
