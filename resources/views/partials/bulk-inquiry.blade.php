<div class="modal fade inquiry-modal" id="bulkInquiryModal" tabindex="-1" aria-labelledby="bulkInquiryTitle" aria-hidden="true">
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
        <div class="inquiry-product" data-inquiry-head hidden>
          <img data-inquiry-image alt="" width="120" height="90">
          <div>
            <p class="eyebrow" data-inquiry-category></p>
            <h3 data-inquiry-name></h3>
          </div>
        </div>
        <form id="bulk_inquiry_form" class="inquiry-form" action="{{ route('inquiries.store') }}" method="post" enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="product_slug" data-inquiry-slug>
          <input type="hidden" name="product" data-inquiry-product>
          <div class="form-grid">
            <div><label for="inquiry_name">Your name *</label><input id="inquiry_name" name="name" required maxlength="120" autocomplete="name"></div>
            <div><label for="inquiry_email">Business email *</label><input id="inquiry_email" name="email" type="email" required maxlength="190" autocomplete="email"></div>
            <div><label for="inquiry_company">Company name</label><input id="inquiry_company" name="company_name" maxlength="150" autocomplete="organization"></div>
            <div class="inquiry-phone">
              <label for="inquiry_phone">Phone or WhatsApp</label>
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
            <div><label for="inquiry_target_date">Date you need the stone</label><input id="inquiry_target_date" name="target_date" type="date" min="{{ now()->subDay()->toDateString() }}"></div>
            <div class="full-width"><label for="inquiry_port">Destination port or delivery location</label><input id="inquiry_port" name="destination_port" maxlength="120"></div>
            <div class="full-width"><label for="inquiry_requirements">Project requirements</label><textarea id="inquiry_requirements" name="project_requirements" rows="3" maxlength="4000"></textarea></div>
            <div class="full-width"><label for="inquiry_message">Additional message</label><textarea id="inquiry_message" name="message" rows="3" maxlength="8000"></textarea></div>
            <div class="full-width"><label for="inquiry_attachments">Reference images or documents</label><x-attachment-input id="inquiry_attachments" /></div>
          </div>
          <div class="form-trap" aria-hidden="true"><label for="inquiry_website">Leave this empty</label><input id="inquiry_website" name="website" tabindex="-1" autocomplete="off"></div>
          <p class="form-status" data-inquiry-status role="status" aria-live="polite"></p>
          <p class="form-privacy">We use these details to prepare your quotation. Read our <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</p>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="ris-button ris-button-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="bulk_inquiry_form" class="ris-button">Send enquiry</button>
      </div>
    </div>
  </div>
</div>
