@props(['offer'])
<ul class="rs-terms">
  <li><i class="bi bi-truck" aria-hidden="true"></i>{{ $offer->shipping() }}</li>
  @if($offer->dispatch())<li><i class="bi bi-box-seam" aria-hidden="true"></i>{{ $offer->dispatch() }}</li>@endif
  @if($offer->refunds())<li><i class="bi bi-info-circle" aria-hidden="true"></i>{{ $offer->refunds() }}</li>@endif
</ul>
