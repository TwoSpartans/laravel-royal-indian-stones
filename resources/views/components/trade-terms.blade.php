<section id="trade-terms" class="trade-terms" aria-labelledby="trade-terms-title">
  <h2 id="trade-terms-title">Stone trade terms at a glance</h2>
  <table>
    <thead class="visually-hidden"><tr><th scope="col">Term</th><th scope="col">What we offer</th></tr></thead>
    <tbody>
      @foreach(\App\Models\CompanySetting::current()->tradeTerms() as $term => $value)
        <tr><th scope="row">{{ $term }}</th><td>{{ $value }}@if($term === 'Samples') <a href="{{ route('samples.index') }}">Order samples</a>@endif</td></tr>
      @endforeach
    </tbody>
  </table>
</section>
