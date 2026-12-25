@props(['label', 'value' => 0, 'min' => 1, 'max' => 50, 'step' => 1, 'unit' => null, 'zero' => false])
<div class="rs-stepper" data-rs-stepper data-min="{{ $min }}" data-max="{{ $max }}" data-step="{{ $step }}" @if($zero) data-zero @endif>
  <button type="button" data-rs-less aria-label="Less: {{ $label }}">&minus;</button>
  <input type="number" inputmode="{{ (float) $step === floor((float) $step) ? 'numeric' : 'decimal' }}" min="{{ $zero ? 0 : $min }}" max="{{ $max }}" step="any" value="{{ $value }}" aria-label="{{ $label }}{{ $unit ? ', in '.$unit : '' }}" {{ $attributes }}>
  @if($unit)<span class="rs-stepper-unit" aria-hidden="true">{{ $unit }}</span>@endif
  <button type="button" data-rs-more aria-label="More: {{ $label }}">+</button>
</div>
