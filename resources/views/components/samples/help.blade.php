@php($company = \App\Models\CompanySetting::current())
<p class="rs-help">Questions about samples? <a href="{{ $company->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" data-track="whatsapp_click">Chat on WhatsApp<span class="visually-hidden"> in a new tab</span></a> or call <a href="tel:{{ $company->phoneNumber() }}" data-track="phone_click">{{ $company->phone }}</a>.</p>
