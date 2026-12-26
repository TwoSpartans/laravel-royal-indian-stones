<link href="{{ asset('assets/css/journal.css') }}?v=28" rel="stylesheet">
@if($pager['previous'] ?? null)
<link rel="prev" href="{{ $pager['previous'] }}">
@endif
@if($pager['next'] ?? null)
<link rel="next" href="{{ $pager['next'] }}">
@endif
@if($schema ?? null)
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
