<div class="modal fade sample-modal" id="sampleSelectionModal" tabindex="-1" aria-labelledby="sampleSelectionTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <p class="modal-kicker">Sample order</p>
          <h2 class="modal-title" id="sampleSelectionTitle">Order a sample</h2>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close sample selection"></button>
      </div>
      <div class="modal-body">
        <div class="sample-modal-status" data-sample-status hidden></div>
        <div class="sample-product-head" data-sample-head hidden>
          <img data-sample-image alt="" width="120" height="90">
          <div>
            <p class="eyebrow" data-sample-category></p>
            <h3 data-sample-name></h3>
            <p data-sample-dimensions></p>
          </div>
        </div>
        <form id="sample_selection_form" class="sample-form">
          <input type="hidden" name="product_id" data-sample-product-id>
          <div data-sample-standard hidden>
            <fieldset>
              <legend>Surface finish</legend>
              <div class="sample-choice-grid" data-sample-finishes></div>
            </fieldset>
            @include('partials.sample-stepper', [
              'stepperId' => 'sample_quantity',
              'stepperName' => 'quantity',
              'stepperValue' => 1,
              'stepperMin' => 1,
              'stepperMax' => 50,
              'stepperStep' => 1,
              'stepperKind' => 'standard',
              'stepperLabel' => 'Quantity',
            ])
          </div>
          <div data-sample-weight hidden>
            <fieldset>
              <legend>Size grade</legend>
              <div class="sample-choice-grid" data-sample-grades></div>
            </fieldset>
            <fieldset>
              <legend>Surface finish</legend>
              <div class="sample-choice-grid" data-sample-weight-finishes></div>
            </fieldset>
            @include('partials.sample-stepper', [
              'stepperId' => 'sample_weight',
              'stepperName' => 'weight_kg',
              'stepperValue' => 3,
              'stepperMin' => 3,
              'stepperMax' => 20,
              'stepperStep' => 1,
              'stepperKind' => 'weight',
              'stepperLabel' => 'Sample weight',
              'stepperSuffix' => 'kg',
            ])
            <p class="sample-help" data-sample-weight-help></p>
            <p class="sample-disclaimer" data-sample-weight-disclaimer></p>
          </div>
          <div class="sample-price-box">
            <p><span>Estimated sample price</span> <strong data-sample-price>$0.00</strong></p>
            <p class="sample-help">International shipping is free. The final amount is confirmed at checkout.</p>
          </div>
          <p class="sample-disclaimer" data-sample-representative hidden>This sample represents the material. The finished article may differ in size, finish and detail.</p>
          <p class="sample-disclaimer" data-sample-disclaimer></p>
          <p class="form-status" data-sample-form-status role="status" aria-live="polite"></p>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="ris-button ris-button-secondary" data-bs-dismiss="modal">Continue browsing</button>
        <button type="submit" form="sample_selection_form" class="ris-button" data-sample-submit>Add to Sample Cart</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade sample-modal" id="sampleAddedModal" tabindex="-1" aria-labelledby="sampleAddedTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="sampleAddedTitle">Sample added</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close confirmation"></button>
      </div>
      <div class="modal-body">
        <p>The selected sample is in your cart. You can continue browsing or review the cart before checkout.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="ris-button ris-button-secondary" data-bs-dismiss="modal">Continue browsing</button>
        <a class="ris-button" href="{{ route('samples.cart') }}">View sample cart</a>
      </div>
    </div>
  </div>
</div>

<div class="modal fade sample-modal" id="bulkInquiryModal" tabindex="-1" aria-labelledby="bulkInquiryTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <p class="modal-kicker">Bulk &amp; export</p>
          <h2 class="modal-title" id="bulkInquiryTitle">Request Bulk &amp; Export Quote</h2>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close inquiry form"></button>
      </div>
      <div class="modal-body">
        <div class="sample-product-head" data-inquiry-head hidden>
          <img data-inquiry-image alt="" width="120" height="90">
          <div>
            <p class="eyebrow" data-inquiry-category></p>
            <h3 data-inquiry-name></h3>
          </div>
        </div>
        <form id="bulk_inquiry_form" class="sample-form" action="{{ route('inquiries.store') }}" method="post" enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="product_slug" data-inquiry-slug>
          <input type="hidden" name="product" data-inquiry-product>
          <div class="form-grid">
            <div><label for="inquiry_name">Your name *</label><input id="inquiry_name" name="name" required maxlength="120" autocomplete="name"></div>
            <div><label for="inquiry_email">Business email *</label><input id="inquiry_email" name="email" type="email" required maxlength="190" autocomplete="email"></div>
            <div><label for="inquiry_company">Company name</label><input id="inquiry_company" name="company_name" maxlength="150" autocomplete="organization"></div>
            <div class="sample-phone">
              <label for="inquiry_phone">Phone</label>
              <div>
                <input id="inquiry_phone_code" name="phone_country_code" maxlength="8" placeholder="+91" aria-label="Country code">
                <input id="inquiry_phone" name="phone" maxlength="40" autocomplete="tel">
              </div>
            </div>
            <div><label for="inquiry_form">Product form</label><input id="inquiry_form" name="product_form" maxlength="120" placeholder="Tiles, slabs, pebbles"></div>
            <div><label for="inquiry_dimensions">Dimensions</label><input id="inquiry_dimensions" name="dimensions" maxlength="120"></div>
            <div><label for="inquiry_thickness">Thickness</label><input id="inquiry_thickness" name="thickness" maxlength="80"></div>
            <div><label for="inquiry_finish">Surface finish</label><input id="inquiry_finish" name="finish" maxlength="120"></div>
            <div data-inquiry-grade-wrap hidden><label for="inquiry_grade">Size grade</label><input id="inquiry_grade" name="size_grade" maxlength="80"></div>
            <div><label for="inquiry_quantity">Quantity</label><input id="inquiry_quantity" name="quantity" maxlength="100"></div>
            <div><label for="inquiry_unit">Measurement unit</label><input id="inquiry_unit" name="quantity_unit" maxlength="40" placeholder="m², tonnes, pieces"></div>
            <div><label for="inquiry_destination">Destination country</label><input id="inquiry_destination" name="destination" maxlength="100" autocomplete="country-name"></div>
            <div class="full-width"><label for="inquiry_port">Destination port or delivery location</label><input id="inquiry_port" name="destination_port" maxlength="120"></div>
            <div class="full-width"><label for="inquiry_requirements">Project requirements</label><textarea id="inquiry_requirements" name="project_requirements" rows="3" maxlength="4000"></textarea></div>
            <div class="full-width"><label for="inquiry_message">Additional message</label><textarea id="inquiry_message" name="message" rows="3" maxlength="8000"></textarea></div>
            <div class="full-width"><label for="inquiry_attachments">Reference images or documents</label><input id="inquiry_attachments" name="attachments[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"></div>
          </div>
          <div class="form-trap" aria-hidden="true"><label for="inquiry_website">Leave this empty</label><input id="inquiry_website" name="website" tabindex="-1" autocomplete="off"></div>
          <p class="form-status" data-inquiry-status role="status" aria-live="polite"></p>
          <p class="form-privacy">We use these details to prepare your quotation. Read our <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</p>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="ris-button ris-button-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="bulk_inquiry_form" class="ris-button">Send inquiry</button>
      </div>
    </div>
  </div>
</div>
