@extends('layouts.site')

@section('content')
<main id="main">
  <section id="contact" class="contact">
    <div class="container contact-layout">
      <aside class="contact-details">
        <h2>Contact Us</h2>
        <p>{{ $company->brand_statement }}</p>
        <p>Royal Indian Exports<br>Rajpurohit Bhawan, Plot-17<br>Golf Course Road, Air Force<br>Jodhpur-342011, Rajasthan, India</p>
        <p><strong>Phone and WhatsApp</strong><br><a href="tel:{{ $company->phoneNumber() }}" data-track="phone_click">{{ $company->phone }}</a><br><a href="{{ $company->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" data-track="whatsapp_click">Chat on WhatsApp<span class="visually-hidden"> in a new tab</span></a></p>
        @if(filled($company->contact_hours))
          <p><strong>Hours</strong><br>{{ $company->contact_hours }}</p>
        @endif
        @if(filled($company->reply_time))
          <p><strong>Reply time</strong><br>We usually reply {{ rtrim($company->reply_time, '. ') }}.</p>
        @endif
        @if(filled($company->map_url))
          <p><strong>Map</strong><br><a href="{{ $company->map_url }}" target="_blank" rel="noopener noreferrer">Find us on the map<span class="visually-hidden"> in a new tab</span></a></p>
        @endif
        <p><strong>Email</strong><br><a href="mailto:info@royalindianstones.com">info@royalindianstones.com</a><br><a href="mailto:royalindianstones@gmail.com">royalindianstones@gmail.com</a></p>
        @if($company->publishedRegistrations() !== [])
          <p class="company-registration">@foreach($company->publishedRegistrations() as $registration)<strong>{{ $registration['short'] }}</strong><br>{{ $registration['number'] }}@if(! $loop->last)<br>@endif @endforeach</p>
        @endif
        <a class="text-link" href="{{ url('/products') }}">Browse our stones →</a>
      </aside>
      <form id="contact_form" class="quote-form" action="{{ route('enquiry.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <h2>Request a quote</h2>
        <p>Minimum order: {{ rtrim($company->minimum_order, '.') }}. <a href="#trade-terms">See our stone trade terms</a></p>
        <p>Fields marked <span aria-hidden="true">*</span> are required. Other details are optional.</p>
        @if($selected)
          <div class="selected-product">
            <span>Enquiring about</span>
            <strong>{{ $selected->name }}</strong>
            <a href="{{ url('/'.$selected->slug) }}">{{ $selected instanceof \App\Models\Category ? 'View the range' : 'View product' }}</a>
          </div>
        @elseif($project !== '')
          <div class="selected-product">
            <span>Enquiring about the stone in this photo</span>
            <strong>{{ $project }}</strong>
          </div>
          <input type="hidden" name="project" value="{{ $project }}">
        @endif
        <div class="form-grid">
          <div><label for="name">Your name *</label><input id="name" name="name" autocomplete="name" required maxlength="120"></div>
          <div><label for="email">Email address *</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="254"></div>
          <div><label for="company_name">Company</label><input id="company_name" name="company_name" autocomplete="organization" maxlength="150"></div>
          <div><label for="phone">Phone or WhatsApp</label><input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="40" placeholder="Include the country code"></div>
          <div><label for="product">Stone / product</label><input id="product" name="product" maxlength="180" placeholder="Product name, if known" value="{{ $selected?->name }}"></div>
          <div><label for="destination">Destination country</label><input id="destination" name="destination" autocomplete="country-name" maxlength="100"></div>
          <div><label for="quantity">Quantity</label><input id="quantity" name="quantity" maxlength="100" placeholder="For example, 200 m²"></div>
          <div><label for="dimensions">Dimensions / thickness</label><input id="dimensions" name="dimensions" maxlength="120" placeholder="Include your preferred units"></div>
          <div><label for="finish">Preferred finish</label><input id="finish" name="finish" maxlength="120" placeholder="For example, natural or honed"></div>
          <div><label for="target_date">Date you need the stone</label><input id="target_date" name="target_date" type="date" min="{{ now()->subDay()->toDateString() }}"></div>
          <div class="full-width"><label for="message">Your requirements *</label><textarea id="message" name="message" rows="5" required minlength="10" maxlength="8000" placeholder="Tell us about your project, application and any specific requirements."></textarea></div>
          <div class="full-width"><label for="attachments">Drawings, photos or a cutting list</label><x-attachment-input id="attachments" /></div>
        </div>
        <div class="form-trap" aria-hidden="true"><label for="contact_website">Leave this empty</label><input id="contact_website" name="website" tabindex="-1" autocomplete="off"></div>
        <div id="contact_status" class="form-status" role="status" aria-live="polite" tabindex="-1"></div>
        <p class="form-privacy">We use these details to respond to your enquiry. Read our <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</p>
        <button type="submit" class="ris-button">Send Enquiry <span aria-hidden="true">→</span></button>
        <noscript><p>You can submit this form without JavaScript; the next page will show the result.</p></noscript>
      </form>
    </div>
    <div class="container">
      <x-trade-terms />
    </div>
  </section>
</main>
@endsection
