@php($registrations = \App\Models\CompanySetting::current()->publishedRegistrations())
@if($registrations !== [])
  <section class="trade-terms company-registrations" aria-labelledby="company-registrations-title">
    <h2 id="company-registrations-title">Company registrations</h2>
    <p>{{ \App\Models\CompanySetting::current()->brand_statement }} We are a registered Indian exporter.</p>
    <table>
      <thead><tr><th scope="col">Registration</th><th scope="col">What it shows</th><th scope="col">Number</th></tr></thead>
      <tbody>
        @foreach($registrations as $registration)
          <tr><th scope="row">{{ $registration['name'] }}</th><td>{{ $registration['meaning'] }}</td><td>{{ $registration['number'] }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </section>
@endif
