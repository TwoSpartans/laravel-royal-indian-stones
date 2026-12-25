<dialog class="rs-dialog" id="rs-dialog" tabindex="-1" aria-labelledby="rs-dialog-title" data-preview-url="{{ route('samples.cart.preview') }}" data-add-url="{{ route('samples.cart.store') }}">
  <form method="dialog"><button class="rs-icon-button rs-dialog-close" aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button></form>
  <div data-rs-dialog-body></div>
</dialog>
<template id="rs-dialog-loading">
  <div class="rs-options" aria-busy="true">
    <span class="rs-skeleton rs-options-photo"></span>
    <div class="rs-options-body"><h2 id="rs-dialog-title" class="visually-hidden">Loading</h2><p class="visually-hidden" role="status">Loading sizes and finishes</p><span class="rs-skeleton is-title"></span><span class="rs-skeleton"></span><span class="rs-skeleton is-row"></span><span class="rs-skeleton is-row"></span><span class="rs-skeleton is-row"></span></div>
  </div>
</template>
<template id="rs-dialog-error">
  <div class="rs-dialog-message">
    <h2 id="rs-dialog-title">We could not load this stone</h2>
    <x-samples.alert tone="error"><span data-rs-message></span></x-samples.alert>
    <button type="button" class="ris-button" data-rs-retry>Try again</button>
  </div>
</template>
<template id="rs-dialog-added">
  <div class="rs-dialog-message">
    <x-samples.alert tone="success"><h2 id="rs-dialog-title" tabindex="-1" data-rs-message></h2><span data-rs-detail></span></x-samples.alert>
    <div class="rs-actions">
      <a class="ris-button" href="{{ route('samples.details') }}">Continue to details</a>
      <button type="button" class="ris-button ris-button-outline" data-rs-close>Keep choosing</button>
    </div>
  </div>
</template>
