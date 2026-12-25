@php
    $stepperId = $stepperId ?? 'sample_stepper';
    $stepperName = $stepperName ?? 'quantity';
    $stepperValue = $stepperValue ?? 1;
    $stepperMin = $stepperMin ?? 1;
    $stepperMax = $stepperMax ?? 50;
    $stepperStep = $stepperStep ?? 1;
    $stepperKind = $stepperKind ?? 'standard';
    $stepperLabel = $stepperLabel ?? 'Quantity';
    $stepperSuffix = $stepperSuffix ?? '';
@endphp
<div class="sample-stepper" data-sample-stepper data-kind="{{ $stepperKind }}" data-min="{{ $stepperMin }}" data-max="{{ $stepperMax }}" data-step="{{ $stepperStep }}">
  <span class="sample-stepper-label" id="{{ $stepperId }}_label">{{ $stepperLabel }}</span>
  <div class="sample-stepper-controls">
    <button type="button" class="sample-stepper-btn" data-stepper-dec aria-label="Decrease {{ strtolower($stepperLabel) }}">−</button>
    <label class="visually-hidden" for="{{ $stepperId }}">{{ $stepperLabel }}</label>
    <input id="{{ $stepperId }}" name="{{ $stepperName }}" type="number" inputmode="decimal" min="{{ $stepperMin }}" max="{{ $stepperMax }}" step="{{ $stepperStep }}" value="{{ $stepperValue }}" data-stepper-input aria-labelledby="{{ $stepperId }}_label">
    @if($stepperSuffix !== '')
      <span class="sample-stepper-suffix" aria-hidden="true">{{ $stepperSuffix }}</span>
    @endif
    <button type="button" class="sample-stepper-btn" data-stepper-inc aria-label="Increase {{ strtolower($stepperLabel) }}">+</button>
  </div>
</div>
